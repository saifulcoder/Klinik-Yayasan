<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\EmployeeMcuStatus;
use App\Models\McuSemester;
use App\Models\MedicalRecord;
use App\Models\MedicineStock;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();

        $data = match ($user->role) {
            'super_admin' => $this->superAdminDashboard($today),
            'manager' => $this->managerDashboard($today),
            'admin' => $this->adminDashboard($today),
            'doctor' => $this->doctorDashboard($user, $today),
            'pharmacist' => $this->pharmacistDashboard($today),
            default => [],
        };

        return Inertia::render('Dashboard/Index', $data);
    }

    private function superAdminDashboard(Carbon $today): array
    {
        $clinicId = session('active_clinic_id');

        return [
            'stats' => [
                'total_visits_today' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereDate('visit_date', $today)->count() : 0,
                'visits_this_month' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereMonth('visit_date', $today->month)
                    ->whereYear('visit_date', $today->year)
                    ->count() : 0,
                'total_patients' => $clinicId ? Patient::whereHas('visits', fn ($q) => $q->where('clinic_id', $clinicId))->count() : 0,
                'new_patients_this_month' => $clinicId ? Patient::whereMonth('created_at', $today->month)
                    ->whereYear('created_at', $today->year)
                    ->whereHas('visits', fn ($q) => $q->where('clinic_id', $clinicId))
                    ->count() : 0,
                'pending_prescriptions' => $clinicId ? Prescription::where('clinic_id', $clinicId)
                    ->where('status', 'draft')->count() : 0,
            ],
            'visit_trend' => $this->getVisitTrend($clinicId, $today),
            'patient_composition' => $this->getPatientComposition($clinicId),
            'mcu_summary' => $this->getMcuSummary($clinicId),
            'queue_overview' => $this->getQueueOverview($clinicId, $today),
            'top_diagnoses' => $this->getTopDiagnoses($clinicId, $today),
            'clinic_comparison' => $this->getClinicComparison($today, $clinicId),
            'pending_prescriptions_list' => $this->getPendingPrescriptions($clinicId),
            'stock_stats' => $this->getStockStats($clinicId, $today),
            'critical_stocks' => $this->getCriticalStocks($clinicId, $today),
        ];
    }

    private function managerDashboard(Carbon $today): array
    {
        $clinicId = session('active_clinic_id');

        return [
            'stats' => [
                'total_visits_today' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereDate('visit_date', $today)->count() : 0,
                'visits_this_month' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereMonth('visit_date', $today->month)
                    ->whereYear('visit_date', $today->year)
                    ->count() : 0,
                'total_patients' => $clinicId ? Patient::whereHas('visits', fn ($q) => $q->where('clinic_id', $clinicId))->count() : 0,
                'new_patients_this_month' => $clinicId ? Patient::whereMonth('created_at', $today->month)
                    ->whereYear('created_at', $today->year)
                    ->whereHas('visits', fn ($q) => $q->where('clinic_id', $clinicId))
                    ->count() : 0,
            ],
            'visit_trend' => $this->getVisitTrend($clinicId, $today),
            'patient_composition' => $this->getPatientComposition($clinicId),
            'mcu_summary' => $this->getMcuSummary($clinicId),
            'top_diagnoses' => $this->getTopDiagnoses($clinicId, $today),
            'clinic_comparison' => $this->getClinicComparison($today, $clinicId),
            'stock_stats' => $this->getStockStats($clinicId, $today),
            'critical_stocks' => $this->getCriticalStocks($clinicId, $today),
        ];
    }

    private function adminDashboard(Carbon $today): array
    {
        $clinicId = session('active_clinic_id');

        return [
            'stats' => [
                'queue_today' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereDate('visit_date', $today)->count() : 0,
                'waiting' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereDate('visit_date', $today)
                    ->where('status', 'waiting')->count() : 0,
                'done_today' => $clinicId ? Visit::where('clinic_id', $clinicId)
                    ->whereDate('visit_date', $today)
                    ->where('status', 'done')->count() : 0,
                'new_patients_this_month' => $clinicId ? Patient::whereMonth('created_at', $today->month)
                    ->whereYear('created_at', $today->year)
                    ->whereHas('visits', fn ($q) => $q->where('clinic_id', $clinicId))
                    ->count() : 0,
                'pending_prescriptions' => $clinicId ? Prescription::where('clinic_id', $clinicId)
                    ->where('status', 'draft')->count() : 0,
            ],
            'visit_trend' => $this->getVisitTrend($clinicId, $today),
            'patient_composition' => $this->getPatientComposition($clinicId),
            'mcu_summary' => $this->getMcuSummary($clinicId),
            'queue_overview' => $this->getQueueOverview($clinicId, $today),
            'top_diagnoses' => $this->getTopDiagnoses($clinicId, $today),
            'pending_prescriptions_list' => $this->getPendingPrescriptions($clinicId),
            'stock_stats' => $this->getStockStats($clinicId, $today),
            'critical_stocks' => $this->getCriticalStocks($clinicId, $today),
        ];
    }

    private function doctorDashboard($user, Carbon $today): array
    {
        $doctor = $user->doctor;
        $clinicId = session('active_clinic_id');

        $followUpsToday = [];
        if ($doctor && $clinicId) {
            $followUpsToday = MedicalRecord::with('patient:id,name,medical_record_number', 'visit:id,queue_number,visit_date,clinic_id')
                ->where('doctor_id', $doctor->id)
                ->whereHas('visit', fn ($q) => $q->where('clinic_id', $clinicId))
                ->whereDate('follow_up_date', $today)
                ->get();
        }

        $queueFilter = function ($q) use ($doctor) {
            if ($doctor) {
                $q->where(function ($sub) use ($doctor) {
                    $sub->where('doctor_id', $doctor->id)->orWhereNull('doctor_id');
                });
            }
        };

        return [
            'stats' => [
                'waiting_queue' => ($doctor && $clinicId) ? Visit::where('clinic_id', $clinicId)
                    ->where($queueFilter)
                    ->whereDate('visit_date', $today)
                    ->where('status', 'waiting')
                    ->count() : 0,
                'in_progress' => ($doctor && $clinicId) ? Visit::where('clinic_id', $clinicId)
                    ->where($queueFilter)
                    ->whereDate('visit_date', $today)
                    ->where('status', 'in_progress')
                    ->count() : 0,
                'examined_today' => ($doctor && $clinicId) ? Visit::where('clinic_id', $clinicId)
                    ->where('doctor_id', $doctor->id)
                    ->whereDate('visit_date', $today)
                    ->where('status', 'done')
                    ->count() : 0,
                'follow_ups_count' => is_countable($followUpsToday) ? count($followUpsToday) : 0,
            ],
            'visit_trend' => $this->getVisitTrend($clinicId, $today),
            'patient_composition' => $this->getPatientComposition($clinicId),
            'mcu_summary' => $this->getMcuSummary($clinicId),
            'queue_overview' => $this->getQueueOverview($clinicId, $today, $doctor?->id),
            'top_diagnoses' => $this->getTopDiagnoses($clinicId, $today),
            'stock_stats' => $this->getStockStats($clinicId, $today),
            'follow_ups_today' => $followUpsToday,
        ];
    }

    private function pharmacistDashboard(Carbon $today): array
    {
        $clinicId = session('active_clinic_id');
        $todayStr = $today->toDateString();
        $soonStr = $today->copy()->addDays(30)->toDateString();

        return [
            'stats' => [
                'pending_prescriptions' => $clinicId ? Prescription::where('clinic_id', $clinicId)
                    ->where('status', 'draft')->count() : 0,
                'low_stock_count' => $clinicId ? MedicineStock::where('clinic_id', $clinicId)
                    ->where('quantity', '>', 0)
                    ->whereColumn('quantity', '<=', 'minimum_stock_limit')
                    ->count() : 0,
                'expiring_soon' => $clinicId ? MedicineStock::where('clinic_id', $clinicId)
                    ->where('quantity', '>', 0)
                    ->whereDate('expiry_date', '<=', $soonStr)
                    ->whereDate('expiry_date', '>', $todayStr)
                    ->count() : 0,
                'expired' => $clinicId ? MedicineStock::where('clinic_id', $clinicId)
                    ->whereDate('expiry_date', '<=', $todayStr)
                    ->count() : 0,
            ],
            'visit_trend' => $this->getPrescriptionTrend($clinicId, $today),
            'top_medicines' => $this->getTopMedicines($clinicId, $today),
            'pending_prescriptions_list' => $this->getPendingPrescriptions($clinicId, 6),
            'stock_stats' => $this->getStockStats($clinicId, $today),
            'critical_stocks' => $this->getCriticalStocks($clinicId, $today, 10),
        ];
    }

    private function getVisitTrend(?int $clinicId, Carbon $today): array
    {
        $startCurrent = $today->copy()->subDays(13);
        $endCurrent = $today->copy();
        $startPrev = $today->copy()->subDays(27);
        $endPrev = $today->copy()->subDays(14);

        $rows = [];
        $totalPrevious = 0;

        if ($clinicId) {
            $rows = Visit::where('clinic_id', $clinicId)
                ->whereDate('visit_date', '>=', $startCurrent->toDateString())
                ->whereDate('visit_date', '<=', $endCurrent->toDateString())
                ->select(DB::raw('DATE(visit_date) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->pluck('count', 'date')
                ->all();

            $totalPrevious = (int) Visit::where('clinic_id', $clinicId)
                ->whereDate('visit_date', '>=', $startPrev->toDateString())
                ->whereDate('visit_date', '<=', $endPrev->toDateString())
                ->count();
        }

        $points = [];
        $totalCurrent = 0;
        for ($i = 13; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $key = $date->toDateString();
            $count = (int) ($rows[$key] ?? 0);
            $totalCurrent += $count;
            $points[] = [
                'date' => $key,
                'label' => $date->locale('id')->translatedFormat('d M'),
                'count' => $count,
            ];
        }

        return [
            'title' => 'Tren Kunjungan 14 Hari Terakhir',
            'unit' => 'kunjungan',
            'total_current' => $totalCurrent,
            'total_previous' => $totalPrevious,
            'delta_percent' => $totalPrevious > 0
                ? round((($totalCurrent - $totalPrevious) / $totalPrevious) * 100, 1)
                : null,
            'points' => $points,
        ];
    }

    private function getPrescriptionTrend(?int $clinicId, Carbon $today): array
    {
        $startCurrent = $today->copy()->subDays(13);
        $endCurrent = $today->copy();
        $startPrev = $today->copy()->subDays(27);
        $endPrev = $today->copy()->subDays(14);

        $rows = [];
        $totalPrevious = 0;

        if ($clinicId) {
            $rows = Prescription::where('clinic_id', $clinicId)
                ->whereDate('created_at', '>=', $startCurrent->toDateString())
                ->whereDate('created_at', '<=', $endCurrent->toDateString())
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'))
                ->groupBy('date')
                ->pluck('count', 'date')
                ->all();

            $totalPrevious = (int) Prescription::where('clinic_id', $clinicId)
                ->whereDate('created_at', '>=', $startPrev->toDateString())
                ->whereDate('created_at', '<=', $endPrev->toDateString())
                ->count();
        }

        $points = [];
        $totalCurrent = 0;
        for ($i = 13; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            $key = $date->toDateString();
            $count = (int) ($rows[$key] ?? 0);
            $totalCurrent += $count;
            $points[] = [
                'date' => $key,
                'label' => $date->locale('id')->translatedFormat('d M'),
                'count' => $count,
            ];
        }

        return [
            'title' => 'Tren Resep 14 Hari Terakhir',
            'unit' => 'resep',
            'total_current' => $totalCurrent,
            'total_previous' => $totalPrevious,
            'delta_percent' => $totalPrevious > 0
                ? round((($totalCurrent - $totalPrevious) / $totalPrevious) * 100, 1)
                : null,
            'points' => $points,
        ];
    }

    private function getPatientComposition(?int $clinicId): array
    {
        $counts = [];
        if ($clinicId) {
            $counts = Patient::join('visits', 'patients.id', '=', 'visits.patient_id')
                ->where('visits.clinic_id', $clinicId)
                ->select('patients.patient_type', DB::raw('COUNT(DISTINCT patients.id) as count'))
                ->groupBy('patients.patient_type')
                ->pluck('count', 'patient_type')
                ->all();
        }

        $types = [
            'umum' => 'Pasien Umum',
            'santri' => 'Santri',
            'karyawan' => 'Karyawan',
        ];

        $total = 0;
        foreach (array_keys($types) as $type) {
            $total += (int) ($counts[$type] ?? 0);
        }

        $items = [];
        foreach ($types as $type => $label) {
            $count = (int) ($counts[$type] ?? 0);
            $items[] = [
                'type' => $type,
                'label' => $label,
                'count' => $count,
                'percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
            ];
        }

        return [
            'total' => $total,
            'items' => $items,
        ];
    }

    private function getMcuSummary(?int $clinicId): array
    {
        $semester = McuSemester::where('is_active', true)->first()
            ?? McuSemester::orderByDesc('year')->orderByDesc('semester')->first();

        if (! $clinicId) {
            return [
                'semester_name' => $semester?->name ?? 'Semester Aktif',
                'total_employees' => 0,
                'completed_count' => 0,
                'pending_count' => 0,
                'completion_rate' => 0,
                'follow_up_count' => 0,
                'breakdown' => [
                    'fit' => 0,
                    'fit_with_note' => 0,
                    'temporary_unfit' => 0,
                    'unfit' => 0,
                ],
            ];
        }

        $latestMcuPerPatient = EmployeeMcuStatus::query()
            ->selectRaw('MAX(id) as latest_id, patient_id')
            ->where('clinic_id', $clinicId)
            ->when($semester?->id, fn ($q, $semesterId) => $q->where('semester_id', $semesterId))
            ->groupBy('patient_id');

        $agg = Patient::query()
            ->leftJoinSub($latestMcuPerPatient, 'latest_mcu', function ($join) {
                $join->on('patients.id', '=', 'latest_mcu.patient_id');
            })
            ->leftJoin('employee_mcu_status as ems', 'ems.id', '=', 'latest_mcu.latest_id')
            ->where('patients.patient_type', 'karyawan')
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

        return [
            'semester_name' => $semester?->name ?? 'Semester Aktif',
            'total_employees' => $totalEmployees,
            'completed_count' => $completedCount,
            'pending_count' => $pendingCount,
            'completion_rate' => $totalEmployees > 0 ? round(($completedCount / $totalEmployees) * 100, 1) : 0,
            'follow_up_count' => $fitWithNoteCount + $temporaryUnfitCount + $unfitCount,
            'breakdown' => [
                'fit' => $fitCount,
                'fit_with_note' => $fitWithNoteCount,
                'temporary_unfit' => $temporaryUnfitCount,
                'unfit' => $unfitCount,
            ],
        ];
    }

    private function getQueueOverview(?int $clinicId, Carbon $today, ?int $doctorId = null): array
    {
        $emptyCounts = [
            'waiting' => 0,
            'called' => 0,
            'in_progress' => 0,
            'done' => 0,
            'cancelled' => 0,
            'total' => 0,
        ];

        if (! $clinicId) {
            return [
                'counts' => $emptyCounts,
                'recent' => [],
            ];
        }

        $baseQuery = Visit::where('clinic_id', $clinicId)
            ->whereDate('visit_date', $today);

        if ($doctorId) {
            $baseQuery->where(function ($q) use ($doctorId) {
                $q->where('doctor_id', $doctorId)->orWhereNull('doctor_id');
            });
        }

        $statusRows = (clone $baseQuery)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $counts = [
            'waiting' => (int) ($statusRows['waiting'] ?? 0),
            'called' => (int) ($statusRows['called'] ?? 0),
            'in_progress' => (int) ($statusRows['in_progress'] ?? 0),
            'done' => (int) ($statusRows['done'] ?? 0),
            'cancelled' => (int) ($statusRows['cancelled'] ?? 0),
            'total' => 0,
        ];
        $counts['total'] = array_sum($counts);

        $recent = (clone $baseQuery)
            ->with(['patient:id,name,medical_record_number', 'doctor.user:id,name'])
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 0 WHEN 'called' THEN 1 WHEN 'waiting' THEN 2 WHEN 'done' THEN 3 ELSE 4 END")
            ->orderBy('queue_number')
            ->limit(5)
            ->get()
            ->map(fn (Visit $visit) => [
                'id' => $visit->id,
                'queue_number' => $visit->queue_number,
                'status' => $visit->status,
                'visit_type' => $visit->visit_type,
                'chief_complaint' => $visit->chief_complaint,
                'patient_name' => $visit->patient?->name ?? '-',
                'medical_record_number' => $visit->patient?->medical_record_number ?? '-',
                'doctor_name' => $visit->doctor?->user?->name ?? 'Antrean Umum',
            ])
            ->values()
            ->all();

        return [
            'counts' => $counts,
            'recent' => $recent,
        ];
    }

    private function getTopDiagnoses(?int $clinicId, Carbon $today): array
    {
        if (! $clinicId) {
            return [];
        }

        $since = $today->copy()->subDays(30)->toDateString();

        $rows = MedicalRecord::join('visits', 'medical_records.visit_id', '=', 'visits.id')
            ->where('visits.clinic_id', $clinicId)
            ->whereNotNull('medical_records.icd10_code')
            ->where('medical_records.icd10_code', '!=', '')
            ->whereDate('visits.visit_date', '>=', $since)
            ->select(
                'medical_records.icd10_code as code',
                'medical_records.icd10_description as description',
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('medical_records.icd10_code', 'medical_records.icd10_description')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            $rows = MedicalRecord::join('visits', 'medical_records.visit_id', '=', 'visits.id')
                ->where('visits.clinic_id', $clinicId)
                ->whereNotNull('medical_records.icd10_code')
                ->where('medical_records.icd10_code', '!=', '')
                ->select(
                    'medical_records.icd10_code as code',
                    'medical_records.icd10_description as description',
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy('medical_records.icd10_code', 'medical_records.icd10_description')
                ->orderByDesc('count')
                ->limit(5)
                ->get();
        }

        return $rows->map(fn ($row) => [
            'code' => $row->code,
            'description' => $row->description,
            'count' => (int) $row->count,
        ])->values()->all();
    }

    private function getTopMedicines(?int $clinicId, Carbon $today): array
    {
        if (! $clinicId) {
            return [];
        }

        $since = $today->copy()->subDays(30)->toDateString();

        $rows = PrescriptionItem::join('prescriptions', 'prescription_items.prescription_id', '=', 'prescriptions.id')
            ->join('medicines', 'prescription_items.medicine_id', '=', 'medicines.id')
            ->where('prescriptions.clinic_id', $clinicId)
            ->whereDate('prescriptions.created_at', '>=', $since)
            ->select(
                'medicines.name',
                'medicines.unit',
                DB::raw('SUM(prescription_items.quantity) as total_quantity'),
                DB::raw('COUNT(*) as prescription_count')
            )
            ->groupBy('medicines.id', 'medicines.name', 'medicines.unit')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        if ($rows->isEmpty()) {
            $rows = PrescriptionItem::join('prescriptions', 'prescription_items.prescription_id', '=', 'prescriptions.id')
                ->join('medicines', 'prescription_items.medicine_id', '=', 'medicines.id')
                ->where('prescriptions.clinic_id', $clinicId)
                ->select(
                    'medicines.name',
                    'medicines.unit',
                    DB::raw('SUM(prescription_items.quantity) as total_quantity'),
                    DB::raw('COUNT(*) as prescription_count')
                )
                ->groupBy('medicines.id', 'medicines.name', 'medicines.unit')
                ->orderByDesc('total_quantity')
                ->limit(5)
                ->get();
        }

        return $rows->map(fn ($row) => [
            'name' => $row->name,
            'unit' => $row->unit,
            'total_quantity' => (int) $row->total_quantity,
            'prescription_count' => (int) $row->prescription_count,
        ])->values()->all();
    }

    private function getPendingPrescriptions(?int $clinicId, int $limit = 5): array
    {
        if (! $clinicId) {
            return [];
        }

        return Prescription::with(['patient:id,name,medical_record_number', 'doctor.user:id,name'])
            ->withCount('items')
            ->where('clinic_id', $clinicId)
            ->where('status', 'draft')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Prescription $rx) => [
                'id' => $rx->id,
                'prescription_number' => $rx->prescription_number,
                'patient_name' => $rx->patient?->name ?? '-',
                'medical_record_number' => $rx->patient?->medical_record_number ?? '-',
                'doctor_name' => $rx->doctor?->user?->name ?? '-',
                'items_count' => (int) $rx->items_count,
                'created_at' => $rx->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    private function getClinicComparison(Carbon $today, ?int $activeClinicId): array
    {
        $soonStr = $today->copy()->addDays(30)->toDateString();

        return Clinic::where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(function (Clinic $clinic) use ($today, $soonStr, $activeClinicId) {
                $visitsToday = Visit::where('clinic_id', $clinic->id)
                    ->whereDate('visit_date', $today)
                    ->count();
                $waitingToday = Visit::where('clinic_id', $clinic->id)
                    ->whereDate('visit_date', $today)
                    ->whereIn('status', ['waiting', 'called'])
                    ->count();
                $visitsThisMonth = Visit::where('clinic_id', $clinic->id)
                    ->whereMonth('visit_date', $today->month)
                    ->whereYear('visit_date', $today->year)
                    ->count();
                $pendingPrescriptions = Prescription::where('clinic_id', $clinic->id)
                    ->where('status', 'draft')
                    ->count();
                $criticalStocksCount = MedicineStock::where('clinic_id', $clinic->id)
                    ->where('quantity', '>', 0)
                    ->where(function ($q) use ($soonStr) {
                        $q->whereColumn('quantity', '<=', 'minimum_stock_limit')
                            ->orWhereDate('expiry_date', '<=', $soonStr);
                    })
                    ->count();

                return [
                    'id' => $clinic->id,
                    'name' => $clinic->name,
                    'is_current' => $activeClinicId === $clinic->id,
                    'visits_today' => $visitsToday,
                    'waiting_today' => $waitingToday,
                    'visits_this_month' => $visitsThisMonth,
                    'pending_prescriptions' => $pendingPrescriptions,
                    'critical_stocks_count' => $criticalStocksCount,
                ];
            })
            ->values()
            ->all();
    }

    private function getStockStats(?int $clinicId, Carbon $today): array
    {
        if (! $clinicId) {
            return [
                'total_items' => 0,
                'low_stock' => 0,
                'expiring_soon' => 0,
                'expired' => 0,
            ];
        }

        $todayStr = $today->toDateString();
        $soonStr = $today->copy()->addDays(30)->toDateString();

        return [
            'total_items' => MedicineStock::where('clinic_id', $clinicId)
                ->where('quantity', '>', 0)
                ->count(),
            'low_stock' => MedicineStock::where('clinic_id', $clinicId)
                ->where('quantity', '>', 0)
                ->whereColumn('quantity', '<=', 'minimum_stock_limit')
                ->count(),
            'expiring_soon' => MedicineStock::where('clinic_id', $clinicId)
                ->where('quantity', '>', 0)
                ->whereDate('expiry_date', '<=', $soonStr)
                ->whereDate('expiry_date', '>', $todayStr)
                ->count(),
            'expired' => MedicineStock::where('clinic_id', $clinicId)
                ->whereDate('expiry_date', '<=', $todayStr)
                ->count(),
        ];
    }

    private function getCriticalStocks(?int $clinicId, Carbon $today, int $limit = 5): array
    {
        if (! $clinicId) {
            return [];
        }

        $todayStr = $today->toDateString();
        $soonStr = $today->copy()->addDays(30)->toDateString();

        return MedicineStock::where('clinic_id', $clinicId)
            ->where('quantity', '>', 0)
            ->where(function ($q) use ($soonStr) {
                $q->whereColumn('quantity', '<=', 'minimum_stock_limit')
                    ->orWhereDate('expiry_date', '<=', $soonStr);
            })
            ->with('medicine:id,name,unit')
            ->orderByRaw('CASE WHEN expiry_date <= ? THEN 0 WHEN quantity <= minimum_stock_limit THEN 1 ELSE 2 END', [$todayStr])
            ->orderBy('quantity')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    public function reports()
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return redirect()->route('dashboard')->with('error', 'Silakan pilih klinik terlebih dahulu.');
        }

        // 1. Visit Stats (Last 30 Days)
        $visitStats = Visit::where('clinic_id', $clinicId)
            ->whereDate('visit_date', '>=', Carbon::now()->subDays(30)->toDateString())
            ->select(DB::raw('DATE(visit_date) as date'), DB::raw('count(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // 2. Top Diagnoses (All time for this clinic)
        $topDiagnoses = MedicalRecord::join('visits', 'medical_records.visit_id', '=', 'visits.id')
            ->where('visits.clinic_id', $clinicId)
            ->whereNotNull('icd10_code')
            ->select('icd10_code', 'icd10_description', DB::raw('count(*) as count'))
            ->groupBy('icd10_code', 'icd10_description')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        // 3. Medicine Usage (Top 10 prescribed)
        $topMedicines = PrescriptionItem::join('prescriptions', 'prescription_items.prescription_id', '=', 'prescriptions.id')
            ->join('visits', 'prescriptions.visit_id', '=', 'visits.id')
            ->join('medicines', 'prescription_items.medicine_id', '=', 'medicines.id')
            ->where('visits.clinic_id', $clinicId)
            ->select('medicines.name', DB::raw('sum(prescription_items.quantity) as total_quantity'), DB::raw('count(*) as prescription_count'))
            ->groupBy('medicines.id', 'medicines.name')
            ->orderBy('total_quantity', 'desc')
            ->limit(10)
            ->get();

        // 4. Patient Type Distribution
        $patientTypes = Patient::join('visits', 'patients.id', '=', 'visits.patient_id')
            ->where('visits.clinic_id', $clinicId)
            ->select('patients.patient_type', DB::raw('count(distinct patients.id) as count'))
            ->groupBy('patients.patient_type')
            ->get();

        return Inertia::render('Reports/Index', [
            'visitStats' => $visitStats,
            'topDiagnoses' => $topDiagnoses,
            'topMedicines' => $topMedicines,
            'patientTypes' => $patientTypes,
        ]);
    }

    public function settings()
    {
        return Inertia::render('Settings/Index');
    }
}
