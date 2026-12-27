<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::create([
            'name' => 'Klinik Utama Pusat',
            'address' => 'Jl. Kesehatan No. 1',
            'phone' => '0274-550101',
            'email' => 'pusat@example.com',
            'is_active' => true,
        ]);

        $doctorUser = User::create([
            'name' => 'dr. Budi Santoso',
            'email' => 'dokter@example.com',
            'password' => Hash::make('password'),
            'role' => 'doctor',
            'clinic_id' => $this->clinic->id,
            'is_active' => true,
        ]);

        $this->doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'clinic_id' => $this->clinic->id,
            'sip_number' => 'SIP-001/DU/2025',
            'specialization' => 'Dokter Umum',
            'schedule_days' => 'Senin-Jumat',
        ]);
    }

    public function test_landing_page_loads_successfully(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Public/Landing')
            ->has('clinics', 1)
            ->has('doctors', 1)
            ->has('queueStats', 1)
        );
    }

    public function test_new_patient_can_register_for_examination(): void
    {
        $today = Carbon::today()->toDateString();

        $response = $this->post('/daftar-periksa', [
            'registration_mode' => 'new',
            'patient_type' => 'santri',
            'name' => 'Zaid Al-Faruq',
            'gender' => 'L',
            'date_of_birth' => '2009-05-12',
            'phone' => '081234567890',
            'nik' => '3271000000009999',
            'school_name' => 'MA Al-Hikmah',
            'class_level' => '11-A',
            'dormitory_room' => 'Asrama Putra A-02',
            'clinic_id' => $this->clinic->id,
            'doctor_id' => $this->doctor->id,
            'visit_date' => $today,
            'visit_type' => 'regular',
            'chief_complaint' => 'Demam dan batuk sejak kemarin',
        ]);

        $response->assertRedirect(route('landing'));
        $response->assertSessionHas('registration_ticket');

        $this->assertDatabaseHas('patients', [
            'name' => 'Zaid Al-Faruq',
            'patient_type' => 'santri',
        ]);
        $this->assertDatabaseHas('patient_santri_details', [
            'school_name' => 'MA Al-Hikmah',
            'class_level' => '11-A',
        ]);
        $this->assertDatabaseHas('visits', [
            'clinic_id' => $this->clinic->id,
            'doctor_id' => $this->doctor->id,
            'status' => 'waiting',
            'queue_number' => 1,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'create',
            'model_type' => 'Visit',
        ]);
    }

    public function test_duplicate_active_queue_on_same_day_is_rejected(): void
    {
        $today = Carbon::today()->toDateString();

        $patient = Patient::create([
            'medical_record_number' => 'RM-TEST-0001',
            'name' => 'Andi Pratama',
            'nik' => '3271000000001111',
            'gender' => 'L',
            'date_of_birth' => '1995-02-10',
            'phone' => '081200001111',
            'patient_type' => 'umum',
        ]);

        Visit::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'visit_date' => $today,
            'queue_number' => 1,
            'status' => 'waiting',
            'visit_type' => 'regular',
            'chief_complaint' => 'Pusing',
        ]);

        $response = $this->post('/daftar-periksa', [
            'registration_mode' => 'existing',
            'patient_id' => $patient->id,
            'identifier' => 'RM-TEST-0001',
            'clinic_id' => $this->clinic->id,
            'visit_date' => $today,
            'visit_type' => 'regular',
            'chief_complaint' => 'Pusing lagi',
        ]);

        $response->assertSessionHasErrors('visit_date');
        $this->assertSame(1, Visit::count());
    }

    public function test_existing_patient_can_lookup_and_register(): void
    {
        $patient = Patient::create([
            'medical_record_number' => 'RM-UMM-7777',
            'name' => 'Siti Aminah',
            'nik' => '3271000000007777',
            'gender' => 'P',
            'date_of_birth' => '1992-07-15',
            'phone' => '081298765432',
            'patient_type' => 'umum',
        ]);

        $lookup = $this->postJson('/cek-pasien', [
            'identifier' => 'rm-umm-7777',
        ]);

        $lookup->assertOk()
            ->assertJson([
                'found' => true,
                'patient' => [
                    'id' => $patient->id,
                    'medical_record_number' => 'RM-UMM-7777',
                    'name' => 'Siti Aminah',
                    'patient_type_label' => 'Umum',
                    'phone_masked' => '0812*****432',
                ],
            ])
            ->assertJsonMissingPath('patient.nik');

        $register = $this->post('/daftar-periksa', [
            'registration_mode' => 'existing',
            'patient_id' => $patient->id,
            'identifier' => 'RM-UMM-7777',
            'clinic_id' => $this->clinic->id,
            'visit_date' => Carbon::today()->toDateString(),
            'visit_type' => 'regular',
            'chief_complaint' => 'Kontrol tekanan darah',
        ]);

        $register->assertRedirect(route('landing'));
        $register->assertSessionHas('registration_ticket');
        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'clinic_id' => $this->clinic->id,
            'queue_number' => 1,
            'status' => 'waiting',
        ]);
    }

    public function test_existing_patient_can_lookup_and_register_using_whatsapp_number(): void
    {
        $patient = Patient::create([
            'medical_record_number' => 'RM-UMM-8888',
            'name' => 'Budi Hartono',
            'nik' => '3271000000008888',
            'gender' => 'L',
            'date_of_birth' => '1990-03-21',
            'phone' => '081298765432',
            'patient_type' => 'umum',
        ]);

        foreach (['0812-9876-5432', '6281298765432', '+62 812 9876 5432'] as $waInput) {
            $lookup = $this->postJson('/cek-pasien', [
                'identifier' => $waInput,
            ]);

            $lookup->assertOk()
                ->assertJson([
                    'found' => true,
                    'multiple' => false,
                    'patient' => [
                        'id' => $patient->id,
                        'medical_record_number' => 'RM-UMM-8888',
                        'name' => 'Budi Hartono',
                        'phone_masked' => '0812*****432',
                    ],
                ])
                ->assertJsonMissingPath('patient.nik');
        }

        $register = $this->post('/daftar-periksa', [
            'registration_mode' => 'existing',
            'patient_id' => $patient->id,
            'identifier' => '+62 812-9876-5432',
            'clinic_id' => $this->clinic->id,
            'visit_date' => Carbon::today()->toDateString(),
            'visit_type' => 'regular',
            'chief_complaint' => 'Batuk ringan sejak pagi',
        ]);

        $register->assertRedirect(route('landing'));
        $register->assertSessionHas('registration_ticket');
        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'clinic_id' => $this->clinic->id,
            'queue_number' => 1,
            'status' => 'waiting',
        ]);
    }

    public function test_lookup_by_shared_whatsapp_number_returns_multiple_candidates(): void
    {
        Patient::create([
            'medical_record_number' => 'RM-FAM-0001',
            'name' => 'Ibu Sari',
            'nik' => '3271000000001201',
            'gender' => 'P',
            'phone' => '081355556666',
            'patient_type' => 'umum',
        ]);

        $child = Patient::create([
            'medical_record_number' => 'RM-FAM-0002',
            'name' => 'Adik Raka',
            'nik' => '3271000000001202',
            'gender' => 'L',
            'phone' => '081355556666',
            'patient_type' => 'santri',
        ]);

        $lookup = $this->postJson('/cek-pasien', [
            'identifier' => '+62 813-5555-6666',
        ]);

        $lookup->assertOk()
            ->assertJson([
                'found' => true,
                'multiple' => true,
                'patient' => null,
            ])
            ->assertJsonCount(2, 'patients')
            ->assertJsonMissingPath('patients.0.nik')
            ->assertJsonMissingPath('patients.1.nik');

        $register = $this->post('/daftar-periksa', [
            'registration_mode' => 'existing',
            'patient_id' => $child->id,
            'identifier' => '+62 813-5555-6666',
            'clinic_id' => $this->clinic->id,
            'visit_date' => Carbon::today()->toDateString(),
            'visit_type' => 'regular',
            'chief_complaint' => 'Demam ringan',
        ]);

        $register->assertRedirect(route('landing'));
        $register->assertSessionHas('registration_ticket');
        $this->assertDatabaseHas('visits', [
            'patient_id' => $child->id,
            'clinic_id' => $this->clinic->id,
            'status' => 'waiting',
        ]);
    }

    public function test_queue_status_endpoint_returns_live_counts_without_pii(): void
    {
        $patient = Patient::create([
            'medical_record_number' => 'RM-PRIV-0001',
            'name' => 'Rahasia Pasien',
            'gender' => 'L',
            'patient_type' => 'umum',
        ]);

        Visit::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'visit_date' => Carbon::today()->toDateString(),
            'queue_number' => 1,
            'status' => 'in_progress',
            'visit_type' => 'regular',
            'chief_complaint' => 'Keluhan pribadi',
        ]);

        $response = $this->getJson('/cek-antrean');

        $response->assertOk()
            ->assertJsonStructure([
                'updated_at',
                'queueStats' => [
                    ['clinic_id', 'clinic_name', 'serving_queue', 'waiting_count', 'in_progress_count', 'done_count', 'total_today', 'next_queue'],
                ],
            ])
            ->assertJsonPath('queueStats.0.serving_queue', 1)
            ->assertJsonPath('queueStats.0.total_today', 1);

        $this->assertStringNotContainsString('Rahasia Pasien', $response->getContent());
        $this->assertStringNotContainsString('Keluhan pribadi', $response->getContent());
    }

    public function test_dashboard_requires_authentication_and_loads_at_dashboard_path(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'clinic_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/dashboard')
            ->assertOk();
    }
}
