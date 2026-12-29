<?php

namespace Database\Seeders;

use App\Models\Icd9Code;
use Illuminate\Database\Seeder;

class Icd9Seeder extends Seeder
{
    public function run(): void
    {
        $codes = [
            // Konsultasi & Pemeriksaan Umum
            ['89.03', 'Interview and evaluation, described as comprehensive', 'Anamnesis dan evaluasi medis komprehensif', 'Konsultasi', true],
            ['89.04', 'Other interview and evaluation', 'Konsultasi & evaluasi medis lanjutan', 'Konsultasi', true],
            ['89.7', 'General physical examination', 'Pemeriksaan fisik umum', 'Pemeriksaan', true],
            ['89.38', 'Other nonoperative respiratory measurements', 'Pemeriksaan fungsi pernapasan', 'Pemeriksaan', false],
            ['89.52', 'Electrocardiogram', 'Elektrokardiografi (EKG)', 'Diagnostik', true],

            // Laboratorium Dasar FKTP
            ['90.59', 'Microscopic examination of blood, other microscopic examination', 'Pemeriksaan darah (GDS/Kolesterol/Asam urat/DL)', 'Laboratorium', true],
            ['91.39', 'Microscopic examination of specimen from bladder, urethra, prostate, seminal vesicle, perivesical tissue, and of urine and semen', 'Pemeriksaan urinalisis', 'Laboratorium', false],
            ['90.99', 'Microscopic examination of specimen from lower gastrointestinal tract and of stool', 'Pemeriksaan feses', 'Laboratorium', false],

            // Perawatan Luka & Bedah Minor
            ['93.57', 'Application of other wound dressing', 'Perawatan luka / Ganti verban', 'Perawatan Luka', true],
            ['86.22', 'Excisional debridement of wound, infection, or burn', 'Debridement luka / Pembersihan jaringan mati', 'Perawatan Luka', true],
            ['86.28', 'Nonexcisional debridement of wound, infection or burn', 'Pembersihan luka non-eksisi (irigasi)', 'Perawatan Luka', true],
            ['86.59', 'Closure of skin and subcutaneous tissue of other sites', 'Hecting / Penjahitan luka sederhana', 'Bedah Minor', true],
            ['97.83', 'Removal of abdominal wall sutures', 'Aff hecting / Angkat jahitan', 'Bedah Minor', true],
            ['86.04', 'Other incision with drainage of skin and subcutaneous tissue', 'Insisi dan drainase abses', 'Bedah Minor', false],
            ['86.05', 'Incision with removal of foreign body from skin and subcutaneous tissue', 'Ekstraksi benda asing kulit', 'Bedah Minor', false],
            ['86.23', 'Removal of nail, nail bed, or nail fold', 'Ekstraksi kuku (roserplasty)', 'Bedah Minor', false],
            ['93.54', 'Application of splint', 'Pemasangan bidai / Spalk', 'Trauma', false],
            ['93.59', 'Other immobilization, pressure, and attention to wound', 'Balut tekan / Imobilisasi sederhana', 'Trauma', false],

            // Terapi Inhalasi, Injeksi & Infus
            ['93.94', 'Respiratory medication administered by nebulizer', 'Terapi nebulisasi (Uap pernapasan)', 'Terapi Respirasi', true],
            ['93.96', 'Other oxygen enrichment', 'Terapi oksigen', 'Terapi Respirasi', true],
            ['99.18', 'Injection or infusion of electrolytes', 'Pemasangan infus / Terapi cairan', 'Injeksi & Infus', true],
            ['99.21', 'Injection of antibiotic', 'Injeksi antibiotik', 'Injeksi & Infus', false],
            ['99.23', 'Injection of steroid', 'Injeksi kortikosteroid', 'Injeksi & Infus', false],
            ['99.29', 'Injection or infusion of other therapeutic or prophylactic substance', 'Injeksi obat terapeutik (IM/IV/SC)', 'Injeksi & Infus', true],
            ['99.55', 'Prophylactic administration of vaccine against other diseases', 'Vaksinasi / Imunisasi', 'Preventif', true],
            ['99.52', 'Prophylactic vaccination against influenza', 'Vaksinasi influenza', 'Preventif', false],
            ['99.83', 'Other phototherapy', 'Terapi sinar / Fisioterapi ringan', 'Rehabilitasi', false],

            // THT, Mata & Saluran Kemih
            ['96.52', 'Irrigation of ear', 'Irigasi telinga / Ekstraksi serumen', 'THT', true],
            ['98.11', 'Removal of intraluminal foreign body from ear without incision', 'Ekstraksi benda asing telinga', 'THT', false],
            ['98.12', 'Removal of intraluminal foreign body from nose without incision', 'Ekstraksi benda asing hidung', 'THT', false],
            ['96.51', 'Irrigation of eye', 'Irigasi mata', 'Mata', false],
            ['98.21', 'Removal of superficial foreign body from eye without incision', 'Ekstraksi benda asing permukaan mata', 'Mata', false],
            ['57.94', 'Insertion of indwelling urinary catheter', 'Pemasangan kateter urin', 'Urogenital', false],
            ['97.64', 'Removal of other urinary drainage device', 'Pelepasan kateter urin', 'Urogenital', false],

            // Gigi & Mulut Dasar
            ['23.09', 'Extraction of other tooth', 'Pencabutan gigi sederhana', 'Gigi & Mulut', false],
            ['23.2', 'Restoration of tooth by filling', 'Penambalan gigi', 'Gigi & Mulut', false],
            ['96.54', 'Dental scaling, polishing, and debridement', 'Scaling / Pembersihan karang gigi', 'Gigi & Mulut', false],

            // Konseling & Edukasi Kesehatan
            ['94.44', 'Other group therapy', 'Edukasi kesehatan kelompok', 'Preventif', false],
            ['94.39', 'Other individual psychotherapy', 'Konseling kesehatan individu', 'Preventif', false],
            ['93.89', 'Rehabilitation, not elsewhere classified', 'Kompres / Terapi suportif muskuloskeletal', 'Rehabilitasi', false],
        ];

        foreach ($codes as [$code, $nameEn, $nameId, $category, $isCommon]) {
            Icd9Code::updateOrCreate(
                ['code' => $code],
                [
                    'name_en' => $nameEn,
                    'name_id' => $nameId,
                    'category' => $category,
                    'is_common' => $isCommon,
                ]
            );
        }
    }
}
