<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\PcareConfig;
use App\Models\PcareSyncLog;
use App\Models\User;
use App\Models\Visit;
use App\Services\Pcare\BpjsCrypto;
use App\Services\Pcare\LzString;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PcareIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $superAdmin;
    private User $admin;
    private User $doctorUser;
    private Doctor $doctor;
    private Patient $patient;
    private Visit $visit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::create(['name' => 'Klinik Utama Pusat', 'address' => 'Jl. Pusat', 'is_active' => true]);
        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'clinic_id' => null]);
        $this->admin = User::factory()->create(['role' => 'admin', 'clinic_id' => $this->clinic->id]);
        $this->doctorUser = User::factory()->create(['role' => 'doctor', 'clinic_id' => $this->clinic->id]);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'clinic_id' => $this->clinic->id,
            'sip_number' => 'SIP-001',
            'pcare_doctor_code' => 'DR001',
            'specialization' => 'Dokter Umum',
        ]);

        $this->patient = Patient::create([
            'medical_record_number' => 'RM-UMM-0201',
            'name' => 'Dedi Pratama',
            'nik' => '3271010101900005',
            'bpjs_number' => '0001234567890',
            'patient_type' => 'umum',
            'gender' => 'L',
            'date_of_birth' => '1990-01-01',
        ]);

        $this->visit = Visit::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status' => 'done',
            'visit_type' => 'regular',
            'chief_complaint' => 'Batuk pilek',
        ]);

        MedicalRecord::create([
            'visit_id' => $this->visit->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'subjective' => 'Batuk pilek 2 hari',
            'objective' => 'Stabil',
            'assessment' => 'ISPA',
            'plan' => 'Paracetamol 3x500mg',
            'icd10_code' => 'J06.9',
            'icd10_description' => 'ISPA',
            'secondary_diagnoses' => [['code' => 'K29.7', 'description' => 'Gastritis']],
            'blood_pressure_systolic' => 120,
            'blood_pressure_diastolic' => 80,
            'heart_rate' => 78,
            'respiratory_rate' => 18,
            'temperature' => 36.8,
            'weight' => 65,
            'height' => 170,
            'consciousness' => 'compos_mentis',
            'discharge_status' => 'pulang_sehat',
        ]);
    }

    public function test_lzstring_and_bpjs_crypto_round_trip(): void
    {
        $payload = [
            'noKartu' => '0001234567890',
            'nama' => 'BUDI SANTOSO',
            'aktif' => true,
            'kdProviderPst' => ['kdProvider' => '0114U001', 'nmProvider' => 'KLINIK UTAMA'],
        ];

        $raw = json_encode($payload);
        $compressed = LzString::compressToEncodedURIComponent($raw);
        $this->assertSame($raw, LzString::decompressFromEncodedURIComponent($compressed));

        $ts = '1700000000';
        $encrypted = BpjsCrypto::encryptForTest($payload, '12345', 'secret-abc', $ts);
        $decrypted = BpjsCrypto::decryptResponse($encrypted, '12345', 'secret-abc', $ts);

        $this->assertSame($payload, $decrypted);
    }

    public function test_index_hides_encrypted_credentials(): void
    {
        PcareConfig::create([
            'clinic_id' => $this->clinic->id,
            'is_enabled' => true,
            'mode' => 'dev',
            'cons_id' => '12345',
            'secret_key' => 'my-secret-key',
            'username' => 'bpjs-user',
            'password' => 'bpjs-pass',
            'user_key' => 'bpjs-user-key',
        ]);

        $rawSecret = DB::table('pcare_configs')->where('clinic_id', $this->clinic->id)->value('secret_key');
        $this->assertNotSame('my-secret-key', $rawSecret);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/integrations/pcare')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Integrations/Pcare')
                ->where('config.has_cons_id', true)
                ->where('config.has_secret_key', true)
                ->where('config.has_user_key', true)
                ->missing('config.secret_key')
                ->missing('config.password')
                ->missing('config.user_key')
            );
    }

    public function test_admin_cannot_update_pcare_config(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->put('/integrations/pcare/config', [
                'is_enabled' => true,
                'mode' => 'mock',
                'auto_sync_on_rme' => false,
            ])
            ->assertForbidden();
    }

    public function test_mock_mode_lookup_doctor_code_and_visit_bridging(): void
    {
        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->put('/integrations/pcare/config', [
                'is_enabled' => true,
                'mode' => 'mock',
                'app_code' => '095',
                'default_poli_code' => '001',
                'default_poli_name' => 'POLI UMUM',
                'auto_sync_on_rme' => false,
            ])
            ->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post('/integrations/pcare/test-connection')
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/integrations/pcare/peserta/lookup', [
                'type' => 'noka',
                'identifier' => '0001234567890',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.ketAktif', 'AKTIF');

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/pcare/patients/{$this->patient->id}/check-bpjs")
            ->assertSessionHas('success');

        $this->assertSame('AKTIF', $this->patient->fresh()->bpjs_status);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->put("/integrations/pcare/doctors/{$this->doctor->id}/code", ['pcare_doctor_code' => 'DR999'])
            ->assertSessionHas('success');
        $this->assertSame('DR999', $this->doctor->fresh()->pcare_doctor_code);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/pcare/visits/{$this->visit->id}/sync")
            ->assertSessionHas('success');

        $fresh = $this->visit->fresh();
        $this->assertNotNull($fresh->pcare_no_urut);
        $this->assertNotNull($fresh->pcare_no_kunjungan);
        $this->assertSame(1, PcareSyncLog::where('action', 'pendaftaran')->where('status', 'success')->count());
        $this->assertSame(1, PcareSyncLog::where('action', 'kunjungan')->where('status', 'success')->count());
    }

    public function test_dev_mode_handles_encrypted_bpjs_responses(): void
    {
        $consId = '12345';
        $secretKey = 'secret-dev';
        $ts = (string) time();

        $encryptedPeserta = BpjsCrypto::encryptForTest([
            'noKartu' => '0001234567890',
            'nama' => 'DEDI PRATAMA',
            'aktif' => true,
            'ketAktif' => 'AKTIF',
            'kdProviderPst' => ['kdProvider' => '0114U009', 'nmProvider' => 'KLINIK BPJS DEV'],
        ], $consId, $secretKey, $ts);

        $encryptedPend = BpjsCrypto::encryptForTest(['field' => 'noUrut', 'message' => 'A07'], $consId, $secretKey, $ts);
        $encryptedKunj = BpjsCrypto::encryptForTest(['field' => 'noKunjungan', 'message' => '0114U0091226P000001'], $consId, $secretKey, $ts);

        Http::fake([
            '*/peserta/*' => Http::response(['metaData' => ['code' => 200, 'message' => 'OK'], 'response' => $encryptedPeserta], 200),
            '*/pendaftaran' => Http::response(['metaData' => ['code' => 201, 'message' => 'CREATED'], 'response' => $encryptedPend], 201),
            '*/kunjungan' => Http::response(['metaData' => ['code' => 201, 'message' => 'CREATED'], 'response' => $encryptedKunj], 201),
        ]);

        PcareConfig::create([
            'clinic_id' => $this->clinic->id,
            'is_enabled' => true,
            'mode' => 'dev',
            'cons_id' => $consId,
            'secret_key' => $secretKey,
            'username' => 'user',
            'password' => 'pass',
            'user_key' => 'ukey',
        ]);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/pcare/patients/{$this->patient->id}/check-bpjs")
            ->assertSessionHas('success');

        $this->assertSame('0114U009', $this->patient->fresh()->bpjs_provider_code);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/pcare/visits/{$this->visit->id}/sync")
            ->assertSessionHas('success');

        $this->assertSame('A07', $this->visit->fresh()->pcare_no_urut);
        $this->assertSame('0114U0091226P000001', $this->visit->fresh()->pcare_no_kunjungan);
    }

    public function test_auto_sync_on_rme_save(): void
    {
        PcareConfig::create([
            'clinic_id' => $this->clinic->id,
            'is_enabled' => true,
            'mode' => 'mock',
            'auto_sync_on_rme' => true,
        ]);

        $newVisit = Visit::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 2,
            'status' => 'in_progress',
            'visit_type' => 'regular',
        ]);

        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/visits/{$newVisit->id}/medical-records", [
                'subjective' => 'Demam ringan',
                'objective' => 'Stabil',
                'assessment' => 'Fever',
                'plan' => 'Paracetamol',
                'icd10_code' => 'R50.9',
                'icd10_description' => 'Fever',
                'blood_pressure_systolic' => 118,
                'blood_pressure_diastolic' => 76,
            ])
            ->assertRedirect(route('visits.index'));

        $this->assertNotNull($newVisit->fresh()->pcare_no_kunjungan);
    }
}
