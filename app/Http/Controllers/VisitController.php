<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class VisitController extends Controller
{
    /**
     * Display the current queue (visits).
     */
    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (!$clinicId) {
            return redirect()->route('dashboard')->with('error', 'Silakan pilih klinik aktif terlebih dahulu.');
        }

        $date = $request->input('date', Carbon::today()->toDateString());
        
        $query = Visit::with(['patient', 'doctor.user'])
            ->where('clinic_id', $clinicId)
            ->whereDate('visit_date', $date);

        // Filter by Status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Search by patient name or RM
        if ($search = $request->input('search')) {
            $query->whereHas('patient', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            });
        }

        $visits = $query->orderBy('queue_number', 'asc')->get();

        // Get doctors for the dropdown
        $doctors = Doctor::with('user')
            ->where('clinic_id', $clinicId)
            ->whereHas('user', function($q) {
                $q->where('is_active', true);
            })
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->user->name
            ]);


        return Inertia::render('Visits/Index', [
            'visits' => $visits,
            'doctors' => $doctors,
            'filters' => [
                'date' => $date,
                'status' => $status ?? '',
                'search' => $search ?? '',
            ]
        ]);
    }

    /**
     * Search patients (for async select if implemented)
     */
    public function searchPatients(Request $request)
    {
        $search = $request->query('q');
        $type = $request->query('type');
        
        if (!$search) return response()->json([]);

        $query = Patient::select('id', 'name', 'medical_record_number', 'patient_type', 'date_of_birth', 'address');

        if ($type) {
            $query->where('patient_type', $type);
        }

        $patients = $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('medical_record_number', 'like', "%{$search}%");
            })
            ->limit(10)
            ->get();
            
        return response()->json($patients);
    }

    /**
     * Store a newly created visit (queue).
     */
    public function store(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (!$clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'nullable|exists:doctors,id',
            'visit_date' => 'required|date',
            'visit_type' => ['required', Rule::in(['regular', 'mcu'])],
            'chief_complaint' => 'nullable|string',
        // Vital Signs (TTV) and Objective
            'objective' => 'nullable|string',
            'blood_pressure_systolic' => 'nullable|integer',
            'blood_pressure_diastolic' => 'nullable|integer',
            'heart_rate' => 'nullable|integer',
            'temperature' => 'nullable|numeric|between:30,45',
            'weight' => 'nullable|numeric|between:1,300',
            'height' => 'nullable|numeric|between:1,250',
            'oxygen_saturation' => 'nullable|integer|between:0,100',
        ]);

        // Prevent duplicate queue for same patient on same day and same clinic if they are not done/cancelled
        $existingVisit = Visit::where('clinic_id', $clinicId)
            ->where('patient_id', $validated['patient_id'])
            ->whereDate('visit_date', $validated['visit_date'])
            ->whereNotIn('status', ['done', 'cancelled'])
            ->first();

        if ($existingVisit) {
            return back()->with('error', 'Pasien ini sudah berada di antrean hari ini dan belum selesai.');
        }

        $queueNumber = Visit::generateQueueNumber($clinicId, $validated['visit_date']);

        $visit = Visit::create([
            'clinic_id' => $clinicId,
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $validated['doctor_id'] ?? null,
            'visit_date' => $validated['visit_date'],
            'queue_number' => $queueNumber,
            'status' => 'waiting',
            'visit_type' => $validated['visit_type'],
            'chief_complaint' => $validated['chief_complaint'] ?? null,
            'created_by' => auth()->id(),
        ]);

        AuditLog::log(
            auth()->id(),
            'create',
            'Visit',
            $visit->id,
            null,
            $visit->toArray(),
            "Mendaftarkan antrean pasien (No. {$queueNumber})"
        );

        // Optional: Create initial medical record if objective or vital signs are provided
        if ($request->anyFilled(['objective', 'blood_pressure_systolic', 'blood_pressure_diastolic', 'heart_rate', 'temperature', 'weight', 'height', 'oxygen_saturation'])) {
            \App\Models\MedicalRecord::create([
                'visit_id' => $visit->id,
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'subjective' => $validated['chief_complaint'] ?? null,
                'objective' => $validated['objective'] ?? null,
                'blood_pressure_systolic' => $validated['blood_pressure_systolic'] ?? null,
                'blood_pressure_diastolic' => $validated['blood_pressure_diastolic'] ?? null,
                'heart_rate' => $validated['heart_rate'] ?? null,
                'temperature' => $validated['temperature'] ?? null,
                'weight' => $validated['weight'] ?? null,
                'height' => $validated['height'] ?? null,
                'oxygen_saturation' => $validated['oxygen_saturation'] ?? null,
            ]);
        }

        return back()->with('success', "Berhasil menambahkan antrean nomor {$queueNumber}");
    }

    /**
     * Update the status / doctor of the specified visit.
     */
    public function update(Request $request, Visit $visit)
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['waiting', 'called', 'in_progress', 'done', 'cancelled'])],
            'doctor_id' => 'nullable|exists:doctors,id',
            'chief_complaint' => 'nullable|string',
        ]);

        $oldData = $visit->toArray();
        
        if (isset($validated['status'])) {
            // Admin cannot start serving (in_progress status)
            if ($validated['status'] === 'in_progress' && auth()->user()->role === 'admin') {
                return back()->with('error', 'Admin tidak diperbolehkan melayani pasien.');
            }
            $visit->status = $validated['status'];
        }
        if (array_key_exists('doctor_id', $validated)) {
            $visit->doctor_id = $validated['doctor_id'];
        }
        if (array_key_exists('chief_complaint', $validated)) {
            $visit->chief_complaint = $validated['chief_complaint'];
        }

        $visit->save();

        AuditLog::log(
            auth()->id(),
            'update',
            'Visit',
            $visit->id,
            $oldData,
            $visit->toArray(),
            "Update antrean no {$visit->queue_number}: status menjadi {$visit->status}"
        );

        return back()->with('success', 'Data antrean berhasil diupdate.');
    }

    /**
     * Remove the specified visit from storage.
     */
    public function destroy(Visit $visit)
    {
        // Only allow delete if waiting ? Or maybe cancelled instead?
        // Usually we don't delete visits to keep history, but if it was a mistake:
        if ($visit->status !== 'waiting') {
            return back()->with('error', 'Hanya antrean berstatus Menunggu yang bisa dihapus jikalau salah input. Gunakan fitur batalkan untuk yang lain.');
        }

        $old = $visit->toArray();
        $num = $visit->queue_number;
        $visit->delete();

        AuditLog::log(
            auth()->id(),
            'delete',
            'Visit',
            $visit->id,
            $old,
            null,
            "Menghapus antrean no {$num} (salah input)"
        );

        return back()->with('success', 'Antrean berhasil dihapus.');
    }
}
