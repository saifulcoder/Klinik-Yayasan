<?php

namespace App\Http\Controllers;

use App\Models\EmployeeMcuStatus;
use App\Models\Patient;
use App\Models\McuSemester;
use App\Models\AuditLog;
use App\Exports\McuExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class McuController extends Controller
{
    public function export(Request $request)
    {
        $clinicId = session('active_clinic_id');
        $clinic = \App\Models\Clinic::find($clinicId);
        
        $filters = [
            'clinic_id' => $clinicId,
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'semester_id' => $request->query('semester_id'),
        ];

        $clinicName = preg_replace('/[^A-Za-z0-9]/', '_', $clinic->name ?? 'Klinik');
        $filename = "MCU_" . $clinicName . "_" . date('Ymd_His') . ".xlsx";

        return Excel::download(new McuExport($filters), $filename);
    }

    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        $selectedSemester = $this->resolveCurrentSemester($request->query('semester_id'));
        $search = trim((string) $request->query('search', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $departmentFilter = trim((string) $request->query('department', ''));

        $allowedStatuses = ['pending', 'completed', 'fit', 'fit_with_note', 'temporary_unfit', 'unfit'];
        if (! in_array($statusFilter, $allowedStatuses, true)) {
            $statusFilter = '';
        }

        $latestMcuPerPatient = EmployeeMcuStatus::query()
            ->selectRaw('MAX(id) as latest_id, patient_id')
            ->where('clinic_id', $clinicId)
            ->when($selectedSemester?->id, function ($q, $semesterId) {
                $q->where('semester_id', $semesterId);
            })
            ->groupBy('patient_id');

        $baseQuery = Patient::query()
            ->leftJoinSub($latestMcuPerPatient, 'latest_mcu', function ($join) {
                $join->on('patients.id', '=', 'latest_mcu.patient_id');
            })
            ->leftJoin('employee_mcu_status as ems', 'ems.id', '=', 'latest_mcu.latest_id')
            ->leftJoin('patient_employee_details as ped', 'ped.patient_id', '=', 'patients.id')
            ->where('patients.patient_type', 'karyawan');

        $agg = (clone $baseQuery)
            ->selectRaw("
                COUNT(patients.id) as total_employees,
                SUM(CASE WHEN ems.id IS NOT NULL THEN 1 ELSE 0 END) as completed_count,
                SUM(CASE WHEN ems.id IS NULL THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN ems.status = 'fit' THEN 1 ELSE 0 END) as fit_count,
                SUM(CASE WHEN ems.status = 'fit_with_note' THEN 1 ELSE 0 END) as fit_with_note_count,
                SUM(CASE WHEN ems.status = 'temporary_unfit' THEN 1 ELSE 0 END) as temporary_unfit_count,
                SUM(CASE WHEN ems.status = 'unfit' THEN 1 ELSE 0 END) as unfit_count
            ")
            ->first();

        $totalEmployees = (int) ($agg->total_employees ?? 0);
        $completedCount = (int) ($agg->completed_count ?? 0);
        $pendingCount = (int) ($agg->pending_count ?? 0);
        $fitCount = (int) ($agg->fit_count ?? 0);
        $fitWithNoteCount = (int) ($agg->fit_with_note_count ?? 0);
        $temporaryUnfitCount = (int) ($agg->temporary_unfit_count ?? 0);
        $unfitCount = (int) ($agg->unfit_count ?? 0);

        $summary = [
            'total_employees' => $totalEmployees,
            'completed_count' => $completedCount,
            'pending_count' => $pendingCount,
            'completion_rate' => $totalEmployees > 0 ? round(($completedCount / $totalEmployees) * 100, 1) : 0,
            'follow_up_count' => $fitWithNoteCount + $temporaryUnfitCount + $unfitCount,
            'status_breakdown' => [
                'fit' => $fitCount,
                'fit_with_note' => $fitWithNoteCount,
                'temporary_unfit' => $temporaryUnfitCount,
                'unfit' => $unfitCount,
            ],
        ];

        $pendingEmployees = (clone $baseQuery)
            ->whereNull('ems.id')
            ->orderBy('patients.name')
            ->get([
                'patients.id as patient_id',
                'patients.name as patient_name',
                'patients.medical_record_number',
                'ped.department',
                'ped.position',
            ]);

        $departments = Patient::query()
            ->join('patient_employee_details as ped', 'ped.patient_id', '=', 'patients.id')
            ->where('patients.patient_type', 'karyawan')
            ->whereNotNull('ped.department')
            ->where('ped.department', '!=', '')
            ->distinct()
            ->orderBy('ped.department')
            ->pluck('ped.department');

        $mcuRecords = (clone $baseQuery)
            ->leftJoin('clinics as c', 'c.id', '=', 'ems.clinic_id')
            ->leftJoin('users as examiner', 'examiner.id', '=', 'ems.examined_by_user_id')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('patients.name', 'like', "%{$search}%")
                        ->orWhere('patients.medical_record_number', 'like', "%{$search}%")
                        ->orWhere('ped.employee_id', 'like', "%{$search}%")
                        ->orWhere('ped.department', 'like', "%{$search}%")
                        ->orWhere('ped.position', 'like', "%{$search}%");
                });
            })
            ->when($statusFilter !== '', function ($q) use ($statusFilter) {
                if ($statusFilter === 'pending') {
                    $q->whereNull('ems.id');
                } elseif ($statusFilter === 'completed') {
                    $q->whereNotNull('ems.id');
                } else {
                    $q->where('ems.status', $statusFilter);
                }
            })
            ->when($departmentFilter !== '', function ($q) use ($departmentFilter) {
                $q->where('ped.department', $departmentFilter);
            })
            ->orderBy('patients.name')
            ->select([
                'patients.id as patient_id',
                'patients.name as patient_name',
                'patients.medical_record_number',
                'patients.gender',
                'patients.date_of_birth',
                'ped.employee_id',
                'ped.position',
                'ped.department',
                'ems.id as mcu_id',
                'ems.height',
                'ems.weight',
                'ems.blood_pressure',
                'ems.blood_sugar',
                'ems.uric_acid',
                'ems.cholesterol',
                'ems.physical_exam_summary',
                'ems.recommendation',
                'ems.status as mcu_status',
                'ems.created_at as mcu_created_at',
                'ems.completed_date as mcu_completed_date',
                'c.name as clinic_name',
                'examiner.name as examiner_name',
                'examiner.role as examiner_role',
            ])
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Mcu/Index', [
            'mcuRecords' => $mcuRecords,
            'semesters' => McuSemester::query()->orderBy('start_date', 'desc')->get(),
            'selectedSemester' => $selectedSemester,
            'summary' => $summary,
            'pendingEmployees' => $pendingEmployees,
            'departments' => $departments,
            'filters' => [
                'search' => $search,
                'semester_id' => $selectedSemester?->id,
                'status' => $statusFilter,
                'department' => $departmentFilter,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $clinicId = session('active_clinic_id');
        
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'mcu_semester_id' => 'required|exists:mcu_semesters,id',
            'height' => 'nullable|numeric',
            'weight' => 'nullable|numeric',
            'blood_pressure' => 'nullable|string',
            'blood_sugar' => 'nullable|string',
            'uric_acid' => 'nullable|string',
            'cholesterol' => 'nullable|string',
            'blood_type' => 'nullable|string',
            'physical_exam_summary' => 'nullable|string',
            'recommendation' => 'nullable|string',
            'status' => 'required|in:fit,fit_with_note,unfit,temporary_unfit',
        ]);

        $payload = [
            'clinic_id' => $clinicId,
            'examined_by_user_id' => auth()->id(),
            'patient_id' => $validated['patient_id'],
            'semester_id' => $validated['mcu_semester_id'],
            'height' => $validated['height'] ?? null,
            'weight' => $validated['weight'] ?? null,
            'blood_pressure' => $validated['blood_pressure'] ?? null,
            'blood_sugar' => $validated['blood_sugar'] ?? null,
            'uric_acid' => $validated['uric_acid'] ?? null,
            'cholesterol' => $validated['cholesterol'] ?? null,
            'blood_type' => $validated['blood_type'] ?? null,
            'physical_exam_summary' => $validated['physical_exam_summary'] ?? null,
            'recommendation' => $validated['recommendation'] ?? null,
            'status' => $validated['status'],
            'completed_date' => now()->toDateString(),
        ];

        $mcu = EmployeeMcuStatus::create($payload);

        AuditLog::record(
            'create',
            'EmployeeMcuStatus',
            $mcu->id,
            null,
            $mcu->toArray(),
            "Mencatat hasil MCU Karyawan"
        );

        return back()->with('success', 'Hasil MCU karyawan berhasil disimpan ke histori.');
    }

    public function history(Patient $patient)
    {
        if ($patient->patient_type !== 'karyawan') {
            abort(404);
        }

        $clinicId = session('active_clinic_id');

        $histories = EmployeeMcuStatus::query()
            ->where('patient_id', $patient->id)
            ->where('clinic_id', $clinicId)
            ->with([
                'semester:id,name,start_date,end_date',
                'clinic:id,name',
                'examinedBy:id,name,role',
            ])
            ->orderByDesc('completed_date')
            ->orderByDesc('id')
            ->get([
                'id',
                'patient_id',
                'clinic_id',
                'examined_by_user_id',
                'semester_id',
                'height',
                'weight',
                'blood_pressure',
                'blood_sugar',
                'uric_acid',
                'cholesterol',
                'blood_type',
                'physical_exam_summary',
                'recommendation',
                'status',
                'created_at',
                'completed_date',
            ]);

        return response()->json([
            'patient' => [
                'id' => $patient->id,
                'name' => $patient->name,
                'medical_record_number' => $patient->medical_record_number,
            ],
            'histories' => $histories,
        ]);
    }

    private function resolveCurrentSemester(?string $requestedSemesterId = null): ?McuSemester
    {
        if ($requestedSemesterId) {
            $selected = McuSemester::find($requestedSemesterId);
            if ($selected) {
                return $selected;
            }
        }

        $today = Carbon::today();

        $byDateRange = McuSemester::query()
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->first();

        if ($byDateRange) {
            return $byDateRange;
        }

        $currentYear = $today->year;
        $currentSemesterNumber = $today->month <= 6 ? 1 : 2;

        $byYearAndName = McuSemester::query()
            ->whereYear('start_date', $currentYear)
            ->where('name', 'like', "%Semester {$currentSemesterNumber}%")
            ->orderByDesc('start_date')
            ->first();

        if ($byYearAndName) {
            return $byYearAndName;
        }

        return McuSemester::query()
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->first();
    }
}
