<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ClinicSeeder::class,
            UserSeeder::class,
            MedicineCategorySeeder::class,
            MedicineSeeder::class,
            McuSemesterSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
