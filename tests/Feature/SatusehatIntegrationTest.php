<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\SatusehatConfig;
use App\Models\SatusehatSyncLog;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SatusehatIntegrationTest extends TestCase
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
            'nik' => '3271010101850001',
            'specialization' => 'Dokter Umum',
        ]);

        $this->patient = Patient::create([
            'medical_record_number' => 'RM-UMM-0101',
            'name' => 'Siti Rahma',
            'nik' => '3271010101950002',
            'patient_type' => 'umum',
            'gender' => 'P',
            'date_of_birth' => '1995-01-01',
        ]);

        $this->visit = Visit::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status' => 'done',
            'visit_type' => 'regular',
            'chief_complaint' => 'Batuk dan demam',
        ]);

        MedicalRecord::create([
            'visit_id' => $this->visit->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'subjective' => 'Batuk 3 hari',
            'objective' => 'Faring hiperemis',
            'assessment' => 'ISPA',
            'plan' => 'Istirahat & obat',
            'icd10_code' => 'J06.9',
            'icd10_description' => 'ISPA',
            'secondary_diagnoses' => [['code' => 'K29.7', 'description' => 'Gastritis']],
            'icd9_procedures' => [['code' => '89.7', 'description' => 'Pemeriksaan fisik umum', 'notes' => null]],
            'blood_pressure_systolic' => 120,
            'blood_pressure_diastolic' => 80,
            'heart_rate' => 80,
            'respiratory_rate' => 18,
            'temperature' => 37.5,
            'weight' => 60,
            'height' => 165,
            'bmi' => 22.04,
            'oxygen_saturation' => 98,
            'discharge_status' => 'pulang_sehat',
        ]);
    }

    public function test_index_renders_and_does_not_leak_raw_secrets(): void
    {
        SatusehatConfig::create([
            'clinic_id' => $this->clinic->id,
            'is_enabled' => true,
            'mode' => 'staging',
            'organization_id' => '10000001',
            'client_id' => 'secret-client-id',
            'client_secret' => 'super-secret-value',
        ]);

        $rawSecret = DB::table('satusehat_configs')->where('clinic_id', $this->clinic->id)->value('client_secret');
        $this->assertNotSame('super-secret-value', $rawSecret);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/integrations/satusehat')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Integrations/Satusehat')
                ->where('config.has_client_id', true)
                ->where('config.has_client_secret', true)
                ->missing('config.client_secret')
                ->missing('config.client_id')
            );
    }

    public function test_admin_cannot_update_satusehat_config(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->put('/integrations/satusehat/config', [
                'is_enabled' => true,
                'mode' => 'mock',
                'auto_sync_on_rme' => false,
            ])
            ->assertForbidden();
    }

    public function test_mock_mode_test_lookup_and_sync_visit_bundle(): void
    {
        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->put('/integrations/satusehat/config', [
                'is_enabled' => true,
                'mode' => 'mock',
                'organization_id' => 'ORG-MOCK-1',
                'location_id' => 'LOC-MOCK-1',
                'location_name' => 'Poli Umum',
                'auto_sync_on_rme' => false,
            ])
            ->assertRedirect();

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post('/integrations/satusehat/test-connection')
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/satusehat/patients/{$this->patient->id}/lookup-ihs")
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/satusehat/doctors/{$this->doctor->id}/lookup-ihs")
            ->assertSessionHas('success');

        $this->assertNotNull($this->patient->fresh()->ihs_number);
        $this->assertNotNull($this->doctor->fresh()->ihs_number);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/satusehat/visits/{$this->visit->id}/sync")
            ->assertSessionHas('success');

        $this->assertNotNull($this->visit->fresh()->satusehat_encounter_id);
        $this->assertSame(1, SatusehatSyncLog::where('resource_type', 'Encounter')->where('status', 'success')->count());
        $this->assertSame(2, SatusehatSyncLog::where('resource_type', 'Condition')->where('status', 'success')->count());
        $this->assertSame(9, SatusehatSyncLog::where('resource_type', 'Observation')->where('status', 'success')->count());
        $this->assertSame(1, SatusehatSyncLog::where('resource_type', 'Procedure')->where('status', 'success')->count());
    }

    public function test_staging_mode_calls_oauth_and_fhir_endpoints(): void
    {
        Http::fake([
            '*/oauth2/v1/accesstoken*' => Http::response(['access_token' => 'fake-token-123'], 200),
            '*/fhir-r4/v1/Patient*' => Http::response(['entry' => [['resource' => ['id' => 'P1000000001']]]], 200),
            '*/fhir-r4/v1/Practitioner*' => Http::response(['entry' => [['resource' => ['id' => 'N1000000002']]]], 200),
            '*/fhir-r4/v1/Encounter' => Http::response(['id' => 'enc-stg-001'], 201),
            '*/fhir-r4/v1/Condition' => Http::response(['id' => 'cond-stg-001'], 201),
            '*/fhir-r4/v1/Observation' => Http::response(['id' => 'obs-stg-001'], 201),
            '*/fhir-r4/v1/Procedure' => Http::response(['id' => 'proc-stg-001'], 201),
        ]);

        SatusehatConfig::create([
            'clinic_id' => $this->clinic->id,
            'is_enabled' => true,
            'mode' => 'staging',
            'organization_id' => '10000001',
            'location_id' => 'loc-001',
            'location_name' => 'Poli Umum',
            'client_id' => 'cid',
            'client_secret' => 'csec',
        ]);

        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/integrations/satusehat/visits/{$this->visit->id}/sync")
            ->assertSessionHas('success');

        $this->assertSame('enc-stg-001', $this->visit->fresh()->satusehat_encounter_id);
        $this->assertSame('P1000000001', $this->patient->fresh()->ihs_number);
        $this->assertSame('N1000000002', $this->doctor->fresh()->ihs_number);
    }

    public function test_auto_sync_on_rme_save(): void
    {
        SatusehatConfig::create([
            'clinic_id' => $this->clinic->id,
            'is_enabled' => true,
            'mode' => 'mock',
            'organization_id' => 'ORG-AUTO-1',
            'location_id' => 'LOC-AUTO-1',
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
                'subjective' => 'Sakit kepala',
                'objective' => 'Stabil',
                'assessment' => 'Headache',
                'plan' => 'Paracetamol',
                'icd10_code' => 'R51',
                'icd10_description' => 'Headache',
                'blood_pressure_systolic' => 118,
                'blood_pressure_diastolic' => 76,
            ])
            ->assertRedirect(route('visits.index'));

        $this->assertNotNull($newVisit->fresh()->satusehat_encounter_id);
    }
}
