<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PcareConfig;
use App\Models\PcareSyncLog;
use App\Models\Visit;
use App\Services\Pcare\PcareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PcareController extends Controller
{
    public function index(Request $request)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return redirect()->route('dashboard')->with('error', 'Silakan pilih klinik aktif terlebih dahulu.');
        }

        $config = PcareConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            [
                'is_enabled' => false,
                'mode' => 'mock',
                'app_code' => config('pcare.default_app_code', '095'),
                'default_poli_code' => config('pcare.default_poli_code', '001'),
                'default_poli_name' => config('pcare.default_poli_name', 'POLI UMUM'),
                'auto_sync_on_rme' => false,
            ]
        );

        $search = trim((string) $request->query('search', ''));
        $logStatus = trim((string) $request->query('log_status', ''));
        $logAction = trim((string) $request->query('log_action', ''));

        $visits = Visit::with([
            'patient:id,name,medical_record_number,nik,bpjs_number,bpjs_status',
            'doctor.user:id,name',
            'medicalRecord:id,visit_id,icd10_code,icd10_description,discharge_status',
        ])
            ->where('clinic_id', $clinicId)
            ->where('status', 'done')
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('patient', function ($p) use ($search) {
                    $p->where('name', 'like', "%{$search}%")
                        ->orWhere('medical_record_number', 'like', "%{$search}%")
                        ->orWhere('bpjs_number', 'like', "%{$search}%");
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
                    ->orWhere('bpjs_number', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            })
            ->orderByDesc('updated_at')
            ->limit(25)
            ->get(['id', 'name', 'medical_record_number', 'nik', 'bpjs_number', 'bpjs_status', 'bpjs_provider_name', 'bpjs_checked_at']);

        $doctors = Doctor::with('user:id,name,email')
            ->where('clinic_id', $clinicId)
            ->get(['id', 'user_id', 'clinic_id', 'sip_number', 'pcare_doctor_code', 'specialization']);

        $logs = PcareSyncLog::with(['patient:id,name,medical_record_number'])
            ->where('clinic_id', $clinicId)
            ->when(in_array($logStatus, ['success', 'failed'], true), fn ($q) => $q->where('status', $logStatus))
            ->when($logAction !== '', fn ($q) => $q->where('action', $logAction))
            ->latest('id')
            ->limit(40)
            ->get();

        $stats = [
            'total_done_visits' => Visit::where('clinic_id', $clinicId)->where('status', 'done')->count(),
            'bridged_visits' => Visit::where('clinic_id', $clinicId)->whereNotNull('pcare_no_kunjungan')->count(),
            'success_logs' => PcareSyncLog::where('clinic_id', $clinicId)->where('status', 'success')->count(),
            'failed_logs' => PcareSyncLog::where('clinic_id', $clinicId)->where('status', 'failed')->count(),
            'active_bpjs_patients' => Patient::where('bpjs_status', 'AKTIF')->count(),
            'total_patients' => Patient::count(),
        ];

        return Inertia::render('Integrations/Pcare', [
            'config' => $config->toSafeArray(),
            'stats' => $stats,
            'visits' => $visits,
            'patients' => $patients,
            'doctors' => $doctors,
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'log_status' => $logStatus,
                'log_action' => $logAction,
            ],
            'canManageConfig' => in_array(auth()->user()->role, ['super_admin', 'manager'], true),
        ]);
    }

    public function updateConfig(Request $request)
    {
        if (! in_array(auth()->user()->role, ['super_admin', 'manager'], true)) {
            abort(403, 'Hanya Super Admin atau Manager yang dapat mengubah kredensial BPJS PCare.');
        }

        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $validated = $request->validate([
            'is_enabled' => 'required|boolean',
            'mode' => ['required', Rule::in(['mock', 'dev', 'production'])],
            'app_code' => 'nullable|string|max:20',
            'default_poli_code' => 'nullable|string|max:20',
            'default_poli_name' => 'nullable|string|max:100',
            'cons_id' => 'nullable|string|max:255',
            'secret_key' => 'nullable|string|max:255',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'user_key' => 'nullable|string|max:255',
            'auto_sync_on_rme' => 'required|boolean',
        ]);

        $config = PcareConfig::firstOrNew(['clinic_id' => $clinicId]);
        $config->is_enabled = $validated['is_enabled'];
        $config->mode = $validated['mode'];
        $config->app_code = $validated['app_code'] ?: '095';
        $config->default_poli_code = $validated['default_poli_code'] ?: '001';
        $config->default_poli_name = $validated['default_poli_name'] ?: 'POLI UMUM';
        $config->auto_sync_on_rme = $validated['auto_sync_on_rme'];

        foreach (['cons_id', 'secret_key', 'username', 'password', 'user_key'] as $secretField) {
            if (filled($validated[$secretField] ?? null)) {
                $config->{$secretField} = trim($validated[$secretField]);
            }
        }

        $config->save();

        AuditLog::record(
            'update',
            'PcareConfig',
            $config->id,
            null,
            ['mode' => $config->mode, 'is_enabled' => $config->is_enabled, 'default_poli_code' => $config->default_poli_code],
            "Memperbarui konfigurasi BPJS PCare ({$config->mode})"
        );

        return back()->with('success', 'Konfigurasi BPJS PCare berhasil disimpan.');
    }

    public function testConnection(PcareService $service)
    {
        if (! in_array(auth()->user()->role, ['super_admin', 'manager'], true)) {
            abort(403);
        }

        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $config = PcareConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => false, 'mode' => 'mock']
        );

        $result = $service->testConnection($config);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function lookupPeserta(Request $request, PcareService $service): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['noka', 'nik'])],
            'identifier' => 'required|string|max:32',
        ]);

        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return response()->json(['ok' => false, 'data' => null, 'message' => 'Klinik aktif belum dipilih.'], 422);
        }

        $config = PcareConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => true, 'mode' => 'mock']
        );

        $result = $service->lookupPeserta($validated['identifier'], $validated['type'], $config);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function checkPatientBpjs(Patient $patient, PcareService $service)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId) {
            return back()->with('error', 'Klinik aktif belum dipilih.');
        }

        $config = PcareConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => true, 'mode' => 'mock']
        );

        if (filled($patient->bpjs_number) && strlen(preg_replace('/\D+/', '', $patient->bpjs_number)) === 13) {
            $result = $service->lookupPeserta($patient->bpjs_number, 'noka', $config, $patient);
        } elseif (filled($patient->nik) && strlen(preg_replace('/\D+/', '', $patient->nik)) === 16) {
            $result = $service->lookupPeserta($patient->nik, 'nik', $config, $patient);
        } else {
            return back()->with('error', 'Lengkapi No. BPJS (13 digit) atau NIK (16 digit) pasien terlebih dahulu.');
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function updateDoctorCode(Request $request, Doctor $doctor)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId || $doctor->clinic_id !== $clinicId) {
            return back()->with('error', 'Akses ditolak.');
        }

        $validated = $request->validate([
            'pcare_doctor_code' => 'required|string|max:32',
        ]);

        $doctor->update(['pcare_doctor_code' => trim($validated['pcare_doctor_code'])]);

        return back()->with('success', 'Kode dokter PCare berhasil diperbarui.');
    }

    public function syncVisit(Visit $visit, PcareService $service)
    {
        $clinicId = session('active_clinic_id');
        if (! $clinicId || $visit->clinic_id !== $clinicId) {
            return back()->with('error', 'Akses ditolak.');
        }

        $config = PcareConfig::firstOrCreate(
            ['clinic_id' => $clinicId],
            ['is_enabled' => false, 'mode' => 'mock']
        );

        $result = $service->syncVisit($visit, $config);

        AuditLog::record(
            'create',
            'PcareSync',
            $visit->id,
            null,
            ['no_urut' => $result['no_urut'], 'no_kunjungan' => $result['no_kunjungan']],
            "Bridging kunjungan #{$visit->id} ke BPJS PCare ({$config->mode})"
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
