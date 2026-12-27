<?php

namespace Database\Seeders;

use App\Models\MedicineCategory;
use Illuminate\Database\Seeder;

class MedicineCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Analgesik (Pereda Nyeri)', 'description' => 'Obat-obatan untuk mengurangi atau menghilangkan rasa sakit'],
            ['name' => 'Antibiotik', 'description' => 'Obat untuk mengatasi infeksi bakteri'],
            ['name' => 'Antipiretik', 'description' => 'Obat penurun demam'],
            ['name' => 'Antialergi', 'description' => 'Obat untuk mengatasi reaksi alergi'],
            ['name' => 'Antasida & Obat Lambung', 'description' => 'Obat untuk gangguan lambung dan asam lambung'],
            ['name' => 'Vitamin & Suplemen', 'description' => 'Vitamin dan suplemen untuk menjaga kesehatan'],
            ['name' => 'Obat Batuk & Flu', 'description' => 'Obat untuk mengatasi batuk dan flu'],
            ['name' => 'Obat Kulit', 'description' => 'Obat-obatan untuk penyakit kulit (salep, krim)'],
            ['name' => 'Obat Mata & Telinga', 'description' => 'Tetes mata, tetes telinga, dan obat terkait'],
            ['name' => 'Obat Diare', 'description' => 'Obat untuk mengatasi diare dan gangguan pencernaan'],
            ['name' => 'Antiseptik & Desinfektan', 'description' => 'Cairan dan bahan antiseptik untuk luka'],
            ['name' => 'Obat Lainnya', 'description' => 'Kategori untuk obat yang tidak termasuk kategori di atas'],
        ];

        foreach ($categories as $category) {
            MedicineCategory::firstOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']]
            );
        }
    }
}
