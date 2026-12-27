<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $clinic1 = Clinic::where('email', 'klinik.pusat@example.com')->first() ?? Clinic::find(1);
        $clinic2 = Clinic::where('email', 'klinik.putra@example.com')->first() ?? Clinic::find(2);
        $clinic3 = Clinic::where('email', 'klinik.putri@example.com')->first() ?? Clinic::find(3);

        $password = Hash::make('password');

        $users = [
            // Global access
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@example.com',
                'role' => 'super_admin',
                'clinic_id' => null,
                'phone' => '081100000001',
            ],
            [
                'name' => 'H. Ahmad Fauzan',
                'email' => 'manager@example.com',
                'role' => 'manager',
                'clinic_id' => null,
                'phone' => '081100000002',
            ],

            // Klinik 1: Klinik Utama Pusat
            [
                'name' => 'Admin Klinik Pusat',
                'email' => 'admin.klinik1@example.com',
                'role' => 'admin',
                'clinic_id' => $clinic1?->id,
                'phone' => '081100000101',
            ],
            [
                'name' => 'dr. Budi Santoso',
                'email' => 'dokter.klinik1@example.com',
                'role' => 'doctor',
                'clinic_id' => $clinic1?->id,
                'phone' => '081100000102',
                'doctor' => [
                    'sip_number' => 'SIP-001/DU/2025',
                    'specialization' => 'Dokter Umum',
                    'schedule_days' => 'Senin-Jumat',
                ],
            ],
            [
                'name' => 'dr. Nadia Kusuma',
                'email' => 'dokter2.klinik1@example.com',
                'role' => 'doctor',
                'clinic_id' => $clinic1?->id,
                'phone' => '081100000103',
                'doctor' => [
                    'sip_number' => 'SIP-002/DU/2025',
                    'specialization' => 'Dokter Umum & KIA',
                    'schedule_days' => 'Selasa-Sabtu',
                ],
            ],
            [
                'name' => 'Apt. Siti Rahma, S.Farm',
                'email' => 'apoteker.klinik1@example.com',
                'role' => 'pharmacist',
                'clinic_id' => $clinic1?->id,
                'phone' => '081100000104',
            ],

            // Klinik 2: Klinik Cabang Putra
            [
                'name' => 'Admin Klinik Putra',
                'email' => 'admin.klinik2@example.com',
                'role' => 'admin',
                'clinic_id' => $clinic2?->id,
                'phone' => '081100000201',
            ],
            [
                'name' => 'dr. Hendra Wijaya',
                'email' => 'dokter.klinik2@example.com',
                'role' => 'doctor',
                'clinic_id' => $clinic2?->id,
                'phone' => '081100000202',
                'doctor' => [
                    'sip_number' => 'SIP-003/DU/2025',
                    'specialization' => 'Dokter Umum',
                    'schedule_days' => 'Senin-Sabtu',
                ],
            ],
            [
                'name' => 'Apt. Dimas Pratama, S.Farm',
                'email' => 'apoteker.klinik2@example.com',
                'role' => 'pharmacist',
                'clinic_id' => $clinic2?->id,
                'phone' => '081100000203',
            ],

            // Klinik 3: Klinik Cabang Putri
            [
                'name' => 'Admin Klinik Putri',
                'email' => 'admin.klinik3@example.com',
                'role' => 'admin',
                'clinic_id' => $clinic3?->id,
                'phone' => '081100000301',
            ],
            [
                'name' => 'dr. Aulia Putri',
                'email' => 'dokter.klinik3@example.com',
                'role' => 'doctor',
                'clinic_id' => $clinic3?->id,
                'phone' => '081100000302',
                'doctor' => [
                    'sip_number' => 'SIP-004/DU/2025',
                    'specialization' => 'Dokter Umum',
                    'schedule_days' => 'Senin-Jumat',
                ],
            ],
            [
                'name' => 'Apt. Dewi Lestari, S.Farm',
                'email' => 'apoteker.klinik3@example.com',
                'role' => 'pharmacist',
                'clinic_id' => $clinic3?->id,
                'phone' => '081100000303',
            ],
        ];

        foreach ($users as $data) {
            $doctorProfile = $data['doctor'] ?? null;
            unset($data['doctor']);

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $password,
                    'role' => $data['role'],
                    'clinic_id' => $data['clinic_id'],
                    'phone' => $data['phone'],
                    'is_active' => true,
                ]
            );

            if ($doctorProfile && $user->clinic_id) {
                Doctor::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'clinic_id' => $user->clinic_id,
                        'sip_number' => $doctorProfile['sip_number'],
                        'specialization' => $doctorProfile['specialization'],
                        'schedule_days' => $doctorProfile['schedule_days'],
                    ]
                );
            }
        }
    }
}
