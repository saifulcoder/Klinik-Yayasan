<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\EmployeeMcuStatus;
use App\Models\McuSemester;
use App\Models\Patient;
use App\Models\PatientEmployeeDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class McuIndexTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private User $admin;
    private McuSemester $semester;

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

        $this->admin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'clinic_id' => null,
            'is_active' => true,
        ]);

        $year = Carbon::today()->year;
        $this->semester = McuSemester::create([
            'name' => "Semester 1 - {$year}",
            'start_date' => "{$year}-01-01",
            'end_date' => "{$year}-12-31",
            'is_active' => true,
            'created_by' => $this->admin->id,
        ]);

        $employees = [
            ['mrn' => 'RM-KRY-001', 'name' => 'Agus', 'dept' => 'Akademik', 'status' => 'fit'],
            ['mrn' => 'RM-KRY-002', 'name' => 'Budi', 'dept' => 'Akademik', 'status' => 'fit_with_note'],
            ['mrn' => 'RM-KRY-003', 'name' => 'Citra', 'dept' => 'Keuangan', 'status' => 'unfit'],
            ['mrn' => 'RM-KRY-004', 'name' => 'Dina', 'dept' => 'Keuangan', 'status' => null],
        ];

        foreach ($employees as $idx => $emp) {
            $patient = Patient::create([
                'medical_record_number' => $emp['mrn'],
                'name' => $emp['name'],
                'gender' => $idx % 2 === 0 ? 'L' : 'P',
                'patient_type' => 'karyawan',
            ]);

            PatientEmployeeDetail::create([
                'patient_id' => $patient->id,
                'employee_id' => 'EMP-' . ($idx + 1),
                'position' => 'Staff',
                'department' => $emp['dept'],
            ]);

            if ($emp['status']) {
                EmployeeMcuStatus::create([
                    'clinic_id' => $this->clinic->id,
                    'examined_by_user_id' => $this->admin->id,
                    'patient_id' => $patient->id,
                    'semester_id' => $this->semester->id,
                    'height' => 170,
                    'weight' => 65,
                    'blood_pressure' => '120/80',
                    'status' => $emp['status'],
                    'completed_date' => Carbon::today()->toDateString(),
                ]);
            }
        }
    }

    public function test_mcu_index_returns_full_employee_recap_and_pending_list(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mcu');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Mcu/Index')
            ->where('summary.total_employees', 4)
            ->where('summary.completed_count', 3)
            ->where('summary.pending_count', 1)
            ->where('summary.completion_rate', 75)
            ->where('summary.follow_up_count', 2)
            ->where('summary.status_breakdown.fit', 1)
            ->where('summary.status_breakdown.fit_with_note', 1)
            ->where('summary.status_breakdown.temporary_unfit', 0)
            ->where('summary.status_breakdown.unfit', 1)
            ->has('pendingEmployees', 1)
            ->where('pendingEmployees.0.patient_name', 'Dina')
            ->has('mcuRecords.data', 4)
            ->has('departments', 2)
        );
    }

    public function test_mcu_index_filters_by_status_and_department_while_keeping_full_recap(): void
    {
        $pending = $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mcu?status=pending');

        $pending->assertOk()->assertInertia(fn ($page) => $page
            ->where('summary.total_employees', 4)
            ->has('mcuRecords.data', 1)
            ->where('mcuRecords.data.0.patient_name', 'Dina')
        );

        $unfit = $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mcu?status=unfit');

        $unfit->assertOk()->assertInertia(fn ($page) => $page
            ->where('summary.total_employees', 4)
            ->has('mcuRecords.data', 1)
            ->where('mcuRecords.data.0.patient_name', 'Citra')
        );

        $dept = $this->actingAs($this->admin)
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mcu?department=Akademik');

        $dept->assertOk()->assertInertia(fn ($page) => $page
            ->where('summary.total_employees', 4)
            ->has('mcuRecords.data', 2)
        );
    }
}
