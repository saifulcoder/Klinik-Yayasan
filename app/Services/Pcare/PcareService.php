<?php

namespace App\Services\Pcare;

use App\Models\Patient;
use App\Models\PcareConfig;
use App\Models\PcareSyncLog;
use App\Models\Visit;
use Illuminate\Support\Facades\Http;
use Throwable;

class PcareService
{
    public function __construct(
        private readonly PcarePayloadBuilder $builder = new PcarePayloadBuilder()
    ) {}

    /**
     * @return array{ok: bool, message: string, mode: string}
     */
    public function testConnection(PcareConfig $config): array
    {
        if ($config->isMock()) {
            $message = 'Koneksi Simulator Mock BPJS PCare berhasil. Siap menguji cek peserta, pendaftaran, dan kunjungan FKTP.';
            $config->update([
                'last_tested_at' => now(),
                'last_test_status' => 'success',
                'last_test_message' => $message,
            ]);

            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'action' => 'test',
                'endpoint' => '/poli/fktp/0/5',
                'status' => 'success',
                'mode' => 'mock',
                'http_status' => 200,
                'response_payload' => [
                    'metaData' => ['code' => 200, 'message' => 'OK (Mock)'],
                    'response' => ['list' => [['kdPoli' => '001', 'nmPoli' => 'POLI UMUM']]],
                ],
                'synced_at' => now(),
            ]);

            return ['ok' => true, 'message' => $message, 'mode' => 'mock'];
        }

        if (! $config->hasCredentials()) {
            $message = 'Kredensial BPJS PCare (Cons ID, Secret Key, Username, Password, User Key) belum lengkap.';
            $config->update([
                'last_tested_at' => now(),
                'last_test_status' => 'failed',
                'last_test_message' => $message,
            ]);

            return ['ok' => false, 'message' => $message, 'mode' => $config->mode];
        }

        try {
            $ts = (string) time();
            $headers = BpjsCrypto::buildHeaders($config, $ts);
            $endpoint = '/poli/fktp/0/5';
            $response = Http::withHeaders($headers)
                ->timeout((int) config('pcare.timeout', 20))
                ->get($config->baseUrl() . $endpoint);

            $decoded = $this->parseResponse($response->json() ?? [], $config, $ts);
            $ok = $response->successful() && (int) ($decoded['metaData']['code'] ?? $response->status()) === 200;
            $message = $ok
                ? "Terhubung ke BPJS PCare ({$config->mode}) — Referensi poli FKTP diterima."
                : ($decoded['metaData']['message'] ?? "Gagal koneksi PCare (HTTP {$response->status()})");

            $config->update([
                'last_tested_at' => now(),
                'last_test_status' => $ok ? 'success' : 'failed',
                'last_test_message' => $message,
            ]);

            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'action' => 'test',
                'endpoint' => $endpoint,
                'status' => $ok ? 'success' : 'failed',
                'mode' => $config->mode,
                'http_status' => $response->status(),
                'response_payload' => $decoded,
                'error_message' => $ok ? null : $message,
                'synced_at' => now(),
            ]);

            return ['ok' => $ok, 'message' => $message, 'mode' => $config->mode];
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
     * @return array{ok: bool, data: ?array, message: string}
     */
    public function lookupPeserta(string $identifier, string $type, PcareConfig $config, ?Patient $patient = null): array
    {
        $clean = preg_replace('/\D+/', '', $identifier);
        $isNik = $type === 'nik';
        $expectedLen = $isNik ? 16 : 13;

        if (strlen($clean) !== $expectedLen) {
            return [
                'ok' => false,
                'data' => null,
                'message' => $isNik
                    ? 'NIK peserta harus 16 digit angka.'
                    : 'Nomor kartu BPJS harus 13 digit angka.',
            ];
        }

        $endpoint = $isNik ? "/peserta/nik/{$clean}" : "/peserta/{$clean}";

        if ($config->isMock()) {
            $noKartu = $isNik
                ? '000' . str_pad((string) (crc32("bpjs:{$clean}") % 10000000000), 10, '0', STR_PAD_LEFT)
                : $clean;
            $data = [
                'noKartu' => $noKartu,
                'nama' => $patient?->name ?? 'PESERTA SIMULATOR BPJS',
                'hubunganKeluarga' => 'Peserta',
                'sex' => $patient?->gender === 'P' ? 'P' : 'L',
                'tglLahir' => $patient?->date_of_birth?->format('d-m-Y') ?? '01-01-1990',
                'kdProviderPst' => [
                    'kdProvider' => '0114U001',
                    'nmProvider' => 'KLINIK UTAMA PUSAT (MOCK)',
                ],
                'jnsKelas' => ['kode' => '1', 'nama' => 'KELAS I'],
                'jnsPeserta' => ['kode' => '13', 'nama' => 'PEKERJA MANDIRI'],
                'aktif' => true,
                'ketAktif' => 'AKTIF',
                'noKTP' => $isNik ? $clean : ($patient?->nik ?? '3271010101900001'),
            ];

            if ($patient) {
                $patient->update([
                    'bpjs_number' => $patient->bpjs_number ?: $noKartu,
                    'bpjs_status' => $data['ketAktif'],
                    'bpjs_provider_code' => $data['kdProviderPst']['kdProvider'],
                    'bpjs_provider_name' => $data['kdProviderPst']['nmProvider'],
                    'bpjs_checked_at' => now(),
                ]);
            }

            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'patient_id' => $patient?->id,
                'action' => 'lookup_peserta',
                'endpoint' => $endpoint,
                'status' => 'success',
                'mode' => 'mock',
                'reference_no' => $noKartu,
                'http_status' => 200,
                'request_payload' => ['type' => $type, 'identifier' => $clean],
                'response_payload' => ['metaData' => ['code' => 200, 'message' => 'OK'], 'response' => $data],
                'synced_at' => now(),
            ]);

            return ['ok' => true, 'data' => $data, 'message' => "Peserta BPJS AKTIF (Mock): {$noKartu}"];
        }

        try {
            $ts = (string) time();
            $headers = BpjsCrypto::buildHeaders($config, $ts);
            $response = Http::withHeaders($headers)
                ->timeout((int) config('pcare.timeout', 20))
                ->get($config->baseUrl() . $endpoint);

            $decoded = $this->parseResponse($response->json() ?? [], $config, $ts);
            $data = is_array($decoded['response'] ?? null) ? $decoded['response'] : null;
            $ok = $response->successful() && (int) ($decoded['metaData']['code'] ?? 0) === 200 && $data !== null;

            if ($ok && $patient) {
                $patient->update([
                    'bpjs_number' => $data['noKartu'] ?? $patient->bpjs_number,
                    'bpjs_status' => $data['ketAktif'] ?? (($data['aktif'] ?? false) ? 'AKTIF' : 'NONAKTIF'),
                    'bpjs_provider_code' => $data['kdProviderPst']['kdProvider'] ?? null,
                    'bpjs_provider_name' => $data['kdProviderPst']['nmProvider'] ?? null,
                    'bpjs_checked_at' => now(),
                ]);
            }

            $message = $ok
                ? 'Peserta ditemukan: ' . ($data['nama'] ?? '-') . ' (' . ($data['ketAktif'] ?? 'AKTIF') . ')'
                : ($decoded['metaData']['message'] ?? "Peserta tidak ditemukan (HTTP {$response->status()})");

            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'patient_id' => $patient?->id,
                'action' => 'lookup_peserta',
                'endpoint' => $endpoint,
                'status' => $ok ? 'success' : 'failed',
                'mode' => $config->mode,
                'reference_no' => $data['noKartu'] ?? $clean,
                'http_status' => $response->status(),
                'request_payload' => ['type' => $type, 'identifier' => $clean],
                'response_payload' => $decoded,
                'error_message' => $ok ? null : $message,
                'synced_at' => now(),
            ]);

            return ['ok' => $ok, 'data' => $data, 'message' => $message];
        } catch (Throwable $e) {
            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'patient_id' => $patient?->id,
                'action' => 'lookup_peserta',
                'endpoint' => $endpoint,
                'status' => 'failed',
                'mode' => $config->mode,
                'request_payload' => ['type' => $type, 'identifier' => $clean],
                'error_message' => $e->getMessage(),
                'synced_at' => now(),
            ]);

            return ['ok' => false, 'data' => null, 'message' => $e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, no_urut: ?string, no_kunjungan: ?string, message: string}
     */
    public function syncVisit(Visit $visit, PcareConfig $config): array
    {
        if (! $config->is_enabled) {
            return [
                'ok' => false,
                'no_urut' => $visit->pcare_no_urut,
                'no_kunjungan' => $visit->pcare_no_kunjungan,
                'message' => 'Integrasi BPJS PCare belum diaktifkan untuk klinik ini.',
            ];
        }

        $visit->loadMissing(['patient', 'doctor.user', 'medicalRecord']);
        $patient = $visit->patient;
        $record = $visit->medicalRecord;

        $noKartu = preg_replace('/\D+/', '', (string) $patient?->bpjs_number);
        if (strlen($noKartu) !== 13) {
            if ($config->isMock() && $patient) {
                $noKartu = '000' . str_pad((string) (crc32("mock-noka:{$patient->id}") % 10000000000), 10, '0', STR_PAD_LEFT);
                $patient->update([
                    'bpjs_number' => $noKartu,
                    'bpjs_status' => 'AKTIF',
                    'bpjs_provider_code' => '0114U001',
                    'bpjs_provider_name' => 'KLINIK UTAMA PUSAT (MOCK)',
                    'bpjs_checked_at' => now(),
                ]);
            } else {
                return [
                    'ok' => false,
                    'no_urut' => null,
                    'no_kunjungan' => null,
                    'message' => 'Nomor kartu BPJS pasien (13 digit) belum tersedia.',
                ];
            }
        }

        $noUrut = $visit->pcare_no_urut;
        if (! $noUrut) {
            $pendaftaranPayload = $this->builder->buildPendaftaran($visit, $config, $noKartu);
            $pendRes = $this->sendPost('pendaftaran', '/pendaftaran', $pendaftaranPayload, $config, $visit, $record?->id);
            if (! $pendRes['ok']) {
                return [
                    'ok' => false,
                    'no_urut' => null,
                    'no_kunjungan' => $visit->pcare_no_kunjungan,
                    'message' => 'Gagal bridging pendaftaran PCare: ' . ($pendRes['error'] ?? 'Unknown error'),
                ];
            }
            $noUrut = $pendRes['reference'];
            $visit->update([
                'pcare_no_urut' => $noUrut,
                'pcare_synced_at' => now(),
            ]);
        }

        $noKunjungan = $visit->pcare_no_kunjungan;
        if ($record) {
            $kunjunganPayload = $this->builder->buildKunjungan($visit->fresh(['patient', 'doctor.user', 'medicalRecord']), $record, $config, $noKartu);
            $kunjRes = $this->sendPost('kunjungan', '/kunjungan', $kunjunganPayload, $config, $visit, $record->id);
            if (! $kunjRes['ok']) {
                return [
                    'ok' => false,
                    'no_urut' => $noUrut,
                    'no_kunjungan' => $noKunjungan,
                    'message' => 'Pendaftaran tersimpan (' . $noUrut . '), namun kunjungan gagal: ' . ($kunjRes['error'] ?? 'Unknown error'),
                ];
            }
            $noKunjungan = $kunjRes['reference'];
            $visit->update([
                'pcare_no_kunjungan' => $noKunjungan,
                'pcare_synced_at' => now(),
            ]);
        }

        return [
            'ok' => true,
            'no_urut' => $noUrut,
            'no_kunjungan' => $noKunjungan,
            'message' => $noKunjungan
                ? "Bridging PCare berhasil — No. Urut: {$noUrut}, No. Kunjungan: {$noKunjungan}"
                : "Pendaftaran PCare berhasil — No. Urut: {$noUrut}",
        ];
    }

    /**
     * @return array{ok: bool, reference: ?string, error: ?string}
     */
    private function sendPost(
        string $action,
        string $endpoint,
        array $payload,
        PcareConfig $config,
        Visit $visit,
        ?int $medicalRecordId
    ): array {
        if ($config->isMock()) {
            $reference = $action === 'pendaftaran'
                ? 'A' . str_pad((string) $visit->queue_number, 2, '0', STR_PAD_LEFT)
                : '0114U001' . now()->format('my') . 'P' . str_pad((string) $visit->id, 6, '0', STR_PAD_LEFT);

            $responsePayload = [
                'metaData' => ['code' => 201, 'message' => 'CREATED (Mock)'],
                'response' => [
                    'field' => $action === 'pendaftaran' ? 'noUrut' : 'noKunjungan',
                    'message' => $reference,
                ],
            ];

            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'visit_id' => $visit->id,
                'medical_record_id' => $medicalRecordId,
                'patient_id' => $visit->patient_id,
                'action' => $action,
                'endpoint' => $endpoint,
                'status' => 'success',
                'mode' => 'mock',
                'reference_no' => $reference,
                'http_status' => 201,
                'request_payload' => $payload,
                'response_payload' => $responsePayload,
                'synced_at' => now(),
            ]);

            return ['ok' => true, 'reference' => $reference, 'error' => null];
        }

        try {
            $ts = (string) time();
            $headers = BpjsCrypto::buildHeaders($config, $ts);
            $response = Http::withHeaders($headers)
                ->contentType('text/plain')
                ->timeout((int) config('pcare.timeout', 20))
                ->withBody(json_encode($payload, JSON_UNESCAPED_UNICODE), 'text/plain')
                ->post($config->baseUrl() . $endpoint);

            $decoded = $this->parseResponse($response->json() ?? [], $config, $ts);
            $metaCode = (int) ($decoded['metaData']['code'] ?? $response->status());
            $reference = $decoded['response']['message']
                ?? $decoded['response']['noUrut']
                ?? $decoded['response']['noKunjungan']
                ?? null;

            $ok = $response->successful() && in_array($metaCode, [200, 201], true) && filled($reference);
            $errorMsg = $ok ? null : ($decoded['metaData']['message'] ?? "HTTP {$response->status()}");

            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'visit_id' => $visit->id,
                'medical_record_id' => $medicalRecordId,
                'patient_id' => $visit->patient_id,
                'action' => $action,
                'endpoint' => $endpoint,
                'status' => $ok ? 'success' : 'failed',
                'mode' => $config->mode,
                'reference_no' => is_string($reference) ? $reference : null,
                'http_status' => $response->status(),
                'request_payload' => $payload,
                'response_payload' => $decoded,
                'error_message' => $errorMsg,
                'synced_at' => now(),
            ]);

            return [
                'ok' => $ok,
                'reference' => is_string($reference) ? $reference : null,
                'error' => $errorMsg,
            ];
        } catch (Throwable $e) {
            PcareSyncLog::create([
                'clinic_id' => $config->clinic_id,
                'visit_id' => $visit->id,
                'medical_record_id' => $medicalRecordId,
                'patient_id' => $visit->patient_id,
                'action' => $action,
                'endpoint' => $endpoint,
                'status' => 'failed',
                'mode' => $config->mode,
                'request_payload' => $payload,
                'error_message' => $e->getMessage(),
                'synced_at' => now(),
            ]);

            return ['ok' => false, 'reference' => null, 'error' => $e->getMessage()];
        }
    }

    private function parseResponse(array $json, PcareConfig $config, string $timestamp): array
    {
        if (isset($json['response']) && is_string($json['response']) && $json['response'] !== '') {
            try {
                $json['response'] = BpjsCrypto::decryptResponse(
                    $json['response'],
                    (string) $config->cons_id,
                    (string) $config->secret_key,
                    $timestamp
                );
            } catch (Throwable) {
                // Leave raw string if response wasn't encrypted (e.g. error message)
            }
        }

        return $json;
    }
}
