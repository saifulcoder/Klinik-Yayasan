<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\EmployeeMcuStatus;
use App\Models\McuSemester;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineStock;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic1;
    private Clinic $clinic2;
    private User $superAdmin;
    private User $manager;
    private User $admin;
    private User $doctorUser;
    private User $pharmacist;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic1 = Clinic::create(['name' => 'Klinik Utama Pusat', 'address' => 'Jl. Pusat', 'is_active' => true]);
        $this->clinic2 = Clinic::create(['name' => 'Klinik Cabang Putra', 'address' => 'Jl. Putra', 'is_active' => true]);

        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'clinic_id' => null]);
        $this->manager = User::factory()->create(['role' => 'manager', 'clinic_id' => null]);
        $this->admin = User::factory()->create(['role' => 'admin', 'clinic_id' => $this->clinic1->id]);
        $this->doctorUser = User::factory()->create(['role' => 'doctor', 'clinic_id' => $this->clinic1->id]);
        $this->pharmacist = User::factory()->create(['role' => 'pharmacist', 'clinic_id' => $this->clinic1->id]);

        $doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'clinic_id' => $this->clinic1->id,
            'specialization' => 'Dokter Umum',
            'is_active' => true,
        ]);

        $pUmum = Patient::create([
            'medical_record_number' => 'RM-UMM-0001',
            'name' => 'Budi Santoso',
            'patient_type' => 'umum',
            'gender' => 'L',
            'date_of_birth' => '1990-01-01',
        ]);
        $pSantri = Patient::create([
            'medical_record_number' => 'RM-SNT-0001',
            'name' => 'Ahmad Zaki',
            'patient_type' => 'santri',
            'gender' => 'L',
            'date_of_birth' => '2010-05-05',
        ]);
        $pKaryawan1 = Patient::create([
            'medical_record_number' => 'RM-KRY-0001',
            'name' => 'Siti Aminah',
            'patient_type' => 'karyawan',
            'gender' => 'P',
            'date_of_birth' => '1988-03-10',
        ]);
        Patient::create([
            'medical_record_number' => 'RM-KRY-0002',
            'name' => 'Rudi Hartono',
            'patient_type' => 'karyawan',
            'gender' => 'L',
            'date_of_birth' => '1985-07-20',
        ]);

        $today = Carbon::today();

        $visit1 = Visit::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $pUmum->id,
            'doctor_id' => $doctor->id,
            'registered_by' => $this->admin->id,
            'visit_date' => $today->toDateString(),
            'queue_number' => 1,
            'visit_type' => 'regular',
            'status' => 'waiting',
            'chief_complaint' => 'Demam',
        ]);

        $visit2 = Visit::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $pSantri->id,
            'doctor_id' => $doctor->id,
            'registered_by' => $this->admin->id,
            'visit_date' => $today->copy()->subDays(2)->toDateString(),
            'queue_number' => 1,
            'visit_type' => 'regular',
            'status' => 'done',
            'chief_complaint' => 'Batuk',
        ]);

        Visit::create([
            'clinic_id' => $this->clinic2->id,
            'patient_id' => $pKaryawan1->id,
            'registered_by' => $this->superAdmin->id,
            'visit_date' => $today->toDateString(),
            'queue_number' => 1,
            'visit_type' => 'regular',
            'status' => 'waiting',
        ]);

        $mr = MedicalRecord::create([
            'visit_id' => $visit2->id,
            'patient_id' => $pSantri->id,
            'doctor_id' => $doctor->id,
            'subjective' => 'Batuk kering',
            'objective' => 'Normal',
            'assessment' => 'ISPA',
            'icd10_code' => 'J06.9',
            'icd10_description' => 'Acute upper respiratory infection, unspecified',
            'plan' => 'Istirahat dan obat',
            'follow_up_date' => $today->toDateString(),
        ]);

        $category = MedicineCategory::create(['name' => 'Analgesik']);
        $medicine = Medicine::create([
            'category_id' => $category->id,
            'name' => 'Paracetamol 500mg',
            'unit' => 'Tablet',
            'is_active' => true,
        ]);

        MedicineStock::create([
            'clinic_id' => $this->clinic1->id,
            'medicine_id' => $medicine->id,
            'batch_number' => 'B-LOW-01',
            'quantity' => 5,
            'minimum_stock_limit' => 15,
            'expiry_date' => $today->copy()->addDays(90)->toDateString(),
        ]);

        $rx = Prescription::create([
            'visit_id' => $visit1->id,
            'medical_record_id' => $mr->id,
            'doctor_id' => $doctor->id,
            'patient_id' => $pUmum->id,
            'clinic_id' => $this->clinic1->id,
            'prescription_number' => 'RX-1-TEST-001',
            'status' => 'draft',
        ]);

        PrescriptionItem::create([
            'prescription_id' => $rx->id,
            'medicine_id' => $medicine->id,
            'quantity' => 10,
            'dosage' => '3x1',
        ]);

        $semester = McuSemester::create([
            'name' => 'Semester 2 - 2026',
            'year' => 2026,
            'semester' => 2,
            'start_date' => $today->copy()->subMonths(3)->toDateString(),
            'end_date' => $today->copy()->addMonths(3)->toDateString(),
            'is_active' => true,
        ]);

        EmployeeMcuStatus::create([
            'patient_id' => $pKaryawan1->id,
            'clinic_id' => $this->clinic1->id,
            'semester_id' => $semester->id,
            'examined_by_user_id' => $this->doctorUser->id,
            'examined_date' => $today->toDateString(),
            'status' => 'fit',
        ]);
    }

    public function test_super_admin_dashboard_returns_full_analytics_package(): void
    {
        $this->actingAs($this->superAdmin)
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('stats.total_visits_today', 1)
                ->where('stats.pending_prescriptions', 1)
                ->has('visit_trend.points', 14)
                ->has('patient_composition.items', 3)
                ->where('mcu_summary.total_employees', 2)
                ->where('mcu_summary.completed_count', 1)
                ->where('mcu_summary.pending_count', 1)
                ->has('top_diagnoses', 1)
                ->where('top_diagnoses.0.code', 'J06.9')
                ->has('clinic_comparison', 2)
                ->has('queue_overview.recent', 1)
                ->has('pending_prescriptions_list', 1)
                ->where('stock_stats.low_stock', 1)
                ->has('critical_stocks', 1)
            );
    }

    public function test_manager_dashboard_returns_comparison_and_analytics(): void
    {
        $this->actingAs($this->manager)
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->has('visit_trend.points', 14)
                ->has('patient_composition.items', 3)
                ->has('mcu_summary')
                ->has('top_diagnoses', 1)
                ->has('clinic_comparison', 2)
                ->has('stock_stats')
                ->has('critical_stocks', 1)
            );
    }

    public function test_admin_dashboard_returns_queue_mcu_and_stock_widgets(): void
    {
        $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('stats.queue_today', 1)
                ->where('stats.pending_prescriptions', 1)
                ->has('visit_trend.points', 14)
                ->has('queue_overview.recent', 1)
                ->has('mcu_summary')
                ->has('top_diagnoses', 1)
                ->has('stock_stats')
            );
    }

    public function test_doctor_dashboard_returns_follow_ups_and_queue(): void
    {
        $this->actingAs($this->doctorUser)
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('stats.waiting_queue', 1)
                ->where('stats.follow_ups_count', 1)
                ->has('follow_ups_today', 1)
                ->has('visit_trend.points', 14)
                ->has('queue_overview.recent', 1)
                ->has('top_diagnoses', 1)
            );
    }

    public function test_pharmacist_dashboard_returns_prescriptions_and_medicine_trends(): void
    {
        $this->actingAs($this->pharmacist)
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('stats.pending_prescriptions', 1)
                ->where('stats.low_stock_count', 1)
                ->where('visit_trend.unit', 'resep')
                ->has('visit_trend.points', 14)
                ->has('top_medicines', 1)
                ->has('pending_prescriptions_list', 1)
                ->has('stock_stats')
                ->has('critical_stocks', 1)
            );
    }

    public function test_dashboard_handles_null_active_clinic_safely(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->where('stats.total_visits_today', 0)
                ->has('visit_trend.points', 14)
                ->where('mcu_summary.total_employees', 0)
                ->has('clinic_comparison', 2)
            );
    }
}
