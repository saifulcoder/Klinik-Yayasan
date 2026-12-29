<?php

namespace Database\Seeders;

use App\Models\Icd10Code;
use Illuminate\Database\Seeder;

class Icd10Seeder extends Seeder
{
    public function run(): void
    {
        $codes = [
            // Respirasi
            ['J00', 'Acute nasopharyngitis [common cold]', 'Nasofaringitis akut (Selesma / Flu)', 'Respirasi', true],
            ['J01.9', 'Acute sinusitis, unspecified', 'Sinusitis akut', 'Respirasi', false],
            ['J02.9', 'Acute pharyngitis, unspecified', 'Faringitis akut (Radang tenggorokan)', 'Respirasi', true],
            ['J03.9', 'Acute tonsillitis, unspecified', 'Tonsilitis akut (Amandel)', 'Respirasi', true],
            ['J04.0', 'Acute laryngitis', 'Laringitis akut', 'Respirasi', false],
            ['J06.9', 'Acute upper respiratory infection, unspecified', 'ISPA (Infeksi saluran pernapasan atas akut)', 'Respirasi', true],
            ['J11.1', 'Influenza with other respiratory manifestations', 'Influenza dengan gejala pernapasan', 'Respirasi', false],
            ['J18.9', 'Pneumonia, unspecified organism', 'Pneumonia', 'Respirasi', false],
            ['J20.9', 'Acute bronchitis, unspecified', 'Bronkitis akut', 'Respirasi', true],
            ['J30.4', 'Allergic rhinitis, unspecified', 'Rinitis alergi', 'Respirasi', true],
            ['J45.9', 'Asthma, unspecified', 'Asma bronkial', 'Respirasi', true],

            // Pencernaan
            ['A09', 'Infectious gastroenteritis and colitis, unspecified', 'Gastroenteritis akut / Diare infeksius', 'Pencernaan', true],
            ['K02.9', 'Dental caries, unspecified', 'Karies gigi', 'Gigi & Mulut', false],
            ['K04.0', 'Pulpitis', 'Pulpitis (Radang pulpa gigi)', 'Gigi & Mulut', false],
            ['K04.7', 'Periapical abscess without sinus', 'Abses periapikal gigi', 'Gigi & Mulut', false],
            ['K05.0', 'Acute gingivitis', 'Gingivitis akut (Radang gusi)', 'Gigi & Mulut', false],
            ['K12.0', 'Recurrent oral aphthae', 'Stomatitis aftosa (Sariawan)', 'Gigi & Mulut', false],
            ['K21.9', 'Gastro-esophageal reflux disease without esophagitis', 'GERD (Asam lambung)', 'Pencernaan', true],
            ['K29.7', 'Gastritis, unspecified', 'Gastritis (Maag)', 'Pencernaan', true],
            ['K30', 'Functional dyspepsia', 'Dispepsia fungsional', 'Pencernaan', true],
            ['K35.8', 'Other and unspecified acute appendicitis', 'Apendisitis akut (Usus buntu)', 'Pencernaan', false],
            ['K59.0', 'Constipation', 'Konstipasi (Sembelit)', 'Pencernaan', false],
            ['K64.9', 'Haemorrhoids, unspecified', 'Hemoroid (Wasir)', 'Pencernaan', false],
            ['R10.4', 'Other and unspecified abdominal pain', 'Nyeri perut', 'Pencernaan', false],
            ['R11', 'Nausea and vomiting', 'Mual dan muntah', 'Pencernaan', false],

            // Infeksi & Tropis
            ['A01.0', 'Typhoid fever', 'Demam tifoid (Tifus)', 'Infeksi', true],
            ['A15.0', 'Tuberculosis of lung', 'Tuberkulosis paru (TB paru)', 'Infeksi', false],
            ['A90', 'Dengue fever [classical dengue]', 'Demam dengue', 'Infeksi', false],
            ['A91', 'Dengue haemorrhagic fever', 'Demam berdarah dengue (DBD)', 'Infeksi', false],
            ['B01.9', 'Varicella without complication', 'Varisela (Cacar air)', 'Infeksi', false],
            ['B02.9', 'Zoster without complication', 'Herpes zoster', 'Infeksi', false],
            ['B26.9', 'Mumps without complication', 'Parotitis epidemika (Gondongan)', 'Infeksi', false],
            ['B35.4', 'Tinea corporis', 'Tinea korporis (Kurap)', 'Kulit', false],
            ['B35.6', 'Tinea cruris', 'Tinea kruris (Jamur lipat paha)', 'Kulit', false],
            ['B36.0', 'Pityriasis versicolor', 'Pitiriasis versikolor (Panu)', 'Kulit', false],
            ['B86', 'Scabies', 'Skabies (Gudik / Kudis)', 'Kulit', true],
            ['R50.9', 'Fever, unspecified', 'Demam tanpa sebab spesifik', 'Infeksi', true],

            // Kardiovaskular & Metabolik
            ['D50.9', 'Iron deficiency anaemia, unspecified', 'Anemia defisiensi besi', 'Hematologi', false],
            ['E11.9', 'Type 2 diabetes mellitus without complications', 'Diabetes melitus tipe 2 tanpa komplikasi', 'Metabolik', true],
            ['E14.9', 'Unspecified diabetes mellitus without complications', 'Diabetes melitus', 'Metabolik', false],
            ['E66.9', 'Obesity, unspecified', 'Obesitas', 'Metabolik', false],
            ['E78.5', 'Hyperlipidaemia, unspecified', 'Hiperlipidemia / Kolesterol tinggi', 'Metabolik', true],
            ['E79.0', 'Hyperuricaemia without signs of inflammatory arthritis', 'Hiperurisemia (Asam urat tinggi)', 'Metabolik', true],
            ['I10', 'Essential (primary) hypertension', 'Hipertensi esensial (Tekanan darah tinggi)', 'Kardiovaskular', true],
            ['I20.9', 'Angina pectoris, unspecified', 'Angina pektoris (Nyeri dada)', 'Kardiovaskular', false],
            ['I50.9', 'Heart failure, unspecified', 'Gagal jantung', 'Kardiovaskular', false],
            ['R03.0', 'Elevated blood-pressure reading, without diagnosis of hypertension', 'Tekanan darah meningkat', 'Kardiovaskular', false],

            // Kulit & Alergi
            ['L01.0', 'Impetigo', 'Impetigo', 'Kulit', false],
            ['L02.9', 'Cutaneous abscess, furuncle and carbuncle, unspecified', 'Abses kulit / Bisul', 'Kulit', false],
            ['L20.9', 'Atopic dermatitis, unspecified', 'Dermatitis atopik', 'Kulit', false],
            ['L23.9', 'Allergic contact dermatitis, unspecified cause', 'Dermatitis kontak alergi', 'Kulit', true],
            ['L24.9', 'Irritant contact dermatitis, unspecified cause', 'Dermatitis kontak iritan', 'Kulit', false],
            ['L30.9', 'Dermatitis, unspecified', 'Dermatitis / Eksim', 'Kulit', true],
            ['L50.9', 'Urticaria, unspecified', 'Urtikaria (Biduran)', 'Kulit', false],
            ['L70.0', 'Acne vulgaris', 'Akne vulgaris (Jerawat)', 'Kulit', false],
            ['T78.4', 'Allergy, unspecified', 'Alergi tidak spesifik', 'Alergi', false],

            // Neurologi & Jiwa
            ['G43.9', 'Migraine, unspecified', 'Migrain', 'Neurologi', true],
            ['G44.2', 'Tension-type headache', 'Sakit kepala tegang (Tension headache)', 'Neurologi', true],
            ['G47.0', 'Disorders of initiating and maintaining sleep [insomnias]', 'Insomnia (Gangguan tidur)', 'Neurologi', false],
            ['H81.1', 'Benign paroxysmal vertigo', 'Vertigo (BPPV)', 'Neurologi', true],
            ['R42', 'Dizziness and giddiness', 'Pusing / Melayang', 'Neurologi', false],
            ['R51', 'Headache', 'Sakit kepala (Sefalgia)', 'Neurologi', true],
            ['F41.9', 'Anxiety disorder, unspecified', 'Gangguan kecemasan', 'Jiwa', false],

            // Mata & THT
            ['H10.9', 'Conjunctivitis, unspecified', 'Konjungtivitis (Mata merah)', 'Mata', true],
            ['H00.0', 'Hordeolum and other deep inflammation of eyelid', 'Hordeolum (Bintitan)', 'Mata', false],
            ['H52.1', 'Myopia', 'Miopia (Rabun jauh)', 'Mata', false],
            ['H60.9', 'Otitis externa, unspecified', 'Otitis eksterna (Radang telinga luar)', 'THT', false],
            ['H61.2', 'Impacted cerumen', 'Serumen prop (Kotoran telinga)', 'THT', false],
            ['H66.9', 'Otitis media, unspecified', 'Otitis media (Infeksi telinga tengah)', 'THT', false],

            // Muskuloskeletal
            ['M10.9', 'Gout, unspecified', 'Artritis gout (Asam urat)', 'Muskuloskeletal', false],
            ['M17.9', 'Gonarthrosis, unspecified', 'Osteoartritis lutut', 'Muskuloskeletal', false],
            ['M54.5', 'Low back pain', 'Nyeri punggung bawah (LBP)', 'Muskuloskeletal', true],
            ['M54.2', 'Cervicalgia', 'Nyeri leher', 'Muskuloskeletal', false],
            ['M62.6', 'Muscle strain', 'Cedera regangan otot', 'Muskuloskeletal', false],
            ['M79.1', 'Myalgia', 'Mialgia (Nyeri otot)', 'Muskuloskeletal', true],
            ['M79.2', 'Neuralgia and neuritis, unspecified', 'Neuralgia / Neuritis', 'Muskuloskeletal', false],

            // Urogenital & Kebidanan
            ['N30.0', 'Acute cystitis', 'Sistitis akut', 'Urogenital', false],
            ['N39.0', 'Urinary tract infection, site not specified', 'Infeksi saluran kemih (ISK)', 'Urogenital', true],
            ['N94.6', 'Dysmenorrhoea, unspecified', 'Dismenorea (Nyeri haid)', 'Obsgyn', false],
            ['O21.0', 'Mild hyperemesis gravidarum', 'Emesis / Hiperemesis gravidarum ringan', 'Obsgyn', false],
            ['Z34.9', 'Supervision of normal pregnancy, unspecified', 'Pemeriksaan kehamilan normal (ANC)', 'Obsgyn', false],

            // Cedera & Luka
            ['S09.9', 'Unspecified injury of head', 'Cedera kepala ringan', 'Cedera', false],
            ['S61.9', 'Open wound of wrist and hand, part unspecified', 'Luka terbuka tangan/pergelangan', 'Cedera', false],
            ['S81.9', 'Open wound of lower leg, part unspecified', 'Luka terbuka tungkai bawah', 'Cedera', false],
            ['S93.4', 'Sprain and strain of ankle', 'Keseleo pergelangan kaki', 'Cedera', false],
            ['T14.0', 'Superficial injury of unspecified body region', 'Luka lecet / Cedera superfisial', 'Cedera', false],
            ['T14.1', 'Open wound of unspecified body region', 'Luka terbuka', 'Cedera', false],
            ['T30.0', 'Burn of unspecified body region, unspecified degree', 'Luka bakar ringan', 'Cedera', false],

            // Pemeriksaan Umum / Preventif
            ['R05', 'Cough', 'Batuk', 'Gejala Umum', false],
            ['R53', 'Malaise and fatigue', 'Lemas dan kelelahan', 'Gejala Umum', false],
            ['Z00.0', 'General medical examination', 'Pemeriksaan kesehatan umum (MCU)', 'Preventif', true],
            ['Z02.1', 'Examination for employment', 'Pemeriksaan kesehatan kerja', 'Preventif', false],
            ['Z09.8', 'Follow-up examination after other treatment', 'Kontrol ulang pasca terapi', 'Preventif', false],
            ['Z27.9', 'Need for immunization against unspecified infectious diseases', 'Imunisasi / Vaksinasi', 'Preventif', false],
        ];

        foreach ($codes as [$code, $nameEn, $nameId, $category, $isCommon]) {
            Icd10Code::updateOrCreate(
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
