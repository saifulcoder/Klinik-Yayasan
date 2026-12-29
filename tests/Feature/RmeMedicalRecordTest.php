<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\Icd10Seeder;
use Database\Seeders\Icd9Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RmeMedicalRecordTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $doctorUser;
    private User $admin;
    private Doctor $doctor;
    private Patient $patient;
    private Visit $visit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(Icd10Seeder::class);
        $this->seed(Icd9Seeder::class);

        $this->clinic = Clinic::create(['name' => 'Klinik Utama Pusat', 'address' => 'Jl. Pusat', 'is_active' => true]);
        $this->doctorUser = User::factory()->create(['role' => 'doctor', 'clinic_id' => $this->clinic->id]);
        $this->admin = User::factory()->create(['role' => 'admin', 'clinic_id' => $this->clinic->id]);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'clinic_id' => $this->clinic->id,
            'specialization' => 'Dokter Umum',
            'sip_number' => 'SIP-001',
        ]);

        $this->patient = Patient::create([
            'medical_record_number' => 'RM-UMM-0099',
            'name' => 'Ahmad Fauzi',
            'patient_type' => 'umum',
            'gender' => 'L',
            'date_of_birth' => '1992-05-10',
        ]);

        $this->visit = Visit::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'visit_date' => now()->toDateString(),
            'queue_number' => 1,
            'status' => 'in_progress',
            'visit_type' => 'regular',
            'chief_complaint' => 'Batuk dan demam 3 hari',
        ]);
    }

    public function test_icd10_autocomplete_returns_common_and_search_results(): void
    {
        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/api/rme/icd10')
            ->assertOk()
            ->assertJsonCount(15);

        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/api/rme/icd10?q=ISPA')
            ->assertOk()
            ->assertJsonFragment(['code' => 'J06.9']);

        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/api/rme/icd10?q=I10')
            ->assertOk()
            ->assertJsonFragment(['code' => 'I10']);
    }

    public function test_icd9_autocomplete_returns_common_and_search_results(): void
    {
        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/api/rme/icd9')
            ->assertOk()
            ->assertJsonCount(15);

        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/api/rme/icd9?q=nebulisasi')
            ->assertOk()
            ->assertJsonFragment(['code' => '93.94']);
    }

    public function test_edit_page_provides_rme_options_and_common_codes(): void
    {
        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get("/visits/{$this->visit->id}/medical-records")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('MedicalRecords/Edit')
                ->has('consciousnessOptions', 5)
                ->has('dischargeStatusOptions', 4)
                ->has('commonIcd10', 12)
                ->has('commonIcd9', 12)
            );
    }

    public function test_doctor_can_save_complete_rme_with_auto_bmi_gcs_and_icd_codes(): void
    {
        $payload = [
            'subjective' => 'Batuk berdahak 3 hari, demam ringan.',
            'objective' => 'Keadaan umum sedang, faring hiperemis (+).',
            'assessment' => 'ISPA akut dengan gastritis ringan.',
            'plan' => 'Terapi simptomatis, edukasi istirahat & minum hangat.',
            'icd10_code' => 'j06.9',
            'icd10_description' => 'ISPA (Infeksi saluran pernapasan atas akut)',
            'secondary_diagnoses' => [
                ['code' => 'k29.7', 'description' => 'Gastritis (Maag)'],
            ],
            'icd9_procedures' => [
                ['code' => '89.7', 'description' => 'Pemeriksaan fisik umum', 'notes' => 'Lengkap'],
                ['code' => '93.94', 'description' => 'Terapi nebulisasi (Uap pernapasan)', 'notes' => '1x15 mnt'],
            ],
            'blood_pressure_systolic' => 120,
            'blood_pressure_diastolic' => 80,
            'heart_rate' => 82,
            'respiratory_rate' => 20,
            'temperature' => 37.8,
            'weight' => 70,
            'height' => 170,
            'oxygen_saturation' => 98,
            'consciousness' => 'compos_mentis',
            'gcs_eye' => 4,
            'gcs_verbal' => 5,
            'gcs_motor' => 6,
            'allergy_notes' => 'Tidak ada alergi obat',
            'physical_exam_notes' => 'Ronkhi (-/-), wheezing (-/-)',
            'discharge_status' => 'rawat_jalan',
            'follow_up_date' => now()->addDays(3)->toDateString(),
            'follow_up_notes' => 'Kontrol bila demam menetap',
        ];

        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/visits/{$this->visit->id}/medical-records", $payload)
            ->assertRedirect(route('visits.index'));

        $record = MedicalRecord::where('visit_id', $this->visit->id)->firstOrFail();

        $this->assertSame('J06.9', $record->icd10_code);
        $this->assertSame(20, $record->respiratory_rate);
        $this->assertSame('compos_mentis', $record->consciousness);
        $this->assertSame(15, $record->gcs_total);
        $this->assertEquals(24.22, (float) $record->bmi);
        $this->assertSame('Berat Badan Berlebih', $record->bmi_category);
        $this->assertSame('K29.7', $record->secondary_diagnoses[0]['code']);
        $this->assertCount(2, $record->icd9_procedures);
        $this->assertSame('rawat_jalan', $record->discharge_status);
        $this->assertSame('done', $this->visit->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['model_type' => 'MedicalRecord', 'model_id' => $record->id]);
    }

    public function test_validation_rejects_invalid_rme_ranges(): void
    {
        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/visits/{$this->visit->id}/medical-records", [
                'respiratory_rate' => 150,
                'gcs_eye' => 7,
                'consciousness' => 'unknown_state',
                'discharge_status' => 'invalid_status',
            ])
            ->assertSessionHasErrors(['respiratory_rate', 'gcs_eye', 'consciousness', 'discharge_status']);
    }

    public function test_admin_cannot_store_medical_record(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post("/visits/{$this->visit->id}/medical-records", [
                'subjective' => 'Test',
            ])
            ->assertRedirect(route('visits.index'));

        $this->assertDatabaseMissing('medical_records', ['visit_id' => $this->visit->id]);
    }
}
