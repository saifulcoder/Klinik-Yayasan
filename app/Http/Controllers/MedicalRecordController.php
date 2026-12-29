<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Icd10Code;
use App\Models\Icd9Code;
use App\Models\MedicalRecord;
use App\Models\PcareConfig;
use App\Models\SatusehatConfig;
use App\Models\Visit;
use App\Services\Pcare\PcareService;
use App\Services\Satusehat\SatusehatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MedicalRecordController extends Controller
{
    /**
     * Async autocomplete endpoint for ICD-10 diagnoses.
     */
    public function searchIcd10(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        $codes = $term === ''
            ? Icd10Code::where('is_common', true)->orderBy('code')->limit(15)->get(['code', 'name_en', 'name_id', 'category'])
            : Icd10Code::search($term)->limit(20)->get(['code', 'name_en', 'name_id', 'category']);

        return response()->json($codes);
    }

    /**
     * Async autocomplete endpoint for ICD-9-CM procedures.
     */
    public function searchIcd9(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));

        $codes = $term === ''
            ? Icd9Code::where('is_common', true)->orderBy('code')->limit(15)->get(['code', 'name_en', 'name_id', 'category'])
            : Icd9Code::search($term)->limit(20)->get(['code', 'name_en', 'name_id', 'category']);

        return response()->json($codes);
    }

    /**
     * Show the form for creating or editing the medical record for a specific visit.
     */
    public function edit(Visit $visit)
    {
        if ($visit->clinic_id !== session('active_clinic_id')) {
            return redirect()->route('visits.index')->with('error', 'Akses ditolak. Pasien berbeda klinik.');
        }

        if (auth()->user()->role === 'admin') {
            return redirect()->route('visits.index')->with('error', 'Admin tidak memiliki hak akses untuk melayani pasien.');
        }

        $visit->load([
            'patient',
            'patient.santriDetail',
            'patient.employeeDetail',
            'doctor.user',
            'medicalRecord',
            'prescription.items.medicine',
            'prescription.items.medicineStock',
        ]);

        $history = MedicalRecord::with(['visit.doctor.user', 'visit.prescription.items.medicine'])
            ->where('patient_id', $visit->patient_id)
            ->where('visit_id', '!=', $visit->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $consciousnessOptions = collect(MedicalRecord::CONSCIOUSNESS_OPTIONS)
            ->map(fn ($meta, $value) => ['value' => $value, 'label' => $meta['label']])
            ->values();

        $dischargeStatusOptions = collect(MedicalRecord::DISCHARGE_STATUS_OPTIONS)
            ->map(fn ($meta, $value) => ['value' => $value, 'label' => $meta['label']])
            ->values();

        $commonIcd10 = Icd10Code::where('is_common', true)
            ->orderBy('code')
            ->limit(12)
            ->get(['code', 'name_en', 'name_id', 'category']);

        $commonIcd9 = Icd9Code::where('is_common', true)
            ->orderBy('code')
            ->limit(12)
            ->get(['code', 'name_en', 'name_id', 'category']);

        return Inertia::render('MedicalRecords/Edit', [
            'visit' => $visit,
            'history' => $history,
            'consciousnessOptions' => $consciousnessOptions,
            'dischargeStatusOptions' => $dischargeStatusOptions,
            'commonIcd10' => $commonIcd10,
            'commonIcd9' => $commonIcd9,
        ]);
    }

    /**
     * Store or Update the medical record.
     */
    public function store(Request $request, Visit $visit)
    {
        if ($visit->clinic_id !== session('active_clinic_id')) {
            return redirect()->route('visits.index')->with('error', 'Akses ditolak.');
        }

        if (auth()->user()->role === 'admin') {
            return redirect()->route('visits.index')->with('error', 'Akses ditolak.');
        }

        $validated = $request->validate([
            'subjective' => 'nullable|string',
            'objective' => 'nullable|string',
            'assessment' => 'nullable|string',
            'plan' => 'nullable|string',
            'icd10_code' => 'nullable|string|max:20',
            'icd10_description' => 'nullable|string|max:255',
            'secondary_diagnoses' => 'nullable|array|max:10',
            'secondary_diagnoses.*.code' => 'required|string|max:20',
            'secondary_diagnoses.*.description' => 'required|string|max:255',
            'icd9_procedures' => 'nullable|array|max:15',
            'icd9_procedures.*.code' => 'required|string|max:20',
            'icd9_procedures.*.description' => 'required|string|max:255',
            'icd9_procedures.*.notes' => 'nullable|string|max:255',
            'blood_pressure_systolic' => 'nullable|integer|min:0|max:350',
            'blood_pressure_diastolic' => 'nullable|integer|min:0|max:250',
            'heart_rate' => 'nullable|integer|min:0|max:300',
            'temperature' => 'nullable|numeric|min:20|max:45',
            'weight' => 'nullable|numeric|min:0|max:500',
            'height' => 'nullable|numeric|min:0|max:300',
            'oxygen_saturation' => 'nullable|integer|min:0|max:100',
            'respiratory_rate' => 'nullable|integer|min:4|max:80',
            'consciousness' => ['nullable', 'string', Rule::in(array_keys(MedicalRecord::CONSCIOUSNESS_OPTIONS))],
            'gcs_eye' => 'nullable|integer|min:1|max:4',
            'gcs_verbal' => 'nullable|integer|min:1|max:5',
            'gcs_motor' => 'nullable|integer|min:1|max:6',
            'allergy_notes' => 'nullable|string|max:1000',
            'physical_exam_notes' => 'nullable|string|max:2000',
            'follow_up_date' => 'nullable|date',
            'follow_up_notes' => 'nullable|string',
            'discharge_status' => ['nullable', 'string', Rule::in(array_keys(MedicalRecord::DISCHARGE_STATUS_OPTIONS))],
        ]);

        // Auto-assign logged-in doctor if visit is still in general queue
        $doctorId = $visit->doctor_id;
        if (! $doctorId && auth()->user()->role === 'doctor' && auth()->user()->doctor) {
            $doctorId = auth()->user()->doctor->id;
            $visit->update(['doctor_id' => $doctorId]);
        }

        // Normalize secondary diagnoses & ICD-9-CM procedures
        $secondaryDiagnoses = collect($validated['secondary_diagnoses'] ?? [])
            ->map(fn ($item) => [
                'code' => strtoupper(trim($item['code'])),
                'description' => trim($item['description']),
            ])
            ->values()
            ->all();

        $icd9Procedures = collect($validated['icd9_procedures'] ?? [])
            ->map(fn ($item) => [
                'code' => trim($item['code']),
                'description' => trim($item['description']),
                'notes' => isset($item['notes']) && trim((string) $item['notes']) !== '' ? trim((string) $item['notes']) : null,
            ])
            ->values()
            ->all();

        $bmiData = MedicalRecord::calculateBmi(
            isset($validated['weight']) ? (float) $validated['weight'] : null,
            isset($validated['height']) ? (float) $validated['height'] : null
        );

        $gcsTotal = MedicalRecord::calculateGcsTotal(
            isset($validated['gcs_eye']) ? (int) $validated['gcs_eye'] : null,
            isset($validated['gcs_verbal']) ? (int) $validated['gcs_verbal'] : null,
            isset($validated['gcs_motor']) ? (int) $validated['gcs_motor'] : null
        );

        $record = MedicalRecord::firstOrNew(['visit_id' => $visit->id]);
        $oldData = $record->exists ? $record->toArray() : null;

        $record->patient_id = $visit->patient_id;
        $record->doctor_id = $doctorId;

        $record->fill($validated);
        $record->icd10_code = isset($validated['icd10_code']) && trim($validated['icd10_code']) !== ''
            ? strtoupper(trim($validated['icd10_code']))
            : null;
        $record->secondary_diagnoses = $secondaryDiagnoses ?: null;
        $record->icd9_procedures = $icd9Procedures ?: null;
        $record->bmi = $bmiData['bmi'];
        $record->bmi_category = $bmiData['bmi_category'];
        $record->gcs_total = $gcsTotal;
        $record->save();

        $visit->update(['status' => 'done']);

        AuditLog::log(
            auth()->id(),
            $oldData ? 'update' : 'create',
            'MedicalRecord',
            $record->id,
            $oldData,
            $record->toArray(),
            "Menyimpan rekam medis untuk antrean {$visit->queue_number} (RM: {$visit->patient->medical_record_number})"
        );

        // Optional auto-sync to SATUSEHAT when enabled for this clinic
        $satusehatConfig = SatusehatConfig::where('clinic_id', $visit->clinic_id)->first();
        if ($satusehatConfig && $satusehatConfig->is_enabled && $satusehatConfig->auto_sync_on_rme) {
            try {
                app(SatusehatService::class)->syncVisitBundle($visit->fresh(), $satusehatConfig);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Optional auto-sync to BPJS PCare when enabled for this clinic
        $pcareConfig = PcareConfig::where('clinic_id', $visit->clinic_id)->first();
        if ($pcareConfig && $pcareConfig->is_enabled && $pcareConfig->auto_sync_on_rme) {
            $hasBpjs = strlen(preg_replace('/\D+/', '', (string) $visit->patient?->bpjs_number)) === 13;
            if ($hasBpjs || $pcareConfig->isMock()) {
                try {
                    app(PcareService::class)->syncVisit($visit->fresh(), $pcareConfig);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return redirect()->route('visits.index')->with('success', 'Rekam Medis berhasil disimpan dan antrean diselesaikan.');
    }
}
