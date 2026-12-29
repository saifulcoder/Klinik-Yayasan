<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\SatusehatConfig;
use App\Models\SatusehatSyncLog;
use App\Models\Visit;
use App\Services\Satusehat\SatusehatService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SatusehatController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return redirect()->route('dashboard')->with('error', 'Silakan pilih klinik aktif terlebih dahulu.');
        }

        $config = SatusehatConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            [
                'is_enabled' => false,
                'mode' => 'mock',
                'location_name' => 'Poli Umum',
                'auto_sync_on_rme' => false,
            ]
        );

        $search = trim((string) $request->query('search', ''));
        $logStatus = trim((string) $request->query('log_status', ''));
        $logResource = trim((string) $request->query('log_resource', ''));

        $visits = Visit::with([
            'patient:id,name,medical_record_number,nik,ihs_number',
            'doctor.user:id,name',
            'medicalRecord:id,visit_id,icd10_code,icd10_description,secondary_diagnoses,icd9_procedures,satusehat_synced_at',
        ])
            ->where('clinic_id', $clinicId)
            ->where('status', 'done')
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('patient', function ($p) use ($search) {
                    $p->where('name', 'like', "%{$search}%")
                        ->orWhere('medical_record_number', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('visit_date')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $patients = Patient::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('medical_record_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            })
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get(['id', 'name', 'medical_record_number', 'nik', 'ihs_number', 'patient_type']);

        $doctors = Doctor::with('user:id,name,email')
            ->where('clinic_id', $clinicId)
            ->get(['id', 'user_id', 'clinic_id', 'sip_number', 'nik', 'ihs_number', 'specialization']);

        $logs = SatusehatSyncLog::with(['patient:id,name,medical_record_number'])
            ->where('clinic_id', $clinicId)
            ->when(in_array($logStatus, ['success', 'failed'], true), fn ($q) => $q->where('status', $logStatus))
            ->when($logResource !== '', fn ($q) => $q->where('resource_type', $logResource))
            ->latest('id')
            ->limit(40)
            ->get();

        $stats = [
            'total_done_visits' => Visit::where('clinic_id', $clinicId)->where('status', 'done')->count(),
            'synced_visits' => Visit::where('clinic_id', $clinicId)->whereNotNull('satusehat_encounter_id')->count(),
            'synced_resources' => SatusehatSyncLog::where('clinic_id', $clinicId)->where('status', 'success')->count(),
            'failed_resources' => SatusehatSyncLog::where('clinic_id', $clinicId)->where('status', 'failed')->count(),
            'patients_with_ihs' => Patient::whereNotNull('ihs_number')->where('ihs_number', '!=', '')->count(),
            'total_patients' => Patient::count(),
        ];

        return Inertia::render('Integrations/Satusehat', [
            'config' => $config->toSafeArray(),
            'stats' => $stats,
            'visits' => $visits,
            'patients' => $patients,
            'doctors' => $doctors,
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'log_status' => $logStatus,
                'log_resource' => $logResource,
            ],
            'canManageConfig' => in_array(auth()->user()->role, ['super_admin', 'manager'], true),
        ]);
    }

    public function updateConfig(Request $request)
    {
        if (! in_array(auth()->user()->role, ['super_admin', 'manager'], true)) {
            abort(403, 'Hanya Super Admin atau Manager yang dapat mengubah kredensial SATUSEHAT.');
        }

        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'mode' => ['required', Rule::in(['mock', 'staging', 'production'])],
            'organization_id' => 'nullable|string|max:100',
            'location_id' => 'nullable|string|max:100',
            'location_name' => 'nullable|string|max:150',
            'client_id' => 'nullable|string|max:255',
            'client_secret' => 'nullable|string|max:255',
            'auto_sync_on_rme' => 'required|boolean',
        ]);

        $config = SatusehatConfig::firstOrNew(['clinic_id' => $clinicId]);
        $config->is_enabled = $validated['is_enabled'];
        $config->mode = $validated['mode'];
        $config->organization_id = $validated['organization_id'] ?: null;
        $config->location_id = $validated['location_id'] ?: null;
        $config->location_name = $validated['location_name'] ?: null;
        $config->auto_sync_on_rme = $validated['auto_sync_on_rme'];

        if (filled($validated['client_id'] ?? null)) {
            $config->client_id = trim($validated['client_id']);
        }
        if (filled($validated['client_secret'] ?? null)) {
            $config->client_secret = trim($validated['client_secret']);
        }

        $config->save();

        AuditLog::record(
            'update',
            'SatusehatConfig',
            $config->id,
            null,
            ['mode' => $config->mode, 'is_enabled' => $config->is_enabled, 'organization_id' => $config->organization_id],
            "Memperbarui konfigurasi SATUSEHAT ({$config->mode})"
        );

        return back()->with('success', 'Konfigurasi SATUSEHAT berhasil disimpan.');
    }

    public function testConnection(SatusehatService $service)
    {
        if (! in_array(auth()->user()->role, ['super_admin', 'manager'], true)) {
            abort(403);
        }

        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $config = SatusehatConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => false, 'mode' => 'mock']
        );

        $result = $service->testConnection($config);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function lookupPatientIhs(Patient $patient, SatusehatService $service)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $config = SatusehatConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => true, 'mode' => 'mock']
        );

        $result = $service->lookupPatientIhs($patient, $config);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function lookupDoctorIhs(Request $request, Doctor $doctor, SatusehatService $service)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId || $doctor->clinic_id !== $clinicId) {
            return back()->with('error', 'Akses ditolak.');
        }

        if ($request->filled('nik')) {
            $request->validate(['nik' => 'digits:16']);
            $doctor->update(['nik' => $request->input('nik')]);
        }

        $config = SatusehatConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => true, 'mode' => 'mock']
        );

        $result = $service->lookupPractitionerIhs($doctor->fresh(), $config);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function syncVisit(Visit $visit, SatusehatService $service)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId || $visit->clinic_id !== $clinicId) {
            return back()->with('error', 'Akses ditolak.');
        }

        $config = SatusehatConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => false, 'mode' => 'mock']
        );

        $result = $service->syncVisitBundle($visit, $config);

        AuditLog::record(
            'create',
            'SatusehatSync',
            $visit->id,
            null,
            ['synced' => $result['synced'], 'failed' => $result['failed'], 'encounter_id' => $result['encounter_id']],
            "Sinkronisasi kunjungan #{$visit->id} ke SATUSEHAT ({$config->mode})"
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
