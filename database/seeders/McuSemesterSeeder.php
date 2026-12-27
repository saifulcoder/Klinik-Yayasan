<?php

namespace Database\Seeders;

use App\Models\McuSemester;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class McuSemesterSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $year = $today->year;
        $isFirstHalf = $today->month <= 6;
        $adminId = User::where('role', 'super_admin')->value('id') ?? 1;

        $semesters = [
            [
                'name' => "Semester 1 - {$year}",
                'start_date' => "{$year}-01-01",
                'end_date' => "{$year}-06-30",
                'is_active' => $isFirstHalf,
                'created_by' => $adminId,
            ],
            [
                'name' => "Semester 2 - {$year}",
                'start_date' => "{$year}-07-01",
                'end_date' => "{$year}-12-31",
                'is_active' => ! $isFirstHalf,
                'created_by' => $adminId,
            ],
        ];

        foreach ($semesters as $semester) {
            McuSemester::updateOrCreate(
                ['name' => $semester['name']],
                $semester
            );
        }
    }
}
