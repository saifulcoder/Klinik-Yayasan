<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\EmployeeMcuStatus;
use App\Models\McuRecord;
use App\Models\McuSemester;
use App\Models\MedicalRecord;
use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\Patient;
use App\Models\PatientEmployeeDetail;
use App\Models\PatientSantriDetail;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\StockMutation;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinics = Clinic::orderBy('id')->get();
        if ($clinics->isEmpty()) {
            return;
        }

        $today = Carbon::today();
        $patientsByType = $this->seedPatients();
        $allPatients = collect($patientsByType)->flatten(1)->values();

        $clinicalCases = [
            [
                'complaint' => 'Demam sejak 2 hari disertai pusing dan pegal badan',
                'subjective' => 'Pasien mengeluhkan demam naik turun sejak 2 hari lalu, disertai sakit kepala ringan dan badan terasa lemas.',
                'objective' => 'Kesadaran compos mentis, faring tampak sedikit hiperemis, tidak ada pembesaran tonsil.',
                'assessment' => 'Observasi febris suspek infeksi virus',
                'plan' => 'Istirahat cukup, kompres hangat, perbanyak cairan, terapi antipiretik.',
                'icd10_code' => 'R50.9',
                'icd10_description' => 'Fever, unspecified',
                'medicines' => ['Paracetamol 500mg', 'Vitamin C 500mg'],
            ],
            [
                'complaint' => 'Batuk berdahak dan pilek sejak 4 hari',
                'subjective' => 'Batuk berdahak warna bening, hidung tersumbat terutama malam hari, tanpa sesak napas.',
                'objective' => 'Tenggorokan hiperemis ringan, suara napas vesikuler kanan-kiri, ronki (-).',
                'assessment' => 'Infeksi Saluran Pernapasan Akut (ISPA)',
                'plan' => 'Hindari minuman dingin, terapi mukolitik/ekspektoran dan antipiretik bila perlu.',
                'icd10_code' => 'J06.9',
                'icd10_description' => 'Acute upper respiratory infection, unspecified',
                'medicines' => ['OBH Sirup 100ml', 'CTM 4mg', 'Paracetamol 500mg'],
            ],
            [
                'complaint' => 'Nyeri ulu hati dan mual setelah makan',
                'subjective' => 'Perih pada ulu hati sejak kemarin, disertai mual ringan dan sering terlambat makan.',
                'objective' => 'Abdomen supel, nyeri tekan epigastrium (+), bising usus normal.',
                'assessment' => 'Gastritis akut',
                'plan' => 'Makan teratur porsi kecil, hindari pedas/asam/kopi, terapi antasida & PPI.',
                'icd10_code' => 'K29.7',
                'icd10_description' => 'Gastritis, unspecified',
                'medicines' => ['Antasida Doen', 'Omeprazole 20mg'],
            ],
            [
                'complaint' => 'Sakit kepala berdenyut sejak pagi',
                'subjective' => 'Nyeri kepala terasa tegang di bagian pelipis dan leher belakang, tidak ada muntah proyektil.',
                'objective' => 'Kesadaran compos mentis, status neurologis dalam batas normal.',
                'assessment' => 'Cephalgia / Tension-type headache',
                'plan' => 'Istirahat di ruang tenang, kurangi paparan layar, analgesik bila nyeri.',
                'icd10_code' => 'R51',
                'icd10_description' => 'Headache',
                'medicines' => ['Ibuprofen 400mg', 'Vitamin B Complex'],
            ],
            [
                'complaint' => 'BAB cair lebih dari 4 kali sejak semalam',
                'subjective' => 'Pasien mengeluh diare cair tanpa darah, disertai mulas ringan.',
                'objective' => 'Turgor kulit cukup, membran mukosa agak kering, bising usus meningkat.',
                'assessment' => 'Gastroenteritis akut tanpa dehidrasi berat',
                'plan' => 'Rehidrasi oral intensif, diet lunak, obat antidiare sesuai indikasi.',
                'icd10_code' => 'A09',
                'icd10_description' => 'Infectious gastroenteritis and colitis, unspecified',
                'medicines' => ['Loperamide 2mg', 'Vitamin B Complex'],
            ],
            [
                'complaint' => 'Gatal-gatal dan ruam merah di lengan',
                'subjective' => 'Muncul bentol kemerahan dan gatal sejak 2 hari setelah kontak debu/makanan.',
                'objective' => 'Eritema lokal pada antebrachii bilateral, tidak ada tanda infeksi sekunder.',
                'assessment' => 'Dermatitis kontak alergi',
                'plan' => 'Hindari faktor pencetus alergi, jaga kebersihan kulit, antihistamin dan salep topikal.',
                'icd10_code' => 'L23.9',
                'icd10_description' => 'Allergic contact dermatitis, unspecified cause',
                'medicines' => ['Cetirizine 10mg', 'Hidrokortison Salep 2.5%'],
            ],
            [
                'complaint' => 'Kontrol tekanan darah rutin',
                'subjective' => 'Pasien datang untuk pemeriksaan tekanan darah rutin, tidak ada keluhan nyeri dada.',
                'objective' => 'Tampak sehat, bunyi jantung S1/S2 reguler, tidak ada edema tungkai.',
                'assessment' => 'Hipertensi esensial terkontrol',
                'plan' => 'Lanjutkan pola makan rendah garam, olahraga ringan rutin, kontrol 1 bulan lagi.',
                'icd10_code' => 'I10',
                'icd10_description' => 'Essential (primary) hypertension',
                'medicines' => ['Vitamin B Complex', 'Vitamin C 500mg'],
            ],
            [
                'complaint' => 'Pegal dan nyeri otot punggung bawah',
                'subjective' => 'Nyeri tumpul di punggung bawah setelah mengangkat beban berat kemarin sore.',
                'objective' => 'Spasme ringan otot paravertebral lumbal, defisit neurologis (-).',
                'assessment' => 'Myalgia / nyeri otot akut',
                'plan' => 'Kompres hangat, hindari angkat beban sementara, terapi analgesik.',
                'icd10_code' => 'M79.1',
                'icd10_description' => 'Myalgia',
                'medicines' => ['Asam Mefenamat 500mg', 'Vitamin B Complex'],
            ],
            [
                'complaint' => 'Luka lecet di lutut kanan akibat terjatuh',
                'subjective' => 'Lutut kanan tergores saat olahraga, terasa perih ringan.',
                'objective' => 'Vulnus excoriatum ukuran 3x2 cm pada genu dextra, perdarahan aktif (-).',
                'assessment' => 'Luka lecet superfisial',
                'plan' => 'Pembersihan luka dengan antiseptik, rawat luka bersih, antibiotik profilaksis bila perlu.',
                'icd10_code' => 'T14.0',
                'icd10_description' => 'Superficial injury of unspecified body region',
                'medicines' => ['Povidone Iodine 30ml', 'Paracetamol 500mg'],
            ],
            [
                'complaint' => 'Radang tenggorokan dan nyeri menelan',
                'subjective' => 'Sakit saat menelan sejak 3 hari, suara agak serak dan demam ringan.',
                'objective' => 'Tonsil T2-T2 hiperemis, eksudat minimal, pembesaran KGB servikal ringan.',
                'assessment' => 'Faringitis/tonsilitis akut bakterial',
                'plan' => 'Antibiotik dihabiskan 5 hari, kumur air garam hangat, istirahat cukup.',
                'icd10_code' => 'J00',
                'icd10_description' => 'Acute nasopharyngitis (common cold)',
                'medicines' => ['Amoxicillin 500mg', 'Paracetamol 500mg', 'Vitamin C 500mg'],
            ],
        ];

        $medicinesByName = Medicine::all()->keyBy('name');

        foreach ($clinics as $cIdx => $clinic) {
            $doctors = Doctor::where('clinic_id', $clinic->id)->orderBy('id')->get();
            if ($doctors->isEmpty()) {
                continue;
            }
            $adminUser = User::where('clinic_id', $clinic->id)->where('role', 'admin')->first() ?? User::first();
            $pharmacistUser = User::where('clinic_id', $clinic->id)->where('role', 'pharmacist')->first() ?? $adminUser;

            // Default SATUSEHAT Mock configuration for immediate open-source testing
            \App\Models\SatusehatConfig::updateOrCreate(
                ['clinic_id' => $clinic->id],
                [
                    'is_enabled' => true,
                    'mode' => 'mock',
                    'organization_id' => 'ORG-MOCK-00' . $clinic->id,
                    'location_id' => 'LOC-MOCK-00' . $clinic->id,
                    'location_name' => 'Poli Umum ' . $clinic->name,
                    'auto_sync_on_rme' => false,
                ]
            );

            // Default BPJS PCare Mock configuration for immediate open-source testing
            \App\Models\PcareConfig::updateOrCreate(
                ['clinic_id' => $clinic->id],
                [
                    'is_enabled' => true,
                    'mode' => 'mock',
                    'app_code' => '095',
                    'default_poli_code' => '001',
                    'default_poli_name' => 'POLI UMUM',
                    'auto_sync_on_rme' => false,
                ]
            );

            // Seed realistic NIK & PCare doctor code for integration testing
            foreach ($doctors as $dIdx => $doctor) {
                $updates = [];
                if (! $doctor->nik) {
                    $updates['nik'] = sprintf('327101%02d%02d85%04d', $clinic->id, $dIdx + 1, 1000 + $doctor->id);
                }
                if (! $doctor->pcare_doctor_code) {
                    $updates['pcare_doctor_code'] = sprintf('DR%03d', $doctor->id);
                }
                if ($updates) {
                    $doctor->update($updates);
                }
            }

            // 1. Historical visits over the last 28 days (19 per clinic)
            for ($i = 0; $i < 19; $i++) {
                $daysAgo = 28 - (int) round(($i * 27) / 18);
                if ($daysAgo === 0) {
                    $daysAgo = 1;
                }
                $visitDate = $today->copy()->subDays($daysAgo);
                $patient = $allPatients[($cIdx * 7 + $i * 5) % $allPatients->count()];
                $doctor = $doctors[$i % $doctors->count()];
                $case = $clinicalCases[($cIdx * 3 + $i) % count($clinicalCases)];
                $status = ($i === 10) ? 'cancelled' : 'done';

                $visit = Visit::updateOrCreate(
                    [
                        'clinic_id' => $clinic->id,
                        'patient_id' => $patient->id,
                        'visit_date' => $visitDate->toDateString(),
                        'queue_number' => $i + 1,
                    ],
                    [
                        'doctor_id' => $doctor->id,
                        'status' => $status,
                        'visit_type' => 'regular',
                        'chief_complaint' => $case['complaint'],
                        'created_by' => $adminUser?->id,
                    ]
                );

                if ($status !== 'done') {
                    continue;
                }

                // Set 2 recent historical medical records per clinic to follow up TODAY
                $isFollowUpToday = in_array($i, [16, 17], true);

                $weight = 48 + (($patient->id * 7) % 32);
                $height = 152 + (($patient->id * 5) % 24);
                $bmiData = MedicalRecord::calculateBmi($weight, $height);

                $record = MedicalRecord::updateOrCreate(
                    ['visit_id' => $visit->id],
                    [
                        'patient_id' => $patient->id,
                        'doctor_id' => $doctor->id,
                        'subjective' => $case['subjective'],
                        'objective' => $case['objective'],
                        'assessment' => $case['assessment'],
                        'plan' => $case['plan'],
                        'follow_up_date' => $isFollowUpToday ? $today->toDateString() : null,
                        'follow_up_notes' => $isFollowUpToday
                            ? 'Evaluasi perbaikan gejala dan kepatuhan konsumsi obat.'
                            : null,
                        'icd10_code' => $case['icd10_code'],
                        'icd10_description' => $case['icd10_description'],
                        'icd9_procedures' => [
                            ['code' => '89.7', 'description' => 'Pemeriksaan fisik umum', 'notes' => null],
                            ...($case['icd10_code'] === 'J06.9'
                                ? [['code' => '93.94', 'description' => 'Terapi nebulisasi (Uap pernapasan)', 'notes' => 'Bila sesak']]
                                : []),
                        ],
                        'blood_pressure_systolic' => $case['icd10_code'] === 'I10' ? 142 : 110 + (($i * 5) % 20),
                        'blood_pressure_diastolic' => $case['icd10_code'] === 'I10' ? 90 : 70 + (($i * 3) % 15),
                        'heart_rate' => 72 + (($i * 4) % 18),
                        'respiratory_rate' => 16 + ($i % 5),
                        'consciousness' => 'compos_mentis',
                        'gcs_eye' => 4,
                        'gcs_verbal' => 5,
                        'gcs_motor' => 6,
                        'gcs_total' => 15,
                        'temperature' => in_array($case['icd10_code'], ['R50.9', 'J00'], true) ? 38.2 : 36.6,
                        'weight' => $weight,
                        'height' => $height,
                        'bmi' => $bmiData['bmi'],
                        'bmi_category' => $bmiData['bmi_category'],
                        'oxygen_saturation' => 97 + ($i % 3),
                        'discharge_status' => $isFollowUpToday ? 'rawat_jalan' : 'pulang_sehat',
                    ]
                );

                // Finalized prescription + items + outbound stock mutation
                $rxNumber = sprintf('RX-K%d-%s-%03d', $clinic->id, $visitDate->format('Ymd'), $i + 1);
                $prescription = Prescription::updateOrCreate(
                    ['prescription_number' => $rxNumber],
                    [
                        'visit_id' => $visit->id,
                        'medical_record_id' => $record->id,
                        'doctor_id' => $doctor->id,
                        'patient_id' => $patient->id,
                        'clinic_id' => $clinic->id,
                        'notes' => 'Diminum sesuai petunjuk dokter.',
                        'status' => 'finalized',
                    ]
                );

                if ($prescription->items()->count() === 0) {
                    foreach ($case['medicines'] as $mIdx => $medName) {
                        $medicine = $medicinesByName->get($medName);
                        if (! $medicine) {
                            continue;
                        }
                        $stock = MedicineStock::where('clinic_id', $clinic->id)
                            ->where('medicine_id', $medicine->id)
                            ->where('quantity', '>', 0)
                            ->orderBy('expiry_date', 'desc')
                            ->first();

                        $qty = $medicine->form === 'sirup' || $medicine->form === 'salep' || $medicine->form === 'lainnya'
                            ? 1
                            : 10;

                        PrescriptionItem::create([
                            'prescription_id' => $prescription->id,
                            'medicine_id' => $medicine->id,
                            'medicine_stock_id' => $stock?->id,
                            'dosage' => $medicine->form === 'sirup' ? '1 sendok takar' : ($medicine->form === 'salep' ? 'Oles tipis' : '1 ' . strtolower($medicine->unit)),
                            'frequency' => $mIdx === 0 ? '3 x sehari' : '2 x sehari',
                            'duration' => '5 hari',
                            'quantity' => $qty,
                            'instructions' => $mIdx === 0 ? 'Sesudah makan' : 'Bila perlu / sesuai anjuran',
                        ]);

                        if ($stock) {
                            $before = $stock->quantity + $qty;
                            $outMutation = new StockMutation([
                                'medicine_stock_id' => $stock->id,
                                'clinic_id' => $clinic->id,
                                'user_id' => $pharmacistUser?->id,
                                'type' => 'out',
                                'quantity_change' => -$qty,
                                'quantity_before' => $before,
                                'quantity_after' => $stock->quantity,
                                'reference_type' => 'prescription',
                                'reference_id' => $prescription->id,
                                'notes' => 'Pengeluaran resep no: ' . $rxNumber,
                            ]);
                            $outMutation->created_at = $visitDate->copy()->setTime(10 + ($mIdx % 5), 15);
                            $outMutation->save();
                        }
                    }
                }
            }

            // 2. Today's queue (6 visits per clinic covering all statuses)
            $todayPlan = [
                ['queue' => 1, 'status' => 'done', 'case_idx' => 0, 'rx_status' => 'finalized'],
                ['queue' => 2, 'status' => 'done', 'case_idx' => 1, 'rx_status' => 'draft'],
                ['queue' => 3, 'status' => 'in_progress', 'case_idx' => 2, 'rx_status' => 'draft'],
                ['queue' => 4, 'status' => 'called', 'case_idx' => 3, 'rx_status' => null],
                ['queue' => 5, 'status' => 'waiting', 'case_idx' => 4, 'rx_status' => null],
                ['queue' => 6, 'status' => 'waiting', 'case_idx' => 5, 'rx_status' => null],
            ];

            foreach ($todayPlan as $tIdx => $slot) {
                $patient = $allPatients[($cIdx * 11 + $tIdx * 3 + 2) % $allPatients->count()];
                $doctor = $doctors[$tIdx % $doctors->count()];
                $case = $clinicalCases[($slot['case_idx'] + $cIdx) % count($clinicalCases)];

                $visit = Visit::updateOrCreate(
                    [
                        'clinic_id' => $clinic->id,
                        'patient_id' => $patient->id,
                        'visit_date' => $today->toDateString(),
                        'queue_number' => $slot['queue'],
                    ],
                    [
                        'doctor_id' => $slot['status'] === 'waiting' && $tIdx === 5 ? null : $doctor->id,
                        'status' => $slot['status'],
                        'visit_type' => 'regular',
                        'chief_complaint' => $case['complaint'],
                        'created_by' => $adminUser?->id,
                    ]
                );

                if (in_array($slot['status'], ['done', 'in_progress'], true)) {
                    $weight = 55 + (($patient->id * 3) % 20);
                    $height = 158 + (($patient->id * 2) % 18);
                    $bmiData = MedicalRecord::calculateBmi($weight, $height);

                    $record = MedicalRecord::updateOrCreate(
                        ['visit_id' => $visit->id],
                        [
                            'patient_id' => $patient->id,
                            'doctor_id' => $doctor->id,
                            'subjective' => $case['subjective'],
                            'objective' => $case['objective'],
                            'assessment' => $case['assessment'],
                            'plan' => $case['plan'],
                            'icd10_code' => $case['icd10_code'],
                            'icd10_description' => $case['icd10_description'],
                            'icd9_procedures' => [
                                ['code' => '89.7', 'description' => 'Pemeriksaan fisik umum', 'notes' => null],
                            ],
                            'blood_pressure_systolic' => 115 + ($tIdx * 4),
                            'blood_pressure_diastolic' => 75 + ($tIdx * 2),
                            'heart_rate' => 76 + ($tIdx * 3),
                            'respiratory_rate' => 18,
                            'consciousness' => 'compos_mentis',
                            'gcs_eye' => 4,
                            'gcs_verbal' => 5,
                            'gcs_motor' => 6,
                            'gcs_total' => 15,
                            'temperature' => 36.8 + ($tIdx === 0 ? 1.1 : 0),
                            'weight' => $weight,
                            'height' => $height,
                            'bmi' => $bmiData['bmi'],
                            'bmi_category' => $bmiData['bmi_category'],
                            'oxygen_saturation' => 98,
                            'discharge_status' => $slot['status'] === 'done' ? 'pulang_sehat' : null,
                        ]
                    );

                    if ($slot['rx_status']) {
                        $rxNumber = sprintf('RX-K%d-%s-%03d', $clinic->id, $today->format('Ymd'), $slot['queue']);
                        $prescription = Prescription::updateOrCreate(
                            ['prescription_number' => $rxNumber],
                            [
                                'visit_id' => $visit->id,
                                'medical_record_id' => $record->id,
                                'doctor_id' => $doctor->id,
                                'patient_id' => $patient->id,
                                'clinic_id' => $clinic->id,
                                'notes' => $slot['rx_status'] === 'draft'
                                    ? 'Menunggu verifikasi & penyerahan apoteker.'
                                    : 'Obat sudah diserahkan kepada pasien.',
                                'status' => $slot['rx_status'],
                            ]
                        );

                        if ($prescription->items()->count() === 0) {
                            foreach ($case['medicines'] as $mIdx => $medName) {
                                $medicine = $medicinesByName->get($medName);
                                if (! $medicine) {
                                    continue;
                                }
                                $stock = MedicineStock::where('clinic_id', $clinic->id)
                                    ->where('medicine_id', $medicine->id)
                                    ->where('quantity', '>', 0)
                                    ->orderBy('expiry_date', 'desc')
                                    ->first();

                                $qty = $medicine->form === 'sirup' || $medicine->form === 'salep' || $medicine->form === 'lainnya'
                                    ? 1
                                    : 10;

                                PrescriptionItem::create([
                                    'prescription_id' => $prescription->id,
                                    'medicine_id' => $medicine->id,
                                    'medicine_stock_id' => $slot['rx_status'] === 'finalized' ? $stock?->id : null,
                                    'dosage' => $medicine->form === 'sirup' ? '1 sendok takar' : '1 ' . strtolower($medicine->unit),
                                    'frequency' => $mIdx === 0 ? '3 x sehari' : '2 x sehari',
                                    'duration' => '3 hari',
                                    'quantity' => $qty,
                                    'instructions' => 'Sesudah makan',
                                ]);

                                if ($slot['rx_status'] === 'finalized' && $stock) {
                                    $outMutation = new StockMutation([
                                        'medicine_stock_id' => $stock->id,
                                        'clinic_id' => $clinic->id,
                                        'user_id' => $pharmacistUser?->id,
                                        'type' => 'out',
                                        'quantity_change' => -$qty,
                                        'quantity_before' => $stock->quantity + $qty,
                                        'quantity_after' => $stock->quantity,
                                        'reference_type' => 'prescription',
                                        'reference_id' => $prescription->id,
                                        'notes' => 'Pengeluaran resep no: ' . $rxNumber,
                                    ]);
                                    $outMutation->created_at = $today->copy()->setTime(9, 30);
                                    $outMutation->save();
                                }
                            }
                        }
                    }
                }
            }
        }

        // 3. MCU Karyawan across all 3 clinics & both semesters
        $this->seedMcuData($clinics, $patientsByType['karyawan']);

        // 4. Audit Logs covering all actions and roles
        $this->seedAuditLogs();
    }

    private function seedPatients(): array
    {
        $umumList = [
            ['name' => 'Rina Kartika', 'gender' => 'P', 'dob' => '1991-04-12', 'blood' => 'O', 'allergy' => null],
            ['name' => 'Dedi Pranoto', 'gender' => 'L', 'dob' => '1986-08-23', 'blood' => 'A', 'allergy' => 'Penisilin'],
            ['name' => 'Yuni Astuti', 'gender' => 'P', 'dob' => '1994-01-19', 'blood' => 'B', 'allergy' => null],
            ['name' => 'Andri Kurniawan', 'gender' => 'L', 'dob' => '1989-11-05', 'blood' => 'AB', 'allergy' => null],
            ['name' => 'Lina Marlina', 'gender' => 'P', 'dob' => '1996-07-14', 'blood' => 'O', 'allergy' => 'Makanan laut'],
            ['name' => 'Rizal Maulana', 'gender' => 'L', 'dob' => '1983-03-30', 'blood' => 'A', 'allergy' => null],
            ['name' => 'Nisa Rahmawati', 'gender' => 'P', 'dob' => '1999-09-08', 'blood' => 'B', 'allergy' => null],
            ['name' => 'Ari Wibowo', 'gender' => 'L', 'dob' => '1987-12-21', 'blood' => 'O', 'allergy' => null],
            ['name' => 'Fitria Handayani', 'gender' => 'P', 'dob' => '1993-05-17', 'blood' => 'A', 'allergy' => 'Debu'],
            ['name' => 'Bagus Saputra', 'gender' => 'L', 'dob' => '1990-02-11', 'blood' => 'B', 'allergy' => null],
            ['name' => 'Maya Lestari', 'gender' => 'P', 'dob' => '1995-06-27', 'blood' => 'AB', 'allergy' => null],
            ['name' => 'Teguh Haryanto', 'gender' => 'L', 'dob' => '1982-10-03', 'blood' => 'O', 'allergy' => null],
        ];

        $santriList = [
            ['name' => 'Aisyah Nurhaliza', 'gender' => 'P', 'dob' => '2009-03-14', 'blood' => 'O', 'school' => 'MA Al-Hikmah', 'class' => '11-A', 'room' => 'Asrama Putri A-01'],
            ['name' => 'Muhammad Fadli', 'gender' => 'L', 'dob' => '2010-06-21', 'blood' => 'A', 'school' => 'MTs Cendekia', 'class' => '9-B', 'room' => 'Asrama Putra B-04'],
            ['name' => 'Nabila Zahra', 'gender' => 'P', 'dob' => '2011-01-09', 'blood' => 'B', 'school' => 'SMP Islam Terpadu', 'class' => '8-A', 'room' => 'Asrama Putri A-06'],
            ['name' => 'Abdul Hafiz', 'gender' => 'L', 'dob' => '2008-08-18', 'blood' => 'O', 'school' => 'SMA Islam Nusantara', 'class' => '12-IPA', 'room' => 'Asrama Putra C-02'],
            ['name' => 'Salsabila Putri', 'gender' => 'P', 'dob' => '2010-12-02', 'blood' => 'AB', 'school' => 'MTs Cendekia', 'class' => '9-A', 'room' => 'Asrama Putri B-03'],
            ['name' => 'Rafi Pradana', 'gender' => 'L', 'dob' => '2011-04-27', 'blood' => 'A', 'school' => 'SMP Islam Terpadu', 'class' => '8-B', 'room' => 'Asrama Putra A-08'],
            ['name' => 'Syifa Azzahra', 'gender' => 'P', 'dob' => '2009-10-15', 'blood' => 'O', 'school' => 'MA Al-Hikmah', 'class' => '10-B', 'room' => 'Asrama Putri C-05'],
            ['name' => 'Ridho Ramadhan', 'gender' => 'L', 'dob' => '2009-09-04', 'blood' => 'B', 'school' => 'SMA Islam Nusantara', 'class' => '11-IPS', 'room' => 'Asrama Putra B-09'],
            ['name' => 'Nadira Fauziah', 'gender' => 'P', 'dob' => '2012-02-19', 'blood' => 'A', 'school' => 'SMP Islam Terpadu', 'class' => '7-A', 'room' => 'Asrama Putri A-10'],
            ['name' => 'Ilham Maulana', 'gender' => 'L', 'dob' => '2008-07-23', 'blood' => 'O', 'school' => 'MA Al-Hikmah', 'class' => '12-A', 'room' => 'Asrama Putra C-07'],
            ['name' => 'Khansa Nabila', 'gender' => 'P', 'dob' => '2010-05-30', 'blood' => 'B', 'school' => 'MTs Cendekia', 'class' => '9-C', 'room' => 'Asrama Putri B-08'],
            ['name' => 'Rizki Hidayat', 'gender' => 'L', 'dob' => '2012-01-11', 'blood' => 'AB', 'school' => 'MTs Cendekia', 'class' => '7-B', 'room' => 'Asrama Putra A-12'],
        ];

        $karyawanList = [
            ['name' => 'Hendra Gunawan', 'gender' => 'L', 'dob' => '1984-05-11', 'blood' => 'A', 'position' => 'Staff Administrasi', 'dept' => 'Administrasi'],
            ['name' => 'Sulastri Wulandari', 'gender' => 'P', 'dob' => '1988-09-22', 'blood' => 'O', 'position' => 'Guru Matematika', 'dept' => 'Akademik'],
            ['name' => 'Dimas Setiawan', 'gender' => 'L', 'dob' => '1992-03-07', 'blood' => 'B', 'position' => 'Staf Keuangan', 'dept' => 'Keuangan'],
            ['name' => 'Ratna Dewi', 'gender' => 'P', 'dob' => '1986-11-16', 'blood' => 'AB', 'position' => 'Koordinator Asrama', 'dept' => 'Asrama'],
            ['name' => 'Agus Priyanto', 'gender' => 'L', 'dob' => '1980-02-25', 'blood' => 'O', 'position' => 'Petugas Keamanan', 'dept' => 'Keamanan'],
            ['name' => 'Murniati', 'gender' => 'P', 'dob' => '1985-07-03', 'blood' => 'A', 'position' => 'Pengelola Dapur', 'dept' => 'Logistik'],
            ['name' => 'Fajar Nugroho', 'gender' => 'L', 'dob' => '1991-12-19', 'blood' => 'B', 'position' => 'Teknisi IT', 'dept' => 'IT & Sarana'],
            ['name' => 'Desi Anggraini', 'gender' => 'P', 'dob' => '1993-04-28', 'blood' => 'O', 'position' => 'Guru Bahasa Inggris', 'dept' => 'Akademik'],
            ['name' => 'Yusuf Kurnia', 'gender' => 'L', 'dob' => '1987-06-14', 'blood' => 'A', 'position' => 'Staf Sarana Prasarana', 'dept' => 'Sarana'],
            ['name' => 'Wahyu Setiadi', 'gender' => 'L', 'dob' => '1983-10-09', 'blood' => 'O', 'position' => 'Sopir Operasional', 'dept' => 'Operasional'],
            ['name' => 'Siti Nuraini', 'gender' => 'P', 'dob' => '1990-08-31', 'blood' => 'B', 'position' => 'Pustakawan', 'dept' => 'Akademik'],
            ['name' => 'Arif Rahman', 'gender' => 'L', 'dob' => '1989-01-20', 'blood' => 'AB', 'position' => 'Kepala Humas', 'dept' => 'Humas'],
        ];

        $cities = ['Kota Mandiri', 'Kab. Harapan', 'Kota Sejahtera', 'Kab. Sentosa', 'Kota Lestari'];
        $streets = ['Jl. Melati', 'Jl. Kenanga', 'Jl. Anggrek', 'Jl. Cempaka', 'Jl. Mawar', 'Jl. Dahlia'];

        $result = ['umum' => [], 'santri' => [], 'karyawan' => []];

        foreach ($umumList as $idx => $item) {
            $seq = $idx + 1;
            $result['umum'][] = Patient::updateOrCreate(
                ['medical_record_number' => sprintf('RM-UMM-%04d', $seq)],
                [
                    'name' => $item['name'],
                    'nik' => '327110000000' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'bpjs_number' => $seq % 5 === 0 ? null : '00012010' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                    'date_of_birth' => $item['dob'],
                    'gender' => $item['gender'],
                    'blood_type' => $item['blood'],
                    'allergies' => $item['allergy'],
                    'phone' => '0812' . str_pad((string) (1001000 + $seq), 8, '0', STR_PAD_LEFT),
                    'emergency_phone' => '0813' . str_pad((string) (2001000 + $seq), 8, '0', STR_PAD_LEFT),
                    'address' => $streets[$idx % count($streets)] . ' No. ' . (10 + $idx * 3),
                    'rt' => str_pad((string) (($idx % 8) + 1), 3, '0', STR_PAD_LEFT),
                    'rw' => str_pad((string) (($idx % 5) + 1), 3, '0', STR_PAD_LEFT),
                    'kelurahan' => 'Kel. Sukamaju',
                    'kecamatan' => 'Kec. Harapan Jaya',
                    'city' => $cities[$idx % count($cities)],
                    'patient_type' => 'umum',
                ]
            );
        }

        foreach ($santriList as $idx => $item) {
            $seq = $idx + 1;
            $patient = Patient::updateOrCreate(
                ['medical_record_number' => sprintf('RM-SNT-%04d', $seq)],
                [
                    'name' => $item['name'],
                    'nik' => '327120000000' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'bpjs_number' => $seq % 4 === 0 ? null : '00022020' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                    'date_of_birth' => $item['dob'],
                    'gender' => $item['gender'],
                    'blood_type' => $item['blood'],
                    'allergies' => $idx === 3 ? 'Alergi kacang' : ($idx === 8 ? 'Debu dingin' : null),
                    'phone' => '0812' . str_pad((string) (1002000 + $seq), 8, '0', STR_PAD_LEFT),
                    'emergency_phone' => '0813' . str_pad((string) (2002000 + $seq), 8, '0', STR_PAD_LEFT),
                    'address' => $item['room'] . ', Kompleks Pendidikan',
                    'rt' => '001',
                    'rw' => '002',
                    'kelurahan' => 'Kel. Cendekia',
                    'kecamatan' => 'Kec. Sukamaju',
                    'city' => $cities[$idx % count($cities)],
                    'patient_type' => 'santri',
                ]
            );

            PatientSantriDetail::updateOrCreate(
                ['patient_id' => $patient->id],
                [
                    'nis' => 'NIS' . str_pad((string) (202500 + $seq), 6, '0', STR_PAD_LEFT),
                    'class_level' => $item['class'],
                    'school_name' => $item['school'],
                    'dormitory_room' => $item['room'],
                    'hometown' => $cities[($idx + 1) % count($cities)],
                    'parent_phone' => '0815' . str_pad((string) (3002000 + $seq), 8, '0', STR_PAD_LEFT),
                ]
            );

            $result['santri'][] = $patient;
        }

        foreach ($karyawanList as $idx => $item) {
            $seq = $idx + 1;
            $patient = Patient::updateOrCreate(
                ['medical_record_number' => sprintf('RM-KRY-%04d', $seq)],
                [
                    'name' => $item['name'],
                    'nik' => '327130000000' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'bpjs_number' => '00032030' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                    'date_of_birth' => $item['dob'],
                    'gender' => $item['gender'],
                    'blood_type' => $item['blood'],
                    'allergies' => $idx === 4 ? 'Antibiotik sulfonamida' : null,
                    'phone' => '0812' . str_pad((string) (1003000 + $seq), 8, '0', STR_PAD_LEFT),
                    'emergency_phone' => '0813' . str_pad((string) (2003000 + $seq), 8, '0', STR_PAD_LEFT),
                    'address' => $streets[($idx + 2) % count($streets)] . ' Blok K-' . $seq,
                    'rt' => str_pad((string) (($idx % 6) + 1), 3, '0', STR_PAD_LEFT),
                    'rw' => str_pad((string) (($idx % 4) + 1), 3, '0', STR_PAD_LEFT),
                    'kelurahan' => 'Kel. Sukamaju',
                    'kecamatan' => 'Kec. Harapan Jaya',
                    'city' => $cities[$idx % count($cities)],
                    'patient_type' => 'karyawan',
                ]
            );

            PatientEmployeeDetail::updateOrCreate(
                ['patient_id' => $patient->id],
                [
                    'employee_id' => 'EMP-' . date('Y') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'position' => $item['position'],
                    'department' => $item['dept'],
                    'join_date' => Carbon::create(2017 + ($idx % 8), ($idx % 12) + 1, ($idx % 20) + 1)->toDateString(),
                ]
            );

            $result['karyawan'][] = $patient;
        }

        return $result;
    }

    private function seedMcuData($clinics, array $employees): void
    {
        $semesters = McuSemester::orderBy('start_date')->get();
        if ($semesters->isEmpty()) {
            return;
        }

        $statuses = [
            'fit',
            'fit',
            'fit',
            'fit_with_note',
            'fit',
            'temporary_unfit',
            'fit_with_note',
            'fit',
            'unfit',
            'fit',
        ];

        $summaries = [
            'fit' => 'Kondisi fisik umum baik, tanda vital dan hasil lab dalam batas normal.',
            'fit_with_note' => 'Kondisi umum baik, tekanan darah atau gula darah sedikit meningkat, perlu pemantauan diet.',
            'temporary_unfit' => 'Ditemukan kelelahan/infeksi ringan, disarankan istirahat dan evaluasi ulang 1 minggu.',
            'unfit' => 'Kolesterol dan tekanan darah tinggi, direkomendasikan rujukan pemeriksaan lanjutan dokter spesialis.',
        ];

        $recommendations = [
            'fit' => 'Pertahankan pola hidup sehat, olahraga teratur, dan konsumsi air putih cukup.',
            'fit_with_note' => 'Kurangi konsumsi gula dan garam berlebih, cek ulang tekanan darah bulan depan.',
            'temporary_unfit' => 'Istirahat cukup selama 3-5 hari dan kembali kontrol setelah keluhan membaik.',
            'unfit' => 'Konsultasi penyakit dalam dan jalani terapi medis rutin sesuai resep dokter.',
        ];

        foreach ($clinics as $cIdx => $clinic) {
            $doctor = Doctor::where('clinic_id', $clinic->id)->first();
            $examinerId = $doctor?->user_id;

            foreach ($semesters as $sIdx => $semester) {
                // Leave 2-3 employees unexamined in the active semester so "Belum MCU" is shown
                $limit = $semester->is_active ? 9 : 10;
                $semesterStart = Carbon::parse($semester->start_date);
                $semesterEnd = Carbon::parse($semester->end_date);
                $maxDate = Carbon::today()->lt($semesterEnd) ? Carbon::today() : $semesterEnd;

                for ($eIdx = 0; $eIdx < min($limit, count($employees)); $eIdx++) {
                    $patient = $employees[$eIdx];
                    $status = $statuses[($eIdx + $cIdx + $sIdx) % count($statuses)];
                    $examDate = $semesterStart->copy()->addDays(min(15 + $eIdx * 10 + $cIdx * 3, max(1, $semesterStart->diffInDays($maxDate))));

                    $height = 155 + (($patient->id * 3) % 23);
                    $weight = 52 + (($patient->id * 7 + $sIdx * 2) % 30);
                    $bmi = round($weight / pow($height / 100, 2), 1);

                    $bp = match ($status) {
                        'unfit' => '155/98',
                        'fit_with_note' => '135/85',
                        'temporary_unfit' => '128/82',
                        default => '118/78',
                    };
                    $bloodSugar = match ($status) {
                        'unfit' => '195',
                        'fit_with_note' => '142',
                        default => (string) (88 + ($eIdx * 4)),
                    };
                    $uricAcid = match ($status) {
                        'unfit' => '8.2',
                        'fit_with_note' => '6.9',
                        default => number_format(4.5 + ($eIdx % 18) * 0.1, 1),
                    };
                    $cholesterol = match ($status) {
                        'unfit' => '248',
                        'fit_with_note' => '212',
                        default => (string) (165 + ($eIdx * 3)),
                    };

                    $mcuVisit = Visit::updateOrCreate(
                        [
                            'clinic_id' => $clinic->id,
                            'patient_id' => $patient->id,
                            'visit_date' => $examDate->toDateString(),
                            'queue_number' => 50 + $eIdx + 1,
                        ],
                        [
                            'doctor_id' => $doctor?->id,
                            'status' => 'done',
                            'visit_type' => 'mcu',
                            'chief_complaint' => 'Pemeriksaan MCU ' . $semester->name,
                            'created_by' => $examinerId ?? 1,
                        ]
                    );

                    $mcuRecord = null;
                    if ($doctor) {
                        $mcuRecord = McuRecord::updateOrCreate(
                            [
                                'visit_id' => $mcuVisit->id,
                                'patient_id' => $patient->id,
                                'semester_id' => $semester->id,
                            ],
                            [
                                'doctor_id' => $doctor->id,
                                'physical_examination_notes' => $summaries[$status],
                                'blood_pressure' => $bp,
                                'heart_rate' => 70 + ($eIdx * 2),
                                'weight' => $weight,
                                'height' => $height,
                                'bmi' => $bmi,
                                'blood_sugar' => (float) $bloodSugar,
                                'cholesterol' => (float) $cholesterol,
                                'vision_left' => $eIdx % 4 === 0 ? '6/9' : '6/6',
                                'vision_right' => $eIdx % 5 === 0 ? '6/9' : '6/6',
                                'hearing_notes' => 'Normal bilateral',
                                'general_conclusion' => strtoupper(str_replace('_', ' ', $status)) . ' — ' . $recommendations[$status],
                            ]
                        );
                    }

                    $ems = EmployeeMcuStatus::updateOrCreate(
                        [
                            'clinic_id' => $clinic->id,
                            'patient_id' => $patient->id,
                            'semester_id' => $semester->id,
                        ],
                        [
                            'examined_by_user_id' => $examinerId,
                            'height' => $height,
                            'weight' => $weight,
                            'blood_pressure' => $bp,
                            'blood_sugar' => $bloodSugar,
                            'uric_acid' => $uricAcid,
                            'cholesterol' => $cholesterol,
                            'blood_type' => $patient->blood_type,
                            'physical_exam_summary' => $summaries[$status],
                            'recommendation' => $recommendations[$status],
                            'mcu_record_id' => $mcuRecord?->id,
                            'status' => $status,
                            'scheduled_date' => $examDate->copy()->subDays(2)->toDateString(),
                            'completed_date' => $examDate->toDateString(),
                        ]
                    );

                    // Ensure mcu_record_id saved if not fillable
                    if ($mcuRecord && $ems->mcu_record_id !== $mcuRecord->id) {
                        $ems->mcu_record_id = $mcuRecord->id;
                        $ems->save();
                    }
                }
            }
        }
    }

    private function seedAuditLogs(): void
    {
        if (AuditLog::count() >= 20) {
            return;
        }

        $superAdmin = User::where('role', 'super_admin')->first();
        $manager = User::where('role', 'manager')->first();
        $admin = User::where('role', 'admin')->first();
        $doctor = User::where('role', 'doctor')->first();
        $pharmacist = User::where('role', 'pharmacist')->first();

        $entries = [
            [$superAdmin, 'login', 'User', $superAdmin?->id, null, null, 'Super Admin berhasil masuk ke sistem', 13],
            [$superAdmin, 'create', 'Clinic', 1, null, ['name' => 'Klinik Utama Pusat'], 'Menambahkan lokasi klinik baru: Klinik Utama Pusat', 12],
            [$superAdmin, 'create', 'Clinic', 2, null, ['name' => 'Klinik Cabang Putra'], 'Menambahkan lokasi klinik baru: Klinik Cabang Putra', 12],
            [$superAdmin, 'create', 'Clinic', 3, null, ['name' => 'Klinik Cabang Putri'], 'Menambahkan lokasi klinik baru: Klinik Cabang Putri', 11],
            [$superAdmin, 'create', 'User', $doctor?->id, null, ['role' => 'doctor'], 'Menambahkan akun dokter baru', 11],
            [$manager, 'login', 'User', $manager?->id, null, null, 'Manajer berhasil masuk dan meninjau laporan', 10],
            [$admin, 'login', 'User', $admin?->id, null, null, 'Admin Klinik Pusat berhasil masuk', 9],
            [$admin, 'create', 'Patient', 1, null, ['medical_record_number' => 'RM-UMM-0001'], 'Mendaftarkan pasien baru', 9],
            [$admin, 'create', 'Visit', 1, null, ['status' => 'waiting'], 'Menambahkan kunjungan antrean pasien', 8],
            [$doctor, 'login', 'User', $doctor?->id, null, null, 'Dokter berhasil masuk ke sistem', 8],
            [$doctor, 'create', 'MedicalRecord', 1, null, ['icd10_code' => 'J06.9'], 'Mengisi rekam medis SOAP dan diagnosis ISPA', 7],
            [$doctor, 'create', 'Prescription', 1, null, ['status' => 'draft'], 'Membuat resep obat untuk pasien', 7],
            [$pharmacist, 'login', 'User', $pharmacist?->id, null, null, 'Apoteker berhasil masuk ke sistem', 6],
            [$pharmacist, 'create', 'MedicineStock', 1, null, ['quantity' => 260], 'Mencatat penerimaan stok obat batch baru', 6],
            [$pharmacist, 'update', 'Prescription', 1, ['status' => 'draft'], ['status' => 'finalized'], 'Memproses dan menyerahkan resep obat kepada pasien', 5],
            [$pharmacist, 'update', 'MedicineStock', 3, ['quantity' => 122], ['quantity' => 120], 'Penyesuaian hasil stock opname bulanan', 5],
            [$admin, 'update', 'Patient', 2, ['phone' => '081200000000'], ['phone' => '081201001002'], 'Memperbarui nomor telepon pasien', 4],
            [$doctor, 'create', 'EmployeeMcuStatus', 1, null, ['status' => 'fit'], 'Mencatat hasil MCU karyawan semester berjalan', 4],
            [$doctor, 'create', 'EmployeeMcuStatus', 2, null, ['status' => 'fit_with_note'], 'Mencatat hasil MCU karyawan dengan catatan diet', 3],
            [$pharmacist, 'update', 'MedicineStock', 16, ['quantity' => 40], ['quantity' => 35], 'Pemusnahan obat kadaluarsa sesuai SOP', 3],
            [$superAdmin, 'update', 'Clinic', 1, ['phone' => '0274-550100'], ['phone' => '0274-550101'], 'Memperbarui kontak klinik utama', 2],
            [$admin, 'delete', 'Visit', 99, ['status' => 'cancelled'], null, 'Menghapus antrean yang dibatalkan pasien', 2],
            [$manager, 'update', 'EmployeeMcuStatus', 3, ['status' => 'temporary_unfit'], ['status' => 'fit'], 'Verifikasi status kelayakan kerja karyawan', 1],
            [$superAdmin, 'login', 'User', $superAdmin?->id, null, null, 'Super Admin melakukan pengecekan audit log', 0],
        ];

        $now = Carbon::now();
        foreach ($entries as $idx => [$user, $action, $modelType, $modelId, $old, $new, $desc, $daysAgo]) {
            $log = new AuditLog([
                'user_id' => $user?->id,
                'action' => $action,
                'model_type' => $modelType,
                'model_id' => $modelId,
                'old_values' => $old,
                'new_values' => $new,
                'description' => $desc,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 (Demo Seeder)',
            ]);
            $log->created_at = $now->copy()->subDays($daysAgo)->subMinutes($idx * 17);
            $log->save();
        }
    }
}
