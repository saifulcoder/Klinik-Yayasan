<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $clinics = [
            [
                'id' => 1,
                'name' => 'Klinik Utama Pusat',
                'address' => 'Jl. Kesehatan Raya No. 10, Kec. Sukamaju, Kota Mandiri',
                'phone' => '0274-550101',
                'email' => 'klinik.pusat@example.com',
                'is_active' => true,
            ],
            [
                'id' => 2,
                'name' => 'Klinik Cabang Putra',
                'address' => 'Jl. Pendidikan No. 24, Blok Timur, Kota Mandiri',
                'phone' => '0274-550102',
                'email' => 'klinik.putra@example.com',
                'is_active' => true,
            ],
            [
                'id' => 3,
                'name' => 'Klinik Cabang Putri',
                'address' => 'Jl. Cendekia No. 18, Blok Barat, Kota Mandiri',
                'phone' => '0274-550103',
                'email' => 'klinik.putri@example.com',
                'is_active' => true,
            ],
        ];

        foreach ($clinics as $clinic) {
            Clinic::updateOrCreate(
                ['email' => $clinic['email']],
                [
                    'name' => $clinic['name'],
                    'address' => $clinic['address'],
                    'phone' => $clinic['phone'],
                    'is_active' => $clinic['is_active'],
                ]
            );
        }
    }
}
