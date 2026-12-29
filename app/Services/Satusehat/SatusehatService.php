<?php

namespace App\Services\Satusehat;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\SatusehatConfig;
use App\Models\SatusehatSyncLog;
use App\Models\Visit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class SatusehatService
{
    public function __construct(
        private readonly FhirPayloadBuilder $builder = new FhirPayloadBuilder()
    ) {}

    public function getAccessToken(SatusehatConfig $config): string
    {
        if ($config->isMock()) {
            return 'mock-satusehat-token-' . $config->clinic_id;
        }

        if (! $config->hasCredentials()) {
            throw new \RuntimeException('Kredensial SATUSEHAT (Organization ID, Client ID, Client Secret) belum lengkap.');
        }

        $cacheKey = "satusehat_token_{$config->clinic_id}_{$config->mode}";

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($config) {
            $endpoints = $config->endpoints();
            $response = Http::asForm()
                ->timeout((int) config('satusehat.timeout', 20))
                ->post("{$endpoints['auth']}/accesstoken?grant_type=client_credentials", [
                    'client_id' => $config->client_id,
                    'client_secret' => $config->client_secret,
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('Gagal mengambil token OAuth2 SATUSEHAT: HTTP ' . $response->status() . ' ' . $response->body());
            }

            $token = $response->json('access_token');
            if (! $token) {
                throw new \RuntimeException('Respons OAuth2 SATUSEHAT tidak berisi access_token.');
            }

            return $token;
        });
    }

    /**
     * @return array{ok: bool, message: string, mode: string}
     */
    public function testConnection(SatusehatConfig $config): array
    {
        if ($config->isMock()) {
            $message = 'Koneksi Simulator Mock SATUSEHAT berhasil. Siap menguji lookup IHS & pengiriman FHIR R4 tanpa kredensial Kemenkes.';
            $config->update([
                'last_tested_at' => now(),
                'last_test_status' => 'success',
                'last_test_message' => $message,
            ]);

            return ['ok' => true, 'message' => $message, 'mode' => 'mock'];
        }

        try {
            $token = $this->getAccessToken($config);
            $endpoints = $config->endpoints();
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout((int) config('satusehat.timeout', 20))
                ->get("{$endpoints['fhir']}/Organization/{$config->organization_id}");

            if ($response->successful()) {
                $orgName = $response->json('name') ?? $config->organization_id;
                $message = "Terhubung ke SATUSEHAT ({$config->mode}) — Organisasi: {$orgName}.";
                $config->update([
                    'last_tested_at' => now(),
                    'last_test_status' => 'success',
                    'last_test_message' => $message,
                ]);

                return ['ok' => true, 'message' => $message, 'mode' => $config->mode];
            }

            $message = "Gagal verifikasi Organization ID (HTTP {$response->status()}).";
            $config->update([
                'last_tested_at' => now(),
                'last_test_status' => 'failed',
                'last_test_message' => $message,
            ]);

            return ['ok' => false, 'message' => $message, 'mode' => $config->mode];
        } catch (Throwable $e) {
            $config->update([
                'last_tested_at' => now(),
                'last_test_status' => 'failed',
                'last_test_message' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => $e->getMessage(), 'mode' => $config->mode];
        }
    }

    /**
     * @return array{ok: bool, ihs_number: ?string, message: string}
     */
    public function lookupPatientIhs(Patient $patient, SatusehatConfig $config): array
    {
        $nik = preg_replace('/\D+/', '', (string) $patient->nik);
        if (strlen($nik) !== 16) {
            return [
                'ok' => false,
                'ihs_number' => null,
                'message' => 'NIK pasien harus 16 digit untuk lookup IHS Number.',
            ];
        }

        $query = ['identifier' => "https://fhir.kemkes.go.id/id/nik|{$nik}"];

        if ($config->isMock()) {
            $ihs = 'P' . str_pad((string) (crc32("patient:{$nik}") % 10000000000), 10, '0', STR_PAD_LEFT);
            $patient->update(['ihs_number' => $ihs]);

            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'patient_id' => $patient->id,
                'resource_type' => 'Patient',
                'action' => 'lookup',
                'status' => 'success',
                'mode' => 'mock',
                'fhir_id' => $ihs,
                'http_status' => 200,
                'request_payload' => $query,
                'response_payload' => [
                    'resourceType' => 'Bundle',
                    'total' => 1,
                    'entry' => [['resource' => ['resourceType' => 'Patient', 'id' => $ihs, 'name' => [['text' => $patient->name]]]]],
                ],
                'synced_at' => now(),
            ]);

            return ['ok' => true, 'ihs_number' => $ihs, 'message' => "IHS pasien ditemukan (Mock): {$ihs}"];
        }

        try {
            $token = $this->getAccessToken($config);
            $endpoints = $config->endpoints();
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout((int) config('satusehat.timeout', 20))
                ->get("{$endpoints['fhir']}/Patient", $query);

            $body = $response->json() ?? [];
            $ihs = $body['entry'][0]['resource']['id'] ?? null;
            $ok = $response->successful() && filled($ihs);

            if ($ok) {
                $patient->update(['ihs_number' => $ihs]);
            }

            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'patient_id' => $patient->id,
                'resource_type' => 'Patient',
                'action' => 'lookup',
                'status' => $ok ? 'success' : 'failed',
                'mode' => $config->mode,
                'fhir_id' => $ihs,
                'http_status' => $response->status(),
                'request_payload' => $query,
                'response_payload' => $body,
                'error_message' => $ok ? null : 'Pasien tidak ditemukan di SATUSEHAT atau gagal lookup.',
                'synced_at' => now(),
            ]);

            return [
                'ok' => $ok,
                'ihs_number' => $ihs,
                'message' => $ok ? "IHS pasien ditemukan: {$ihs}" : 'IHS pasien tidak ditemukan di SATUSEHAT.',
            ];
        } catch (Throwable $e) {
            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'patient_id' => $patient->id,
                'resource_type' => 'Patient',
                'action' => 'lookup',
                'status' => 'failed',
                'mode' => $config->mode,
                'request_payload' => $query,
                'error_message' => $e->getMessage(),
                'synced_at' => now(),
            ]);

            return ['ok' => false, 'ihs_number' => null, 'message' => $e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, ihs_number: ?string, message: string}
     */
    public function lookupPractitionerIhs(Doctor $doctor, SatusehatConfig $config): array
    {
        $nik = preg_replace('/\D+/', '', (string) $doctor->nik);
        if (strlen($nik) !== 16) {
            return [
                'ok' => false,
                'ihs_number' => null,
                'message' => 'NIK dokter harus 16 digit untuk lookup IHS Practitioner.',
            ];
        }

        $query = ['identifier' => "https://fhir.kemkes.go.id/id/nik|{$nik}"];

        if ($config->isMock()) {
            $ihs = 'N' . str_pad((string) (crc32("practitioner:{$nik}") % 10000000000), 10, '0', STR_PAD_LEFT);
            $doctor->update(['ihs_number' => $ihs]);

            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'resource_type' => 'Practitioner',
                'action' => 'lookup',
                'status' => 'success',
                'mode' => 'mock',
                'fhir_id' => $ihs,
                'http_status' => 200,
                'request_payload' => $query,
                'response_payload' => [
                    'resourceType' => 'Bundle',
                    'total' => 1,
                    'entry' => [['resource' => ['resourceType' => 'Practitioner', 'id' => $ihs, 'name' => [['text' => $doctor->user?->name ?? 'Dokter']]]]],
                ],
                'synced_at' => now(),
            ]);

            return ['ok' => true, 'ihs_number' => $ihs, 'message' => "IHS dokter ditemukan (Mock): {$ihs}"];
        }

        try {
            $token = $this->getAccessToken($config);
            $endpoints = $config->endpoints();
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout((int) config('satusehat.timeout', 20))
                ->get("{$endpoints['fhir']}/Practitioner", $query);

            $body = $response->json() ?? [];
            $ihs = $body['entry'][0]['resource']['id'] ?? null;
            $ok = $response->successful() && filled($ihs);

            if ($ok) {
                $doctor->update(['ihs_number' => $ihs]);
            }

            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'resource_type' => 'Practitioner',
                'action' => 'lookup',
                'status' => $ok ? 'success' : 'failed',
                'mode' => $config->mode,
                'fhir_id' => $ihs,
                'http_status' => $response->status(),
                'request_payload' => $query,
                'response_payload' => $body,
                'error_message' => $ok ? null : 'Practitioner tidak ditemukan di SATUSEHAT.',
                'synced_at' => now(),
            ]);

            return [
                'ok' => $ok,
                'ihs_number' => $ihs,
                'message' => $ok ? "IHS dokter ditemukan: {$ihs}" : 'IHS dokter tidak ditemukan di SATUSEHAT.',
            ];
        } catch (Throwable $e) {
            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'resource_type' => 'Practitioner',
                'action' => 'lookup',
                'status' => 'failed',
                'mode' => $config->mode,
                'request_payload' => $query,
                'error_message' => $e->getMessage(),
                'synced_at' => now(),
            ]);

            return ['ok' => false, 'ihs_number' => null, 'message' => $e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, synced: int, failed: int, encounter_id: ?string, message: string}
     */
    public function syncVisitBundle(Visit $visit, SatusehatConfig $config): array
    {
        if (! $config->is_enabled) {
            return [
                'ok' => false,
                'synced' => 0,
                'failed' => 0,
                'encounter_id' => $visit->satusehat_encounter_id,
                'message' => 'Integrasi SATUSEHAT belum diaktifkan untuk klinik ini.',
            ];
        }

        $visit->loadMissing(['clinic', 'patient', 'doctor.user', 'medicalRecord']);
        $patient = $visit->patient;
        $doctor = $visit->doctor;
        $record = $visit->medicalRecord;

        // 1. Resolve Patient IHS
        $patientIhs = $patient?->ihs_number;
        if (! $patientIhs && $patient) {
            if (strlen(preg_replace('/\D+/', '', (string) $patient->nik)) === 16) {
                $lookup = $this->lookupPatientIhs($patient, $config);
                $patientIhs = $lookup['ihs_number'];
            } elseif ($config->isMock()) {
                $patientIhs = 'P' . str_pad((string) (crc32("mock-patient:{$patient->id}") % 10000000000), 10, '0', STR_PAD_LEFT);
                $patient->update(['ihs_number' => $patientIhs]);
            }
        }

        if (! $patientIhs) {
            return [
                'ok' => false,
                'synced' => 0,
                'failed' => 1,
                'encounter_id' => null,
                'message' => 'IHS Number pasien belum tersedia. Lengkapi NIK 16 digit atau lakukan lookup IHS.',
            ];
        }

        // 2. Resolve Practitioner IHS (optional fallback in mock)
        $practitionerIhs = $doctor?->ihs_number;
        if (! $practitionerIhs && $doctor) {
            if (strlen(preg_replace('/\D+/', '', (string) $doctor->nik)) === 16) {
                $lookup = $this->lookupPractitionerIhs($doctor, $config);
                $practitionerIhs = $lookup['ihs_number'];
            } elseif ($config->isMock()) {
                $practitionerIhs = 'N' . str_pad((string) (crc32("mock-doctor:{$doctor->id}") % 10000000000), 10, '0', STR_PAD_LEFT);
                $doctor->update(['ihs_number' => $practitionerIhs]);
            }
        }

        $synced = 0;
        $failed = 0;

        // 3. Encounter
        $encounterPayload = $this->builder->buildEncounter($visit, $config, $patientIhs, $practitionerIhs);
        $encounterRes = $this->sendResource('Encounter', $encounterPayload, $config, $visit, $record?->id);
        if (! $encounterRes['ok']) {
            return [
                'ok' => false,
                'synced' => 0,
                'failed' => 1,
                'encounter_id' => null,
                'message' => 'Gagal mengirim Encounter: ' . ($encounterRes['error'] ?? 'Unknown error'),
            ];
        }

        $encounterId = $encounterRes['fhir_id'];
        $visit->update([
            'satusehat_encounter_id' => $encounterId,
            'satusehat_synced_at' => now(),
        ]);
        $synced++;

        if (! $record) {
            return [
                'ok' => true,
                'synced' => $synced,
                'failed' => $failed,
                'encounter_id' => $encounterId,
                'message' => "Encounter berhasil disinkronkan ({$encounterId}).",
            ];
        }

        // 4. Primary & Secondary Conditions (ICD-10)
        $primaryConditionId = $record->satusehat_condition_id;
        if (filled($record->icd10_code)) {
            $condPayload = $this->builder->buildCondition(
                $visit,
                $patientIhs,
                $encounterId,
                $record->icd10_code,
                $record->icd10_description ?: $record->assessment ?: $record->icd10_code
            );
            $condRes = $this->sendResource('Condition', $condPayload, $config, $visit, $record->id);
            if ($condRes['ok']) {
                $primaryConditionId = $condRes['fhir_id'];
                $synced++;
            } else {
                $failed++;
            }
        }

        foreach ($record->secondary_diagnoses ?? [] as $diag) {
            if (empty($diag['code'])) {
                continue;
            }
            $secPayload = $this->builder->buildCondition(
                $visit,
                $patientIhs,
                $encounterId,
                $diag['code'],
                $diag['description'] ?? $diag['code']
            );
            $secRes = $this->sendResource('Condition', $secPayload, $config, $visit, $record->id);
            $secRes['ok'] ? $synced++ : $failed++;
        }

        // 5. Vital Sign Observations (LOINC)
        $observations = $this->builder->buildVitalObservations($record, $visit, $patientIhs, $encounterId, $practitionerIhs);
        foreach ($observations as $obsPayload) {
            $obsRes = $this->sendResource('Observation', $obsPayload, $config, $visit, $record->id);
            $obsRes['ok'] ? $synced++ : $failed++;
        }

        // 6. Procedures (ICD-9-CM)
        foreach ($record->icd9_procedures ?? [] as $proc) {
            if (empty($proc['code'])) {
                continue;
            }
            $procPayload = $this->builder->buildProcedure($proc, $visit, $patientIhs, $practitionerIhs, $encounterId);
            $procRes = $this->sendResource('Procedure', $procPayload, $config, $visit, $record->id);
            $procRes['ok'] ? $synced++ : $failed++;
        }

        $record->update([
            'satusehat_condition_id' => $primaryConditionId,
            'satusehat_synced_at' => now(),
        ]);

        return [
            'ok' => $failed === 0,
            'synced' => $synced,
            'failed' => $failed,
            'encounter_id' => $encounterId,
            'message' => $failed === 0
                ? "Sinkronisasi SATUSEHAT selesai: {$synced} resource FHIR berhasil terkirim ({$encounterId})."
                : "Sinkronisasi selesai sebagian: {$synced} berhasil, {$failed} gagal.",
        ];
    }

    /**
     * @return array{ok: bool, fhir_id: ?string, error: ?string}
     */
    private function sendResource(
        string $resourceType,
        array $payload,
        SatusehatConfig $config,
        Visit $visit,
        ?int $medicalRecordId
    ): array {
        if ($config->isMock()) {
            $fhirId = strtolower($resourceType) . '-' . (string) Str::uuid();
            $responsePayload = array_merge($payload, ['id' => $fhirId]);

            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'visit_id' => $visit->id,
                'medical_record_id' => $medicalRecordId,
                'patient_id' => $visit->patient_id,
                'resource_type' => $resourceType,
                'action' => 'create',
                'status' => 'success',
                'mode' => 'mock',
                'fhir_id' => $fhirId,
                'http_status' => 201,
                'request_payload' => $payload,
                'response_payload' => $responsePayload,
                'synced_at' => now(),
            ]);

            return ['ok' => true, 'fhir_id' => $fhirId, 'error' => null];
        }

        try {
            $token = $this->getAccessToken($config);
            $endpoints = $config->endpoints();
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout((int) config('satusehat.timeout', 20))
                ->post("{$endpoints['fhir']}/{$resourceType}", $payload);

            $body = $response->json() ?? [];
            $fhirId = $body['id'] ?? null;
            $ok = $response->successful() && filled($fhirId);
            $errorMsg = $ok ? null : ($body['issue'][0]['details']['text'] ?? $body['issue'][0]['diagnostics'] ?? "HTTP {$response->status()}");

            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'visit_id' => $visit->id,
                'medical_record_id' => $medicalRecordId,
                'patient_id' => $visit->patient_id,
                'resource_type' => $resourceType,
                'action' => 'create',
                'status' => $ok ? 'success' : 'failed',
                'mode' => $config->mode,
                'fhir_id' => $fhirId,
                'http_status' => $response->status(),
                'request_payload' => $payload,
                'response_payload' => $body,
                'error_message' => $errorMsg,
                'synced_at' => now(),
            ]);

            return ['ok' => $ok, 'fhir_id' => $fhirId, 'error' => $errorMsg];
        } catch (Throwable $e) {
            SatusehatSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'visit_id' => $visit->id,
                'medical_record_id' => $medicalRecordId,
                'patient_id' => $visit->patient_id,
                'resource_type' => $resourceType,
                'action' => 'create',
                'status' => 'failed',
                'mode' => $config->mode,
                'request_payload' => $payload,
                'error_message' => $e->getMessage(),
                'synced_at' => now(),
            ]);

            return ['ok' => false, 'fhir_id' => null, 'error' => $e->getMessage()];
        }
    }
}
