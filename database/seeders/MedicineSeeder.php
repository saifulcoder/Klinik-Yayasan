<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\MedicineStock;
use App\Models\StockMutation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $categories = MedicineCategory::pluck('id', 'name');

        $medicinesData = [
            [
                'name' => 'Paracetamol 500mg',
                'generic_name' => 'Paracetamol',
                'category' => 'Antipiretik',
                'form' => 'tablet',
                'strength' => '500mg',
                'unit' => 'Tablet',
                'description' => 'Penurun demam dan pereda nyeri ringan hingga sedang',
            ],
            [
                'name' => 'Ibuprofen 400mg',
                'generic_name' => 'Ibuprofen',
                'category' => 'Analgesik (Pereda Nyeri)',
                'form' => 'tablet',
                'strength' => '400mg',
                'unit' => 'Tablet',
                'description' => 'Pereda nyeri, radang, dan sakit kepala',
            ],
            [
                'name' => 'Asam Mefenamat 500mg',
                'generic_name' => 'Mefenamic Acid',
                'category' => 'Analgesik (Pereda Nyeri)',
                'form' => 'kapsul',
                'strength' => '500mg',
                'unit' => 'Kapsul',
                'description' => 'Pereda nyeri otot, sakit gigi, dan nyeri haid',
            ],
            [
                'name' => 'Amoxicillin 500mg',
                'generic_name' => 'Amoxicillin Trihydrate',
                'category' => 'Antibiotik',
                'form' => 'kapsul',
                'strength' => '500mg',
                'unit' => 'Kapsul',
                'description' => 'Antibiotik spektrum luas untuk infeksi bakteri',
            ],
            [
                'name' => 'Cefadroxil 500mg',
                'generic_name' => 'Cefadroxil',
                'category' => 'Antibiotik',
                'form' => 'kapsul',
                'strength' => '500mg',
                'unit' => 'Kapsul',
                'description' => 'Antibiotik golongan sefalosporin generasi pertama',
            ],
            [
                'name' => 'Cetirizine 10mg',
                'generic_name' => 'Cetirizine HCl',
                'category' => 'Antialergi',
                'form' => 'tablet',
                'strength' => '10mg',
                'unit' => 'Tablet',
                'description' => 'Antihistamin untuk rinitis alergi dan urtikaria',
            ],
            [
                'name' => 'CTM 4mg',
                'generic_name' => 'Chlorpheniramine Maleate',
                'category' => 'Antialergi',
                'form' => 'tablet',
                'strength' => '4mg',
                'unit' => 'Tablet',
                'description' => 'Meredakan gejala alergi dan gatal-gatal',
            ],
            [
                'name' => 'Antasida Doen',
                'generic_name' => 'Aluminium Hydroxide + Magnesium Hydroxide',
                'category' => 'Antasida & Obat Lambung',
                'form' => 'tablet',
                'strength' => '200mg/200mg',
                'unit' => 'Tablet',
                'description' => 'Menetralkan asam lambung dan meredakan maag',
            ],
            [
                'name' => 'Omeprazole 20mg',
                'generic_name' => 'Omeprazole',
                'category' => 'Antasida & Obat Lambung',
                'form' => 'kapsul',
                'strength' => '20mg',
                'unit' => 'Kapsul',
                'description' => 'Penghambat pompa proton untuk gastritis dan GERD',
            ],
            [
                'name' => 'Vitamin C 500mg',
                'generic_name' => 'Ascorbic Acid',
                'category' => 'Vitamin & Suplemen',
                'form' => 'tablet',
                'strength' => '500mg',
                'unit' => 'Tablet',
                'description' => 'Suplemen daya tahan tubuh harian',
            ],
            [
                'name' => 'Vitamin B Complex',
                'generic_name' => 'Vitamin B1, B6, B12',
                'category' => 'Vitamin & Suplemen',
                'form' => 'tablet',
                'strength' => 'Kombinasi',
                'unit' => 'Tablet',
                'description' => 'Membantu menjaga kesehatan saraf dan metabolisme',
            ],
            [
                'name' => 'OBH Sirup 100ml',
                'generic_name' => 'Obat Batuk Hitam',
                'category' => 'Obat Batuk & Flu',
                'form' => 'sirup',
                'strength' => '100ml',
                'unit' => 'Botol',
                'description' => 'Meredakan batuk berdahak dan gejala flu',
            ],
            [
                'name' => 'Paracetamol Sirup 60ml',
                'generic_name' => 'Paracetamol',
                'category' => 'Antipiretik',
                'form' => 'sirup',
                'strength' => '120mg/5ml',
                'unit' => 'Botol',
                'description' => 'Sirup penurun panas dan nyeri untuk anak/remaja',
            ],
            [
                'name' => 'Hidrokortison Salep 2.5%',
                'generic_name' => 'Hydrocortisone Acetate',
                'category' => 'Obat Kulit',
                'form' => 'salep',
                'strength' => '2.5%',
                'unit' => 'Tube',
                'description' => 'Kortikosteroid topikal untuk radang dan gatal kulit',
            ],
            [
                'name' => 'Miconazole Krim 2%',
                'generic_name' => 'Miconazole Nitrate',
                'category' => 'Obat Kulit',
                'form' => 'salep',
                'strength' => '2%',
                'unit' => 'Tube',
                'description' => 'Antijamur topikal untuk panu, kurap, dan kutu air',
            ],
            [
                'name' => 'Tetes Mata Steril 15ml',
                'generic_name' => 'Tetrahydrozoline HCl',
                'category' => 'Obat Mata & Telinga',
                'form' => 'tetes',
                'strength' => '0.05%',
                'unit' => 'Botol',
                'description' => 'Meredakan iritasi dan mata merah ringan',
            ],
            [
                'name' => 'Loperamide 2mg',
                'generic_name' => 'Loperamide HCl',
                'category' => 'Obat Diare',
                'form' => 'tablet',
                'strength' => '2mg',
                'unit' => 'Tablet',
                'description' => 'Mengurangi frekuensi diare akut non-spesifik',
            ],
            [
                'name' => 'Povidone Iodine 30ml',
                'generic_name' => 'Povidone Iodine',
                'category' => 'Antiseptik & Desinfektan',
                'form' => 'lainnya',
                'strength' => '10%',
                'unit' => 'Botol',
                'description' => 'Cairan antiseptik untuk membersihkan dan merawat luka',
            ],
        ];

        $medicines = [];
        foreach ($medicinesData as $item) {
            $categoryId = $categories[$item['category']] ?? null;

            $medicines[] = Medicine::updateOrCreate(
                ['name' => $item['name']],
                [
                    'generic_name' => $item['generic_name'],
                    'category_id' => $categoryId,
                    'form' => $item['form'],
                    'strength' => $item['strength'],
                    'unit' => $item['unit'],
                    'description' => $item['description'],
                    'is_active' => true,
                ]
            );
        }

        $clinics = Clinic::orderBy('id')->get();
        $today = Carbon::today();

        $stockProfiles = [
            // index => [qty, min_limit, expiry_offset_days, note]
            0 => [260, 30, 360, 'Stok penerimaan awal PBF'],
            1 => [140, 25, 290, 'Stok penerimaan awal PBF'],
            2 => [120, 20, 240, 'Stok penerimaan awal PBF'],
            3 => [150, 25, 210, 'Stok penerimaan awal PBF'],
            4 => [80, 15, 270, 'Stok penerimaan awal PBF'],
            5 => [130, 20, 310, 'Stok penerimaan awal PBF'],
            6 => [180, 25, 200, 'Stok penerimaan awal PBF'],
            7 => [160, 25, 330, 'Stok penerimaan awal PBF'],
            8 => [95, 20, 260, 'Stok penerimaan awal PBF'],
            9 => [280, 30, 420, 'Stok penerimaan awal PBF'],
            10 => [200, 25, 390, 'Stok penerimaan awal PBF'],
            11 => [6, 15, 180, 'Stok menipis perlu restock'],         // low stock
            12 => [24, 10, 14, 'Batch mendekati kadaluarsa'],        // expiring soon
            13 => [18, 10, 20, 'Batch mendekati kadaluarsa'],        // expiring soon
            14 => [5, 15, 195, 'Stok menipis perlu restock'],         // low stock
            15 => [35, 10, -12, 'Batch melewati tanggal kadaluarsa'], // expired
            16 => [70, 15, 250, 'Stok penerimaan awal PBF'],
            17 => [40, 10, 300, 'Stok penerimaan awal PBF'],
        ];

        foreach ($clinics as $clinicIndex => $clinic) {
            $pharmacist = User::where('clinic_id', $clinic->id)
                ->where('role', 'pharmacist')
                ->first() ?? User::first();

            $clinicCode = 'K' . $clinic->id;

            foreach ($medicines as $medIndex => $medicine) {
                $profile = $stockProfiles[$medIndex] ?? [80, 15, 240, 'Stok awal'];
                // Slight variation per clinic so "Stok Klinik Lain" looks realistic
                $baseQty = $profile[0];
                $qty = $baseQty <= 10
                    ? max(3, $baseQty - $clinicIndex)
                    : $baseQty + (($clinicIndex * 17 + $medIndex * 3) % 45);
                $minLimit = $profile[1];
                $expiryDate = $today->copy()->addDays($profile[2] + ($profile[2] > 30 ? $clinicIndex * 20 : 0));

                $batchCode = sprintf('B%s-%02d-%s', $clinicCode, $medIndex + 1, $today->format('ym'));

                $stock = MedicineStock::updateOrCreate(
                    [
                        'clinic_id' => $clinic->id,
                        'medicine_id' => $medicine->id,
                        'batch_number' => $batchCode,
                    ],
                    [
                        'expiry_date' => $expiryDate->toDateString(),
                        'quantity' => $qty,
                        'minimum_stock_limit' => $minLimit,
                    ]
                );

                // Inbound mutation (Penerimaan Obat)
                $existingIn = StockMutation::where('medicine_stock_id', $stock->id)
                    ->where('reference_type', 'initial_seed')
                    ->exists();

                if (! $existingIn) {
                    $inMutation = new StockMutation([
                        'medicine_stock_id' => $stock->id,
                        'clinic_id' => $clinic->id,
                        'user_id' => $pharmacist?->id,
                        'type' => 'in',
                        'quantity_change' => $qty + 15,
                        'quantity_before' => 0,
                        'quantity_after' => $qty + 15,
                        'reference_type' => 'initial_seed',
                        'notes' => 'Penerimaan dari Distributor Medika Nusantara (' . $batchCode . ')',
                    ]);
                    $inMutation->created_at = $today->copy()->subDays(28 - ($medIndex % 15))->setTime(9, 15 + ($medIndex % 35));
                    $inMutation->save();
                }

                // Sample adjustment mutation
                if ($medIndex === 2) {
                    $existsAdj = StockMutation::where('medicine_stock_id', $stock->id)
                        ->where('reference_type', 'opname_seed')
                        ->exists();

                    if (! $existsAdj) {
                        $adjMutation = new StockMutation([
                            'medicine_stock_id' => $stock->id,
                            'clinic_id' => $clinic->id,
                            'user_id' => $pharmacist?->id,
                            'type' => 'adjustment',
                            'quantity_change' => -2,
                            'quantity_before' => $qty + 2,
                            'quantity_after' => $qty,
                            'reference_type' => 'opname_seed',
                            'notes' => 'Penyesuaian hasil stock opname bulanan',
                        ]);
                        $adjMutation->created_at = $today->copy()->subDays(6)->setTime(14, 20);
                        $adjMutation->save();
                    }
                }

                // Sample expired disposal mutation
                if ($medIndex === 15) {
                    $existsDisp = StockMutation::where('medicine_stock_id', $stock->id)
                        ->where('reference_type', 'disposal_seed')
                        ->exists();

                    if (! $existsDisp) {
                        $dispMutation = new StockMutation([
                            'medicine_stock_id' => $stock->id,
                            'clinic_id' => $clinic->id,
                            'user_id' => $pharmacist?->id,
                            'type' => 'expired_disposal',
                            'quantity_change' => -5,
                            'quantity_before' => $qty + 5,
                            'quantity_after' => $qty,
                            'reference_type' => 'disposal_seed',
                            'notes' => 'Pemusnahan batch mendekati/lewat masa simpan',
                        ]);
                        $dispMutation->created_at = $today->copy()->subDays(3)->setTime(16, 0);
                        $dispMutation->save();
                    }
                }
            }

            // Add an extra second expired batch for clinics 1 & 2 so expired alerts look realistic
            if ($clinicIndex < 2) {
                $secondMed = $medicines[11]; // OBH Sirup 100ml
                $expBatch = sprintf('B%s-EXP-01', $clinicCode);
                $expStock = MedicineStock::updateOrCreate(
                    [
                        'clinic_id' => $clinic->id,
                        'medicine_id' => $secondMed->id,
                        'batch_number' => $expBatch,
                    ],
                    [
                        'expiry_date' => $today->copy()->subDays(18 + $clinicIndex * 5)->toDateString(),
                        'quantity' => 4,
                        'minimum_stock_limit' => 10,
                    ]
                );

                $existsInExp = StockMutation::where('medicine_stock_id', $expStock->id)
                    ->where('reference_type', 'initial_seed')
                    ->exists();

                if (! $existsInExp) {
                    $expIn = new StockMutation([
                        'medicine_stock_id' => $expStock->id,
                        'clinic_id' => $clinic->id,
                        'user_id' => $pharmacist?->id,
                        'type' => 'in',
                        'quantity_change' => 20,
                        'quantity_before' => 0,
                        'quantity_after' => 20,
                        'reference_type' => 'initial_seed',
                        'notes' => 'Penerimaan batch lama ' . $expBatch,
                    ]);
                    $expIn->created_at = $today->copy()->subDays(45)->setTime(10, 0);
                    $expIn->save();
                }
            }
        }
    }
}
