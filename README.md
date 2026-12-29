<div align="center">

<p align="center">
  <img src="docs/logo.svg" alt="KlinikYayasan Logo" width="112" height="112" />
</p>

# KlinikYayasan

### Aplikasi Manajemen Klinik Yayasan

Sistem informasi klinik **open source** berbasis web yang dirancang untuk mengelola banyak cabang klinik yayasan secara terintegrasi — mulai dari **pendaftaran periksa mandiri online**, antrean harian, **RME lengkap** (SOAP, TTV/RR/GCS/IMT, ICD-10 & ICD-9-CM), farmasi & stok per batch, **dashboard analitik multi-role**, rekapan **MCU Karyawan**, hingga integrasi **SATUSEHAT** dan **BPJS Kesehatan PCare**.

![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3.x-4FC08D?style=flat-square&logo=vue.js&logoColor=white)
![Inertia.js v2](https://img.shields.io/badge/Inertia.js-v2-9553E9?style=flat-square)
![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=flat-square&logo=docker&logoColor=white)
![License: Apache-2.0](https://img.shields.io/badge/License-Apache_2.0-135D4D?style=flat-square)

<br />

<p align="center">
  <a href="#31-integrasi-satusehat-fhir-r4--bpjs-kesehatan-pcare-fktp">
    <img src="docs/logos/satusehat.svg" alt="SATUSEHAT Kemenkes RI — FHIR R4 Ready" height="52" />
  </a>
  &nbsp;&nbsp;
  <a href="#31-integrasi-satusehat-fhir-r4--bpjs-kesehatan-pcare-fktp">
    <img src="docs/logos/bpjs-pcare.svg" alt="BPJS Kesehatan PCare — FKTP API v4 Ready" height="52" />
  </a>
</p>

[![Dukung via Saweria](https://img.shields.io/badge/Saweria-Dukung_Proyek-FAAD14?style=flat-square&logo=ko-fi&logoColor=16201D)](https://saweria.co/saifulcoder)
[![Buy Me a Coffee](https://img.shields.io/badge/Buy_Me_a_Coffee-saifulcoder-FFDD00?style=flat-square&logo=buymeacoffee&logoColor=000000)](https://www.buymeacoffee.com/saifulcoder)

[Cuplikan Tampilan](#-cuplikan-tampilan) · [Fitur Utama](#-fitur-utama) · [Hak Akses](#-ringkasan-hak-akses-rbac) · [Instalasi](#-instalasi-cepat) · [Akun Demo](#-akun-demo-seeder) · [Dukungan](#-dukung-pengembangan) · [Developer](#-developer)

</div>

---

## Tentang Aplikasi

**KlinikYayasan** membantu yayasan, lembaga pendidikan, dan organisasi dengan banyak lokasi klinik menyatukan operasional layanan kesehatan dalam satu platform modern. Aplikasi ini menggunakan antarmuka bertema **Apothecary Clinical Editorial** yang bersih, nyaman dibaca, responsif di perangkat seluler maupun desktop, serta mendukung **bukti antrean siap cetak**.

---

## Cuplikan Tampilan

| Portal Publik & Pendaftaran Mandiri | Dashboard Analitik & Operasional |
| :---: | :---: |
| ![Portal Publik dan Pendaftaran Mandiri](docs/screenshots/00-landing.png) | ![Dashboard Analitik dan Operasional](docs/screenshots/03-dashboard-admin.png) |
| **Rekapan MCU Karyawan per Semester** | **Rekam Medis SOAP & Resep Dokter** |
| ![Rekapan MCU Karyawan](docs/screenshots/07-mcu.png) | ![Rekam Medis SOAP](docs/screenshots/09-medical-records.png) |

Lihat panduan visual lengkap di [Panduan Pengguna (`docs/panduan.md`)](docs/panduan.md).

---

## Fitur Utama

### 1. Portal Publik & Pendaftaran Periksa Online (`/`)
- **Landing page informatif** yang menampilkan layanan unggulan, cabang klinik aktif, serta jadwal dokter praktik.
- **Pendaftaran mandiri pasien Baru & Lama** (kategori Umum, Santri, dan Karyawan) langsung dari browser tanpa login.
- **Pencarian Pasien Lama fleksibel** menggunakan **No. Rekam Medis**, **NIK**, atau **Nomor WhatsApp** — lengkap dengan normalisasi format otomatis (`08...`, `628...`, `+62 8...`, spasi/strip) serta dukungan pemilihan kandidat bila satu nomor WhatsApp dipakai bersama.
- **Pencegahan antrean ganda** otomatis untuk pasien yang masih memiliki antrean aktif di klinik dan tanggal yang sama.
- **Papan Antrean Live** per cabang klinik (tanpa mengekspos data pribadi pasien) dengan tombol pembaruan real-time.
- **Tiket / Bukti Antrean siap cetak** (`@media print`) lengkap dengan nomor antrean, No. RM, dokter tujuan, dan waktu registrasi.

### 2. Dashboard Analitik Multi-Role (`/dashboard`)
- **Grafik Tren 14 Hari Terakhir** (`Chart.js`) dengan perbandingan persentase vs 14 hari sebelumnya (tren kunjungan untuk staf medis/manajemen, tren resep untuk apoteker).
- **Komposisi Pasien** (Umum, Santri, Karyawan) dan **Progres MCU Karyawan Semester Aktif** dalam grafik batang tersegmentasi.
- **Perbandingan Cabang Klinik** (khusus Super Admin & Manager) untuk memantau kunjungan hari ini, antrean menunggu, kunjungan bulan ini, resep draft, dan stok kritis seluruh cabang tanpa pindah klinik.
- **Widget Operasional Live**: Antrean Hari Ini terbaru, Top 5 Diagnosis ICD-10 (30 hari terakhir), Resep Menunggu Diproses, Top 5 Obat Diresepkan (Apoteker), serta Ringkasan & Tabel Stok Kritis.
- **Notifikasi Kontekstual**: chip jumlah resep draft menunggu pada header serta pengingat kontrol ulang pasien hari ini untuk dokter.

### 3. Pelayanan Medis & Rekam Medis Elektronik (RME)
- **Antrean Harian** dengan alur status lengkap (`waiting`, `called`, `in_progress`, `done`, `cancelled`).
- **Rekam Medis Elektronik (RME) Terstruktur (SOAP)** mencakup keluhan, alergi kunjungan, pemeriksaan objektif/fisik, tanda vital lengkap (**TD, Nadi, RR, Suhu, SpO2, BB, TB**), **IMT otomatis** (klasifikasi Kemenkes RI), **Kesadaran & GCS (`E+V+M`)**, diagnosis utama & sekunder dengan **autocomplete ICD-10**, tindakan medis dengan **autocomplete ICD-9-CM**, status pulang, serta pengingat kontrol ulang.
- **Pengingat Kontrol Pasien Hari Ini** langsung tampil pada dashboard dokter.

### 3.1 Integrasi SATUSEHAT (FHIR R4) & BPJS Kesehatan PCare (FKTP)
- **SATUSEHAT (`/integrations/satusehat`)**: kredensial per cabang terenkripsi, mode **Mock/Sandbox Simulator** maupun **Staging/Production Kemenkes**, lookup **IHS Number** pasien & dokter via NIK 16 digit, pengiriman bundle FHIR R4 (`Encounter`, `Condition` ICD-10, `Observation` TTV LOINC, `Procedure` ICD-9-CM), log request/response JSON, serta opsi auto-sync saat simpan RME.
- **BPJS PCare (`/integrations/pcare`)**: kredensial per cabang terenkripsi, signature **HMAC-SHA256** + dekripsi **AES-256-CBC & LZ-String**, mode **Mock/Sandbox Simulator** maupun **Dev/Production BPJS**, cek kepesertaan BPJS (`No. Kartu` 13 digit / `NIK` 16 digit), mapping kode dokter (`kdDokter`), bridging `POST /pendaftaran` & `POST /kunjungan` lengkap, log JSON, serta opsi auto-bridging saat simpan RME.

### 4. Manajemen Pasien & Import Excel
- Data terpisah dan terstruktur untuk **Pasien Umum**, **Data Santri** (NIS, kelas, sekolah, kamar asrama, HP orang tua), dan **Data Karyawan** (ID karyawan, jabatan, departemen, tanggal bergabung).
- Pencarian cepat, filter, serta **Import Pasien massal via Excel** lengkap dengan template unduhan otomatis.

### 5. Farmasi & Inventaris Multi-Klinik
- Alur terintegrasi dari **Resep Obat Dokter (`draft`)** hingga **Dispensing Apotek (`finalized`)** yang otomatis memotong stok batch dan mencatat mutasi keluar.
- Manajemen **Stok per Batch** lengkap dengan peringatan **stok tipis**, **hampir kedaluwarsa**, dan **sudah kedaluwarsa**.
- **Pemantauan Stok Antar Klinik**, log **Penerimaan Obat**, **Riwayat Mutasi** (`in`, `out`, `adjustment`, `expired_disposal`), **Laporan Stok**, dan **Export Excel**.

### 6. Rekapan & Monitoring MCU Karyawan (`/mcu`)
- **4 Kartu KPI Interaktif** per semester: Total Karyawan, Sudah MCU (dengan progress bar persentase), Belum MCU, dan Perlu Tindak Lanjut.
- **Ringkasan Hasil Pemeriksaan** berupa grafik batang tersegmentasi & chip filter (`Fit`, `Fit dengan Catatan`, `Unfit Sementara`, `Unfit`, `Belum MCU`).
- **Panel Cepat "Belum Melakukan MCU"** agar tim admin/dokter langsung melihat siapa saja yang belum diperiksa dan dapat mencatat hasil MCU hanya dengan satu klik.
- Filter berdasarkan **Semester**, **Status**, **Departemen**, dan pencarian nama/No. RM/jabatan.
- **Riwayat MCU lintas semester**, parameter laboratorium (`GDS`, `Asam Urat`, `Kolesterol`), serta **Export Excel**.

### 7. Multi-Klinik, Laporan & Keamanan
- Dukungan **multi-cabang klinik** dengan pemilih cabang aktif di topbar maupun modal wajib saat login.
- **Laporan Analitik 30 Hari**: tren kunjungan, 10 diagnosis ICD-10 terbanyak, obat paling sering diresepkan, dan distribusi kategori pasien.
- **Audit Log** lengkap mencatat aktivitas `login`, `create`, `update`, dan `delete` beserta user, modul, nilai sebelum/sesudah, dan IP address.
- **Rate-limiting** pada seluruh endpoint publik serta proteksi `serializable_classes => false` bawaan Laravel 13.

---

## Ringkasan Hak Akses (RBAC)

| Modul / Fitur | Super Admin | Manager | Admin | Dokter | Apoteker |
| --- | :---: | :---: | :---: | :---: | :---: |
| Master Klinik, Dokter, Pengguna | CRUD | Read / CRUD | - | - | - |
| Antrean & Kunjungan | CRUD | Read | CRUD | Update | - |
| Rekam Medis (SOAP & ICD-10) | Full | - | - | CRUD | - |
| Data Pasien (Umum / Santri / Karyawan) | CRUD | Read | CRUD | Read | - |
| Import Pasien Excel | Yes | - | Yes | - | - |
| Resep Obat & Dispensing | Full | - | Full | Draft | Finalize |
| Stok Obat, Mutasi & Export | Full | Read | Full | Read | CRUD |
| Stok Klinik Lain & Penerimaan | Full | - | - | - | Yes |
| Rekapan & Catat MCU Karyawan | Full | Read | Full | Full | - |
| Laporan Analitik | Yes | Yes | Yes | Yes | Stok |
| Audit Log | Yes | - | - | - | - |

---

## Tech Stack

| Layer | Teknologi |
| --- | --- |
| **Backend** | Laravel 13 (`13.49.x`), PHP `^8.3` |
| **Frontend** | Vue 3, Inertia.js v2, Pinia, Lucide Icons, Chart.js |
| **Styling** | Tailwind CSS v4 (`@tailwindcss/vite`), Fraunces, DM Sans, JetBrains Mono |
| **Build Tool** | Vite 7 |
| **Database** | MySQL / MariaDB (SQLite `:memory:` untuk testing) |
| **Excel & Route** | Maatwebsite Excel `^3.1`, Tightenco Ziggy `^2.6` |
| **Testing** | PHPUnit 12, Collision 8 |

---

## Instalasi Cepat

### Instalasi dengan Docker (Rekomendasi Cepat)

```bash
# 1. Clone repository
git clone https://github.com/saifulcoder/Klinik-Yayasan.git
cd Klinik-Yayasan

# 2. (Opsional) Salin dan sesuaikan environment Docker
cp .env.docker.example .env.docker

# 3. Build dan jalankan aplikasi + MySQL 8.0
docker compose up -d --build
```

Buka **`http://localhost:8080`** — migrasi database, *storage link*, pembuatan `APP_KEY`, dan pengisian data demo (`SEED_ON_EMPTY=true`) berjalan otomatis saat container pertama kali menyala.

Perintah berguna:

```bash
# Lihat log aplikasi
docker compose logs -f app

# Reset database & isi ulang data demo
docker compose exec app php artisan migrate:fresh --seed --force

# Jalankan migrasi manual
docker compose exec app php artisan migrate --force

# Hentikan container (tambahkan -v untuk menghapus volume database)
docker compose down
```

### Instalasi Manual (Lokal / Laragon)

```bash
# 1. Clone repository
git clone https://github.com/saifulcoder/Klinik-Yayasan.git
cd Klinik-Yayasan

# 2. Install dependensi PHP & JavaScript
composer install
npm install

# 3. Siapkan environment & application key
cp .env.example .env
php artisan key:generate

# 4. Atur koneksi database di .env, lalu jalankan migrasi & data dummy lengkap
php artisan migrate:fresh --seed

# 5. Build aset frontend
npm run build

# 6. Jalankan aplikasi (mode development: server, queue, log, vite)
npm run dev
```

> **Catatan Deployment Subdirectory:** jika aplikasi dipasang di dalam subfolder (contoh: `https://domain.com/klinik`), atur variabel `VITE_BASE_URL=/klinik/public/build/` sebelum menjalankan `npm run build`.
>
> **Catatan PHP 8.5:** jika menggunakan `maatwebsite/excel ^3.1`, disarankan memakai **PHP 8.3 atau PHP 8.4** dengan ekstensi `gd` dan `zip` aktif karena batas kompatibilitas `phpoffice/phpspreadsheet 1.30.x` (`<8.5.0`).

---

## Akun Demo (Seeder)

> Seluruh akun demo menggunakan password: **`password`**

### Akses Global (Semua Cabang)

| Role | Nama | Email |
| --- | --- | --- |
| Super Admin | Super Admin | `superadmin@example.com` |
| Manager | H. Ahmad Fauzan | `manager@example.com` |

### Per Cabang Klinik

| Cabang | Admin | Dokter | Apoteker |
| --- | --- | --- | --- |
| **Klinik Utama Pusat** | `admin.klinik1@example.com` | `dokter.klinik1@example.com`, `dokter2.klinik1@example.com` | `apoteker.klinik1@example.com` |
| **Klinik Cabang Putra** | `admin.klinik2@example.com` | `dokter.klinik2@example.com` | `apoteker.klinik2@example.com` |
| **Klinik Cabang Putri** | `admin.klinik3@example.com` | `dokter.klinik3@example.com` | `apoteker.klinik3@example.com` |

### Ringkasan Data Dummy (`migrate:fresh --seed`)
- **3** cabang klinik, **12** pengguna (5 role), **4** dokter aktif
- **36** pasien (**12** Umum, **12** Santri lengkap, **12** Karyawan lengkap)
- **12** kategori obat, **18** obat aktif, **56** batch stok (normal, menipis, hampir kedaluwarsa, & kedaluwarsa), **188** mutasi stok
- **132** kunjungan (antrean hari ini semua status + riwayat 28 hari + kunjungan MCU), **63** rekam medis SOAP & ICD-10, **63** resep (`draft` & `finalized`), **139** item resep
- **2** semester MCU tahun berjalan, **57** catatan hasil MCU lintas klinik & status (+ karyawan yang belum MCU)
- **24** entri audit log selama 14 hari terakhir

> Contoh pencarian **Pasien Lama** di halaman utama (`/`): gunakan No. RM `RM-UMM-0001` atau Nomor WA `081201001001` / `+62 812-0100-1001`.

---

## Pengujian Otomatis

```bash
php artisan test
```

Suite pengujian mencakup (`18 passed`, `302 assertions`):
- Landing page publik, pendaftaran pasien baru & lama, pencegahan antrean ganda (`PublicRegistrationTest`)
- Pencarian pasien lama via No. RM, NIK, & Nomor WhatsApp (termasuk format `+62`/spasi/strip dan nomor bersama)
- Keamanan respons `/cek-antrean` tanpa kebocoran PII
- Rekapan global & filter halaman `/mcu` (status, departemen, daftar belum MCU) (`McuIndexTest`)
- Payload statistik & widget dashboard untuk seluruh 5 role termasuk skenario `active_clinic_id = null` (`DashboardStatsTest`)
- RME lengkap: autocomplete ICD-10/ICD-9-CM, perhitungan otomatis IMT & GCS, validasi, dan audit log (`RmeMedicalRecordTest`)
- Integrasi SATUSEHAT (enkripsi kredensial, mode Mock & Staging FHIR R4, auto-sync RME) (`SatusehatIntegrationTest`)
- Integrasi BPJS PCare (round-trip LZ-String + AES-256-CBC, mode Mock & Dev terenkripsi, lookup peserta, bridging pendaftaran & kunjungan) (`PcareIntegrationTest`)
- Proteksi autentikasi rute `/dashboard`

---

## Kontribusi

Kontribusi sangat terbuka! Silakan buat *fork* repository ini, buat branch fitur baru, pastikan `npm run build` dan `php artisan test` lulus, lalu ajukan *Pull Request*.

---

## Dukung Pengembangan

Jika **KlinikYayasan** bermanfaat untuk yayasan, klinik, atau proyek Anda, dukungan Anda membantu menjaga pengembangan fitur, pembaruan keamanan, dan dokumentasi open source ini tetap berkelanjutan:

- **Saweria:** [https://saweria.co/saifulcoder](https://saweria.co/saifulcoder)
- **Buy Me a Coffee:** [https://www.buymeacoffee.com/saifulcoder](https://www.buymeacoffee.com/saifulcoder)

<p>
  <a href="https://saweria.co/saifulcoder"><img src="https://img.shields.io/badge/Dukung_di_Saweria-FAAD14?style=for-the-badge&logo=ko-fi&logoColor=16201D" alt="Dukung di Saweria" /></a>
  <a href="https://www.buymeacoffee.com/saifulcoder"><img src="https://img.shields.io/badge/Buy_Me_a_Coffee-FFDD00?style=for-the-badge&logo=buymeacoffee&logoColor=000000" alt="Buy Me a Coffee" /></a>
</p>

---

## Developer

- **Nama:** Saiful Anwar
- **Email:** [saiful.coder@gmail.com](mailto:saiful.coder@gmail.com)
- **WhatsApp:** [085647166877](https://wa.me/6285647166877)

---

## License

Proyek ini dirilis dengan **Apache License 2.0**. Silakan baca file [LICENSE](LICENSE) untuk informasi hak cipta dan ketentuan distribusi lengkap.
