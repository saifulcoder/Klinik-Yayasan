# PRD — Aplikasi Klinik Yayasan Pondok Pesantren
**Product Requirements Document (PRD)**
**Versi:** 1.0.0
**Tanggal:** 10 Maret 2026
**Status:** Draft
**Bahasa:** Indonesia

---

## Daftar Isi

1. [Ringkasan Eksekutif](#1-ringkasan-eksekutif)
2. [Latar Belakang & Konteks Bisnis](#2-latar-belakang--konteks-bisnis)
3. [Tujuan & Sasaran Produk](#3-tujuan--sasaran-produk)
4. [Stakeholder & Pengguna](#4-stakeholder--pengguna)
5. [Ruang Lingkup (Scope)](#5-ruang-lingkup-scope)
6. [Analisis Kebutuhan Bisnis (Business Requirements)](#6-analisis-kebutuhan-bisnis-business-requirements)
7. [Fitur & Modul Detail](#7-fitur--modul-detail)
8. [User Stories](#8-user-stories)
9. [User Flow](#9-user-flow)
10. [Desain Database (ERD Konseptual)](#10-desain-database-erd-konseptual)
11. [Arsitektur Sistem](#11-arsitektur-sistem)
12. [Spesifikasi UI/UX](#12-spesifikasi-uiux)
13. [Tech Stack & Struktur Direktori](#13-tech-stack--struktur-direktori)
14. [Non-Functional Requirements (NFR)](#14-non-functional-requirements-nfr)
15. [Keamanan & Akses Kontrol](#15-keamanan--akses-kontrol)
16. [Rencana Pengembangan (Roadmap)](#16-rencana-pengembangan-roadmap)
17. [Risiko & Mitigasi](#17-risiko--mitigasi)
18. [Glosarium](#18-glosarium)

---

## 1. Ringkasan Eksekutif

Aplikasi **KlinikYayasan** adalah sistem manajemen klinik berbasis web yang dirancang khusus untuk memenuhi kebutuhan operasional klinik di lingkungan Yayasan Pondok Pesantren. Sistem ini mengintegrasikan alur kerja dari 5 peran utama — Super Admin, Manajer/Yayasan, Admin, Dokter, dan Apoteker — dalam satu platform terpusat yang mencakup 3 lokasi klinik.

Sistem ini menangani pendaftaran pasien dari 3 kategori (Umum, Santri, Karyawan), pengelolaan rekam medis, pembuatan resep, manajemen stok obat per klinik, serta program Medical Check-Up (MCU) wajib semesteran bagi karyawan.

---

## 2. Latar Belakang & Konteks Bisnis

### 2.1 Kondisi Saat Ini (As-Is)
Yayasan Pondok Pesantren mengoperasikan **3 lokasi klinik** yang saat ini kemungkinan besar masih menggunakan proses manual (pencatatan kertas, spreadsheet, atau sistem yang belum terintegrasi). Hal ini menyebabkan:
- Data pasien terpisah-pisah antar klinik
- Tidak ada visibilitas stok obat secara real-time lintas klinik
- Tidak ada sistem pengingat untuk MCU karyawan
- Laporan untuk manajemen yayasan lambat dan tidak akurat

### 2.2 Kondisi yang Diharapkan (To-Be)
Seluruh proses operasional klinik didigitalisasi dalam satu platform web terpusat, dapat diakses dari 3 lokasi klinik, dengan data yang konsisten, audit trail yang lengkap, dan laporan yang dapat dihasilkan secara otomatis.

### 2.3 Profil Pasien
| Kategori | Deskripsi | Keistimewaan |
|---|---|---|
| **Umum** | Masyarakat umum dari luar pesantren | Berbayar standar |
| **Santri** | Pelajar/santri yang mondok di pesantren | Kemungkinan subsidi yayasan |
| **Karyawan** | Pegawai yayasan/pesantren | Hak MCU gratis 1x/semester |

---

## 3. Tujuan & Sasaran Produk

### 3.1 Tujuan Utama
1. **Digitalisasi operasional klinik** — menggantikan proses manual dengan sistem terintegrasi
2. **Integrasi 3 lokasi klinik** — satu database terpusat dengan akses per klinik
3. **Efisiensi alur pelayanan pasien** — dari pendaftaran hingga resep dalam satu sistem
4. **Manajemen stok obat yang akurat** — monitoring kadaluarsa, limit stok, dan visibilitas lintas klinik
5. **Kepatuhan program MCU karyawan** — tracking dan reminder otomatis setiap semester

### 3.2 Key Performance Indicators (KPI)
| KPI | Target |
|---|---|
| Waktu pendaftaran pasien | < 3 menit per pasien |
| Akurasi data stok obat | 99% (zero discrepancy) |
| Kepatuhan MCU karyawan | ≥ 90% per semester |
| Uptime sistem | ≥ 99.5% |
| Waktu respons halaman | < 2 detik |

---

## 4. Stakeholder & Pengguna

### 4.1 Peta Stakeholder

```
Yayasan Pesantren (Pemilik/Sponsor)
    └── Super Admin (IT/Manajemen Pusat)
    └── Manajer / Kepala Klinik (per lokasi atau pusat)
            └── Admin Klinik (per lokasi)
            └── Dokter (per lokasi)
            └── Apoteker / Farmasi (per lokasi)
                        └── Pasien (Umum / Santri / Karyawan) [tidak login]
```

### 4.2 Deskripsi Peran Pengguna

| Role | Deskripsi | Akses Lokasi |
|---|---|---|
| **Super Admin** | Administrator sistem penuh, kelola master data, user, dan konfigurasi global | Semua klinik |
| **Manajer / Yayasan** | Melihat laporan dan dashboard semua klinik, monitoring program MCU | Semua klinik (read) |
| **Admin Klinik** | Pendaftaran pasien, antrian, jadwal kunjungan | Klinik yang ditugaskan |
| **Dokter** | Diagnosa, catatan medis, pembuatan resep | Klinik yang ditugaskan |
| **Apoteker** | Manajemen stok obat, dispensing resep, monitoring kadaluarsa | Klinik yang ditugaskan |

### 4.3 Pasien (Non-Login)
Pasien tidak memiliki akun di sistem. Data pasien dikelola sepenuhnya oleh Admin.

---

## 5. Ruang Lingkup (Scope)

### 5.1 Dalam Scope (In-Scope)
- ✅ Autentikasi & otorisasi multi-role (RBAC)
- ✅ Manajemen master data (klinik, dokter, obat, kategori)
- ✅ Pendaftaran & manajemen data pasien (Umum, Santri, Karyawan)
- ✅ Sistem antrian kunjungan pasien per klinik
- ✅ Rekam medis & catatan dokter (SOAP)
- ✅ Pembuatan dan cetak resep obat (PDF)
- ✅ Manajemen stok obat per klinik (CRUD, kadaluarsa, limit stok)
- ✅ Monitoring stok lintas klinik (read-only untuk klinik lain)
- ✅ Program MCU karyawan (tracking, daftar yang belum MCU)
- ✅ Laporan & dashboard (statistik kunjungan, stok, MCU)
- ✅ Export laporan (PDF & Excel)
- ✅ Audit log aktivitas pengguna

### 5.2 Di Luar Scope (Out-of-Scope) — Fase 1
- ❌ Sistem billing / pembayaran online
- ❌ Aplikasi mobile native (iOS/Android)
- ❌ Integrasi dengan BPJS / asuransi eksternal
- ❌ Telemedicine / konsultasi online
- ❌ Sistem laboratorium terintegrasi (hanya input manual hasil lab)
- ❌ Notifikasi SMS / WhatsApp (hanya in-app)
- ❌ Login pasien / portal pasien

---

## 6. Analisis Kebutuhan Bisnis (Business Requirements)

### BR-001 — Multi-Klinik Terpusat
Sistem harus mendukung 3 lokasi klinik dalam satu database. Setiap pengguna terikat pada klinik tertentu, namun Super Admin dan Manajer dapat melihat data semua klinik.

### BR-002 — Kategori Pasien
Sistem harus membedakan 3 kategori pasien (Umum, Santri, Karyawan) dan menyimpan atribut khusus tiap kategori:
- **Santri:** NIS (Nomor Induk Santri), kelas/kamar, asal daerah
- **Karyawan:** NIK/NIP, jabatan, departemen, status MCU
- **Umum:** NIK KTP, alamat, nomor telepon

### BR-003 — Alur Kunjungan Pasien
Alur: `Pendaftaran Admin → Antrian → Dipanggil Dokter → Pemeriksaan & Resep → Selesai`

### BR-004 — Resep Langsung ke Pasien
Resep yang dibuat dokter langsung dapat dicetak dan diberikan ke pasien tanpa verifikasi apoteker. Stok obat **dikurangi otomatis** saat resep difinalisasi oleh dokter.

### BR-005 — Stok Obat Per Klinik
Setiap klinik mengelola stoknya sendiri. Apoteker dapat melihat stok klinik lain sebagai referensi (misalnya untuk koordinasi transfer stok darurat), tetapi hanya bisa mengubah stok kliniknya sendiri.

### BR-006 — Batas Stok (Limit Alert)
Setiap obat memiliki **batas minimum stok yang dapat dikonfigurasi secara individual** per obat per klinik. Sistem menampilkan peringatan ketika stok mencapai atau berada di bawah batas minimum.

### BR-007 — Monitoring Kadaluarsa Obat
Sistem menampilkan peringatan untuk obat yang akan kadaluarsa dalam **30 hari** (kuning) dan **7 hari** (merah), serta memblokir obat yang sudah kadaluarsa dari proses pembuatan resep.

### BR-008 — Program MCU Karyawan
Setiap semester (2x setahun), semua karyawan berhak mendapatkan MCU gratis. Sistem menghasilkan daftar karyawan yang **belum** melakukan MCU di semester berjalan. Admin yang melakukan follow-up dan penjadwalan.

### BR-009 — Laporan untuk Manajemen
Manajer dan Super Admin dapat mengakses dashboard ringkasan dan mengunduh laporan (PDF/Excel) yang mencakup: statistik kunjungan, penggunaan obat, stok saat ini, dan status MCU karyawan.

---

## 7. Fitur & Modul Detail

### 7.1 Modul Autentikasi & Profil (AUTH)

| Kode | Fitur | Deskripsi |
|---|---|---|
| AUTH-01 | Login | Form login email + password |
| AUTH-02 | Logout | Hapus session |
| AUTH-03 | Ganti Password | Pengguna dapat mengubah password sendiri |
| AUTH-04 | Profil Pengguna | Edit data profil (nama, foto, kontak) |
| AUTH-05 | Session Timeout | Auto logout setelah tidak aktif 30 menit |

### 7.2 Modul Master Data (MASTER) — Super Admin

| Kode | Fitur | Deskripsi |
|---|---|---|
| MASTER-01 | Kelola Klinik | CRUD data 3 klinik (nama, alamat, kontak) |
| MASTER-02 | Kelola Dokter | CRUD data dokter (profil, SIP, spesialisasi, penugasan klinik) |
| MASTER-03 | Kelola User | CRUD pengguna sistem dan penugasan role + klinik |
| MASTER-04 | Kelola Obat | CRUD data master obat (nama generik, bentuk, satuan, kelas) |
| MASTER-05 | Kelola Kategori Obat | CRUD kategori/golongan obat |
| MASTER-06 | Kelola Poli / Layanan | CRUD poli atau jenis layanan yang tersedia |
| MASTER-07 | Kelola Karyawan | CRUD data karyawan yayasan (untuk program MCU) |
| MASTER-08 | Konfigurasi Semester MCU | Set periode semester (tanggal mulai & akhir) |

### 7.3 Modul Pasien (PATIENT) — Admin

| Kode | Fitur | Deskripsi |
|---|---|---|
| PAT-01 | Registrasi Pasien Baru | Form pendaftaran lengkap dengan kategori (Umum/Santri/Karyawan) |
| PAT-02 | Pencarian Pasien | Cari berdasarkan nama, NIK, NIS, atau nomor rekam medis |
| PAT-03 | Edit Data Pasien | Perbarui data pasien yang sudah terdaftar |
| PAT-04 | Riwayat Kunjungan Pasien | Lihat semua riwayat kunjungan pasien |
| PAT-05 | Nomor Rekam Medis (RM) | Generate otomatis nomor RM unik |
| PAT-06 | Kartu Pasien (PDF) | Cetak kartu identitas pasien |

**Atribut Khusus Per Kategori:**

```
Pasien Umum:
  - Nama Lengkap, NIK KTP, Tanggal Lahir, Jenis Kelamin
  - Alamat, RT/RW, Kelurahan, Kecamatan, Kota
  - Nomor Telepon, Nomor Darurat
  - Golongan Darah, Alergi yang Diketahui

Pasien Santri (+ atribut tambahan):
  - NIS (Nomor Induk Santri)
  - Kelas / Tingkat
  - Kamar / Asrama
  - Asal Daerah / Kota Asal
  - Nomor Telepon Orang Tua / Wali

Pasien Karyawan (+ atribut tambahan):
  - NIK / NIP Karyawan
  - Jabatan
  - Departemen / Unit Kerja
  - Status MCU (sudah/belum di semester berjalan)
```

### 7.4 Modul Antrian & Kunjungan (VISIT) — Admin & Dokter

| Kode | Fitur | Deskripsi |
|---|---|---|
| VISIT-01 | Buat Kunjungan Baru | Admin mendaftarkan pasien untuk kunjungan hari ini (pilih klinik, poli, dokter) |
| VISIT-02 | Antrian Hari Ini | Tampilkan daftar antrian per klinik dan dokter, status real-time |
| VISIT-03 | Panggil Pasien | Dokter menandai pasien dipanggil / sedang diperiksa |
| VISIT-04 | Status Kunjungan | Antri → Dipanggil → Sedang Diperiksa → Selesai → Batal |
| VISIT-05 | Kunjungan MCU | Flag khusus kunjungan sebagai "MCU Karyawan" |

### 7.5 Modul Rekam Medis & Resep (MEDICAL) — Dokter

| Kode | Fitur | Deskripsi |
|---|---|---|
| MED-01 | SOAP Catatan Medis | Input: Subjective, Objective, Assessment, Plan |
| MED-02 | Vital Sign | Input: Tekanan darah, berat badan, tinggi badan, suhu, nadi, saturasi O2 |
| MED-03 | Diagnosis (ICD-10) | Pencarian dan input kode diagnosis ICD-10 |
| MED-04 | Buat Resep | Pilih obat, dosis, aturan pakai, jumlah; support multiple obat per resep |
| MED-05 | Cetak Resep (PDF) | Generate dan cetak resep dalam format PDF profesional |
| MED-06 | Rekam Medis Pasien | Lihat riwayat semua kunjungan dan rekam medis pasien |
| MED-07 | Catatan MCU | Form khusus MCU: vital sign, pemeriksaan fisik, hasil lab (input manual) |
| MED-08 | Riwayat Resep | Daftar semua resep yang pernah ditulis untuk pasien |

**Format Resep Cetak (PDF):**
```
[HEADER: Logo + Nama Klinik + Alamat + Telepon]
[Identitas Dokter: Nama, SIP, Spesialisasi]
[Tanggal Resep: ...]
[Identitas Pasien: Nama, Tgl Lahir, No RM, Kategori]
─────────────────────────────────────────────
R/ [Nama Obat] [Kekuatan/Bentuk]
   S [Aturan Pakai]               No. [Jumlah]

R/ [Nama Obat 2] ...
─────────────────────────────────────────────
[Catatan Dokter (opsional)]
[Tanda Tangan + Stempel Klinik]
```

### 7.6 Modul Farmasi & Stok Obat (PHARMACY) — Apoteker

| Kode | Fitur | Deskripsi |
|---|---|---|
| PHARM-01 | Daftar Stok Obat | Tabel stok obat klinik sendiri + filter kategori/status |
| PHARM-02 | Tambah Stok (Penerimaan) | Input penerimaan obat baru: batch, tanggal kadaluarsa, jumlah |
| PHARM-03 | Koreksi Stok | Penyesuaian stok manual dengan alasan (audit trail tersimpan) |
| PHARM-04 | Setting Batas Minimum | Set limit stok minimum per obat (nilai berbeda-beda) |
| PHARM-05 | Alert Stok Hampir Habis | Notifikasi in-app ketika stok ≤ batas minimum |
| PHARM-06 | Alert Kadaluarsa | Peringatan: ≤ 30 hari (kuning), ≤ 7 hari (merah), expired (blokir) |
| PHARM-07 | Lihat Stok Klinik Lain | Read-only view stok klinik lain sebagai referensi |
| PHARM-08 | Riwayat Mutasi Stok | Log semua perubahan stok (masuk, keluar resep, koreksi) |
| PHARM-09 | Laporan Stok | Export laporan stok (PDF / Excel) |

**Aturan Bisnis Stok:**
- Stok berkurang otomatis saat dokter **memfinalisasi** resep
- Obat kadaluarsa **diblokir keras** dari pemilihan saat membuat resep (validasi server-side)
- Sistem menggunakan metode **FEFO** (First Expired First Out) untuk pengeluaran stok
- Satu obat dapat memiliki beberapa batch dengan tanggal kadaluarsa berbeda

### 7.7 Modul MCU Karyawan (MCU)

| Kode | Fitur | Deskripsi |
|---|---|---|
| MCU-01 | Dashboard MCU Semester | Persentase karyawan yang sudah/belum MCU di semester berjalan |
| MCU-02 | Daftar Belum MCU | Tabel karyawan yang belum MCU, filter per departemen / klinik |
| MCU-03 | Jadwalkan MCU | Admin membuat jadwal kunjungan MCU untuk karyawan tertentu |
| MCU-04 | Rekam Hasil MCU | Dokter mengisi form hasil MCU saat kunjungan berlangsung |
| MCU-05 | Tandai MCU Selesai | Status karyawan berubah "Sudah MCU" setelah selesai diperiksa |
| MCU-06 | Laporan MCU | Export laporan MCU karyawan per semester (PDF/Excel) |
| MCU-07 | Reset Semester | Super Admin memulai semester baru, semua status MCU karyawan direset |

**Periode Semester:**
- Semester 1: Januari — Juni
- Semester 2: Juli — Desember
- Super Admin dapat mengkonfigurasi tanggal mulai dan akhir semester secara manual

**Item Pemeriksaan MCU (Wajib):**
- Tekanan darah sistolik & diastolik
- Berat badan, tinggi badan, BMI
- Denyut jantung & saturasi oksigen
- Pemeriksaan fisik umum oleh dokter (anamnesis)
- Hasil lab (input manual): gula darah, kolesterol
- Catatan kesimpulan umum dokter

### 7.8 Modul Dashboard & Laporan (REPORT)

**Dashboard per Role:**

| Role | Konten Dashboard |
|---|---|
| **Admin** | Jumlah antrian hari ini per status, pasien baru bulan ini, shortcut daftar pasien |
| **Dokter** | Antrian menunggu, jumlah pasien diperiksa hari ini, alert stok obat yang sering diresepkan |
| **Apoteker** | Alert stok kritis (merah), hampir habis (kuning), kadaluarsa mendekat, mutasi stok hari ini |
| **Manajer** | Total kunjungan semua klinik (grafik), komposisi pasien (pie chart), status MCU semester, perbandingan antar klinik |
| **Super Admin** | Semua di atas + jumlah user aktif + log aktivitas sistem |

**Laporan yang Dapat Diunduh:**

| Laporan | Format | Frekuensi |
|---|---|---|
| Laporan Kunjungan Harian | PDF | Harian |
| Rekap Kunjungan Bulanan | PDF + Excel | Bulanan |
| Laporan Penggunaan Obat | PDF + Excel | Bulanan |
| Laporan Stok Obat Saat Ini | PDF + Excel | On-demand |
| Laporan Obat Mendekati Kadaluarsa | PDF | On-demand |
| Laporan MCU Karyawan per Semester | PDF + Excel | Per Semester |
| Riwayat Kunjungan Pasien | PDF | Per Pasien |

---

## 8. User Stories

### Admin Klinik
```
AS-01: Sebagai Admin, saya ingin mendaftarkan pasien baru dengan form sesuai
       kategori (Umum/Santri/Karyawan), sehingga data tersimpan dan nomor
       rekam medis tergenerate otomatis.

AS-02: Sebagai Admin, saya ingin mencari pasien yang sudah terdaftar menggunakan
       nama atau nomor RM, sehingga pasien lama tidak perlu didaftarkan ulang.

AS-03: Sebagai Admin, saya ingin mendaftarkan pasien ke antrian kunjungan hari ini
       dengan memilih dokter dan poli, sehingga dokter mengetahui daftar pasien.

AS-04: Sebagai Admin, saya ingin melihat daftar karyawan yang belum MCU semester
       ini, sehingga saya bisa menghubungi dan menjadwalkan kunjungan MCU mereka.
```

### Dokter
```
DS-01: Sebagai Dokter, saya ingin melihat daftar antrian pasien yang menunggu
       di klinik saya secara real-time, sehingga saya tahu urutan pemeriksaan.

DS-02: Sebagai Dokter, saya ingin mengisi catatan SOAP dan vital sign secara
       digital, sehingga rekam medis tersimpan dan dapat diakses kembali kapanpun.

DS-03: Sebagai Dokter, saya ingin membuat resep dengan memilih obat yang tersedia
       di stok, mengisi dosis dan aturan pakai, sehingga resep bisa langsung
       dicetak dan diberikan ke pasien.

DS-04: Sebagai Dokter, saya ingin mendapat peringatan jika obat yang dipilih
       stoknya kritis atau akan kadaluarsa, sehingga bisa memilih alternatif.

DS-05: Sebagai Dokter, saya ingin mengisi form hasil MCU untuk karyawan yang
       berkunjung untuk MCU semesteran.
```

### Apoteker
```
APS-01: Sebagai Apoteker, saya ingin menambahkan penerimaan obat baru dengan
        mencatat nomor batch dan tanggal kadaluarsa, sehingga stok tercatat akurat.

APS-02: Sebagai Apoteker, saya ingin menetapkan batas minimum stok yang berbeda
        untuk setiap obat, sehingga sistem memberi peringatan yang tepat.

APS-03: Sebagai Apoteker, saya ingin melihat daftar obat yang akan kadaluarsa
        dalam 30 hari ke depan, sehingga saya bisa mengambil tindakan proaktif.

APS-04: Sebagai Apoteker, saya ingin melihat stok obat di klinik lain (read-only),
        sehingga bisa berkoordinasi jika ada kebutuhan transfer stok darurat.
```

### Manajer / Yayasan
```
MN-01: Sebagai Manajer, saya ingin melihat dashboard rekap kunjungan semua klinik
       dalam satu tampilan, sehingga dapat memantau kinerja layanan secara
       keseluruhan tanpa perlu ke setiap klinik.

MN-02: Sebagai Manajer, saya ingin melihat persentase karyawan yang sudah MCU
       per departemen, sehingga dapat melaporkan tingkat kepatuhan MCU ke pimpinan.

MN-03: Sebagai Manajer, saya ingin mengunduh laporan bulanan dalam format PDF
       atau Excel, sehingga dapat disertakan dalam laporan rutin yayasan.
```

### Super Admin
```
SA-01: Sebagai Super Admin, saya ingin mengelola data pengguna (tambah, edit,
       nonaktifkan) dan menugaskan mereka ke klinik dengan role yang sesuai.

SA-02: Sebagai Super Admin, saya ingin memulai periode semester MCU baru,
       sehingga sistem mereset status MCU semua karyawan untuk semester berikutnya.

SA-03: Sebagai Super Admin, saya ingin melihat audit log semua aktivitas pengguna
       di sistem, sehingga ada jejak akuntabilitas yang dapat diperiksa.
```

---

## 9. User Flow

### 9.1 Alur Kunjungan Pasien (Utama)

```
[ADMIN]                        [DOKTER]                   [SISTEM]
   |                               |                          |
   ▼                               |                          |
Pasien datang ke klinik            |                          |
   |                               |                          |
   ▼                               |                          |
Cari data pasien?                  |                          |
 ├─ Ditemukan → buat kunjungan     |                          |
 └─ Belum ada → daftar baru        |                          |
              └─ buat kunjungan    |                          |
   |                               |                          |
   ▼                               |                          |
Pasien masuk antrian ─────────────▶ Lihat antrian            |
                                    |                         |
                                    ▼                         |
                                 Panggil pasien               |
                                    |                         |
                                    ▼                         |
                                 Isi vital sign & SOAP        |
                                    |                         |
                                    ▼                         |
                                 Input diagnosis (ICD-10)     |
                                    |                         |
                                    ▼                         |
                                 Buat resep ─────────────────▶ Stok berkurang
                                    |                         | otomatis (FEFO)
                                    ▼                         |
                                 Finalisasi & cetak PDF       |
                                    |                         |
                                    ▼                         |
                                 Status kunjungan = Selesai   |
```

### 9.2 Alur MCU Karyawan

```
[SUPER ADMIN]      [ADMIN]               [DOKTER]         [SISTEM]
     |                 |                     |                |
     ▼                 |                     |                |
Set periode            |                     |                |
semester MCU           |                     |                |
     |                 ▼                     |                |
     |           Buka daftar                 |                |
     |           karyawan belum MCU ─────────┼───────────────▶
     |           (filter departemen)         |           Generate daftar
     |                 |                     |                |
     |                 ▼                     |                |
     |           Hubungi karyawan &          |                |
     |           jadwalkan kunjungan         |                |
     |                 |                     |                |
     |                 ▼                     |                |
     |           Daftarkan kunjungan         |                |
     |           (flag: MCU)                 |                |
     |                 |                     ▼                |
     |                 |               Periksa karyawan       |
     |                 |               isi form MCU           |
     |                 |                     |                |
     |                 |                     ▼                |
     |                 |               Finalisasi MCU ───────▶
     |                 |                                 Update status MCU
     |                 |                                 karyawan = Selesai
```

### 9.3 Alur Manajemen Stok Obat

```
[APOTEKER]
    |
    ▼
Terima obat baru dari supplier
    |
    ▼
Input penerimaan: obat, nomor batch, tanggal kadaluarsa, jumlah
    |
    ▼
Stok bertambah → Log mutasi "IN" tersimpan
    |
    ├── Sistem cek vs batas minimum:
    │     stok > limit → Normal
    │     stok ≤ limit → ⚠️ ALERT merah
    │
    └── Sistem cek tanggal kadaluarsa:
          > 30 hari  → Normal
          ≤ 30 hari  → 🟡 ALERT kuning
          ≤ 7 hari   → 🔴 ALERT merah
          Sudah expired → ⛔ BLOKIR dari resep

[Saat Dokter Finalisasi Resep:]
    |
    ▼
Sistem kurangi stok otomatis (FEFO: batch terlama dulu)
    |
    ▼
Log mutasi "OUT" tersimpan dengan referensi ID resep
```

---

## 10. Desain Database (ERD Konseptual)

### 10.1 Skema Tabel Utama

```sql
-- Klinik
clinics
  id, name, address, phone, email, is_active, created_at, updated_at

-- Users (semua role login)
users
  id, clinic_id* (FK), name, email, password, role (enum), is_active,
  avatar, phone, created_at, updated_at
  [role: super_admin | manager | admin | doctor | pharmacist]

-- Profil Dokter
doctors
  id, user_id* (FK), clinic_id* (FK), sip_number, specialization,
  schedule_days, created_at, updated_at

-- Pasien
patients
  id, medical_record_number (UNIQUE), name, nik, date_of_birth,
  gender, blood_type, allergies, phone, emergency_phone, address,
  rt, rw, kelurahan, kecamatan, city,
  patient_type (enum), created_at, updated_at
  [patient_type: umum | santri | karyawan]

-- Detail Santri
patient_santri_details
  id, patient_id* (FK), nis, class_level, dormitory_room,
  hometown, parent_phone

-- Detail Karyawan
patient_employee_details
  id, patient_id* (FK), employee_id, position, department, join_date

-- Kunjungan
visits
  id, clinic_id* (FK), patient_id* (FK), doctor_id* (FK),
  visit_date, queue_number, status (enum), visit_type (enum),
  chief_complaint, created_by* (FK → users), created_at, updated_at
  [status: waiting | called | in_progress | done | cancelled]
  [visit_type: regular | mcu]

-- Rekam Medis (SOAP)
medical_records
  id, visit_id* (FK), patient_id* (FK), doctor_id* (FK),
  subjective, objective, assessment, plan,
  icd10_code, icd10_description,
  blood_pressure_systolic, blood_pressure_diastolic,
  heart_rate, temperature, weight, height, oxygen_saturation,
  created_at, updated_at

-- Catatan MCU
mcu_records
  id, visit_id* (FK), patient_id* (FK), doctor_id* (FK),
  semester_id* (FK), physical_examination_notes,
  blood_pressure, heart_rate, weight, height, bmi,
  blood_sugar, cholesterol, vision_left, vision_right,
  hearing_notes, general_conclusion, created_at, updated_at

-- Periode Semester MCU
mcu_semesters
  id, name, start_date, end_date, is_active,
  created_by* (FK → users), created_at, updated_at

-- Status MCU per Karyawan per Semester
employee_mcu_status
  id, patient_id* (FK), semester_id* (FK), mcu_record_id (FK nullable),
  status (enum), scheduled_date, completed_date
  [status: pending | scheduled | completed]

-- Master Obat
medicines
  id, name, generic_name, category_id* (FK), form (enum),
  strength, unit, description, is_active, created_at, updated_at
  [form: tablet | kapsul | sirup | salep | injeksi | tetes | lainnya]

-- Kategori Obat
medicine_categories
  id, name, description, created_at, updated_at

-- Stok Obat per Klinik (per Batch)
medicine_stocks
  id, medicine_id* (FK), clinic_id* (FK),
  batch_number, expiry_date, quantity,
  minimum_stock_limit, created_at, updated_at

-- Resep
prescriptions
  id, visit_id* (FK), medical_record_id* (FK), doctor_id* (FK),
  patient_id* (FK), clinic_id* (FK),
  prescription_number (UNIQUE), notes,
  status (enum), created_at, updated_at
  [status: draft | finalized]

-- Item Resep
prescription_items
  id, prescription_id* (FK), medicine_id* (FK), medicine_stock_id* (FK),
  dosage, frequency, duration, quantity, instructions,
  created_at, updated_at

-- Mutasi Stok
stock_mutations
  id, medicine_stock_id* (FK), clinic_id* (FK), user_id* (FK),
  type (enum), quantity_change, quantity_before, quantity_after,
  reference_type, reference_id, notes, created_at
  [type: in | out | adjustment | expired_disposal]

-- Audit Log
audit_logs
  id, user_id* (FK), action, model_type, model_id,
  old_values (JSON), new_values (JSON),
  ip_address, user_agent, created_at
```

### 10.2 Indeks Database Penting

```sql
-- Pencarian pasien cepat
INDEX idx_patients_mrn   ON patients(medical_record_number)
INDEX idx_patients_nik   ON patients(nik)
INDEX idx_patients_name  ON patients(name)

-- Antrian harian per klinik
INDEX idx_visits_date_clinic ON visits(visit_date, clinic_id, status)

-- Monitoring stok
INDEX idx_stocks_medicine_clinic ON medicine_stocks(medicine_id, clinic_id)
INDEX idx_stocks_expiry          ON medicine_stocks(expiry_date)
INDEX idx_stocks_quantity        ON medicine_stocks(quantity)
```

---

## 11. Arsitektur Sistem

### 11.1 Gambaran Arsitektur Berlapis

```
┌─────────────────────────────────────────────────────────────┐
│                      CLIENT LAYER                           │
│               Browser (Vue 3 + Inertia.js)                 │
│        Pages / Components / Composables / Pinia Store       │
└────────────────────────┬────────────────────────────────────┘
                         │ HTTP (Inertia Protocol)
┌────────────────────────▼────────────────────────────────────┐
│                   LARAVEL 12 SERVER                         │
│                                                             │
│  ┌──────────────┐  ┌────────────────┐  ┌───────────────┐   │
│  │   Routes     │  │  Middleware    │  │   Policies    │   │
│  │  (web.php)   │  │  (Auth/Role/   │  │   (Gates)     │   │
│  │              │  │   Clinic)      │  │               │   │
│  └──────┬───────┘  └────────────────┘  └───────────────┘   │
│         │                                                    │
│  ┌──────▼──────────────────────────────────────────────┐   │
│  │                CONTROLLER LAYER                     │   │
│  │     (Terima Request → Validasi → Panggil Service)   │   │
│  └──────────────────────┬──────────────────────────────┘   │
│                         │                                    │
│  ┌──────────────────────▼──────────────────────────────┐   │
│  │                 SERVICE LAYER                       │   │
│  │            (Business Logic / Use Cases)             │   │
│  └──────────────────────┬──────────────────────────────┘   │
│                         │                                    │
│  ┌──────────────────────▼──────────────────────────────┐   │
│  │              REPOSITORY LAYER                       │   │
│  │          (Data Access / Eloquent ORM)               │   │
│  └──────────────────────┬──────────────────────────────┘   │
│                         │                                    │
└─────────────────────────┼───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                    DATABASE LAYER                           │
│                MySQL 8.0 (Terpusat)                        │
│          + Redis (Cache & Queue)                           │
└─────────────────────────────────────────────────────────────┘
```

### 11.2 Middleware Klinik

```php
// Middleware: EnsureClinicAccess.php
// Memastikan pengguna non-global hanya dapat akses data kliniknya

class EnsureClinicAccess {
    public function handle(Request $request, Closure $next) {
        $user = $request->user();
        if (!in_array($user->role, ['super_admin', 'manager'])) {
            // Inject clinic_id ke semua query melalui Global Scope
            app()->instance('current_clinic_id', $user->clinic_id);
        }
        return $next($request);
    }
}
```

### 11.3 Pola Service Layer

```php
// Contoh: PrescriptionService.php
// Menangani finalisasi resep + pengurangan stok secara atomic

class PrescriptionService {
    public function finalize(Prescription $prescription): void {
        DB::transaction(function () use ($prescription) {
            // 1. Validasi: semua obat tidak kadaluarsa
            foreach ($prescription->items as $item) {
                if ($item->medicineStock->isExpired()) {
                    throw new ExpiredMedicineException($item->medicine->name);
                }
            }

            // 2. Kurangi stok (FEFO)
            foreach ($prescription->items as $item) {
                $this->stockService->deduct(
                    medicineId: $item->medicine_id,
                    clinicId: $prescription->clinic_id,
                    quantity: $item->quantity,
                    reference: $prescription
                );
            }

            // 3. Update status resep
            $prescription->update(['status' => 'finalized']);

            // 4. Dispatch event (audit log, notifikasi)
            event(new PrescriptionFinalized($prescription));
        });
    }
}
```

---

## 12. Spesifikasi UI/UX

### 12.1 Prinsip Desain

| Prinsip | Implementasi |
|---|---|
| **Clarity** | Hierarchy visual jelas, informasi penting mudah ditemukan |
| **Efficiency** | Alur kerja singkat, form yang intuitif, shortcut keyboard |
| **Feedback** | Setiap aksi punya respons visual (loading spinner, toast, error) |
| **Mobile Friendly** | Responsive untuk tablet (digunakan di meja antrian klinik) |
| **Consistency** | Komponen UI konsisten di seluruh modul |

### 12.2 Color Scheme

```css
:root {
  /* Primary */
  --color-primary:        #1877F2;  /* Biru utama */
  --color-primary-dark:   #1558B0;  /* Hover state */
  --color-primary-light:  #EBF3FE;  /* Background highlight */

  /* Backgrounds */
  --color-bg-app:         #F8FAFC;  /* Latar aplikasi */
  --color-bg-card:        #FFFFFF;  /* Kartu dan form */
  --color-bg-sidebar:     #0F172A;  /* Sidebar gelap */

  /* Text */
  --color-text-primary:   #0F172A;
  --color-text-secondary: #64748B;
  --color-text-disabled:  #CBD5E1;
  --color-text-inverse:   #FFFFFF;

  /* Borders */
  --color-border:         rgba(226, 232, 240, 0.8);

  /* Semantic */
  --color-success:        #10B981;  /* Selesai, berhasil */
  --color-warning:        #F59E0B;  /* Peringatan */
  --color-danger:         #EF4444;  /* Kritis, error */
  --color-info:           #3B82F6;  /* Informasi */

  /* Glassmorphism */
  --glass-bg:             rgba(255, 255, 255, 0.7);
  --glass-blur:           blur(10px);
  --glass-border:         rgba(255, 255, 255, 0.3);
}
```

### 12.3 Layout Aplikasi

```
┌──────────────────────────────────────────────────────────────┐
│  TOPBAR: Logo | Nama Klinik Aktif | 🔔 Notif | Profil User  │
├────────────┬─────────────────────────────────────────────────┤
│            │                                                  │
│  SIDEBAR   │              MAIN CONTENT AREA                  │
│   240px    │                                                  │
│            │  ┌────────────────────────────────────────────┐ │
│ • Menu 1   │  │  Breadcrumb  |  Page Title  |  Actions     │ │
│ • Menu 2   │  ├────────────────────────────────────────────┤ │
│ • Menu 3   │  │                                            │ │
│ • Menu 4   │  │      Content Area                          │ │
│            │  │   (Table / Form / Dashboard / Modal)       │ │
│ ─────────  │  │                                            │ │
│ [v1.0.0]   │  └────────────────────────────────────────────┘ │
│ [Logout]   │                                                  │
└────────────┴─────────────────────────────────────────────────┘
```

### 12.4 Status Badge & Indikator Warna

**Status Antrian:**
```
● Menunggu   → bg-amber-100   text-amber-700  border-amber-300
● Dipanggil  → bg-blue-100    text-blue-700   border-blue-300
● Diperiksa  → bg-purple-100  text-purple-700 border-purple-300
● Selesai    → bg-green-100   text-green-700  border-green-300
● Dibatalkan → bg-red-100     text-red-700    border-red-300
```

**Alert Stok Obat:**
```
🟡 Stok ≤ batas minimum  → border-amber-400  bg-amber-50
🔴 Stok kritis (0)        → border-red-400    bg-red-50
🟡 Kadaluarsa ≤ 30 hari  → border-amber-400  bg-amber-50
🔴 Kadaluarsa ≤ 7 hari   → border-red-500    bg-red-50
⛔ Sudah kadaluarsa       → opacity-40 (disabled, tidak bisa dipilih)
```

**Status MCU Karyawan:**
```
✅ Sudah MCU    → bg-green-100  text-green-700
🕐 Dijadwalkan  → bg-blue-100   text-blue-700
❌ Belum MCU    → bg-red-100    text-red-700
```

### 12.5 Navigasi per Role

```
Super Admin:
  ├── 📊 Dashboard
  ├── 🏥 Master Data
  │   ├── Klinik
  │   ├── Dokter
  │   ├── Pengguna
  │   ├── Obat & Kategori
  │   └── Karyawan
  ├── 📋 Laporan (semua klinik)
  ├── 💊 MCU Karyawan
  ├── 📜 Audit Log
  └── ⚙️ Pengaturan (Semester MCU)

Manajer / Yayasan:
  ├── 📊 Dashboard (semua klinik)
  ├── 📋 Laporan
  └── 💊 MCU Karyawan

Admin Klinik:
  ├── 📊 Dashboard
  ├── 👤 Daftar Pasien
  ├── ➕ Pendaftaran Pasien
  ├── 🗓️ Antrian Hari Ini
  └── 💊 Jadwal MCU

Dokter:
  ├── 📊 Dashboard
  ├── 📋 Antrian Pasien
  ├── 📝 Rekam Medis & Resep
  └── 📚 Riwayat Pasien

Apoteker:
  ├── 📊 Dashboard
  ├── 💊 Stok Obat Klinik Ini
  ├── 👁️ Stok Klinik Lain
  ├── 📥 Penerimaan Obat
  └── 📋 Laporan Stok
```

---

## 13. Tech Stack & Struktur Direktori

### 13.1 Tech Stack

| Layer | Teknologi | Versi |
|---|---|---|
| **Backend Framework** | Laravel | 12.x |
| **Bahasa Backend** | PHP | 8.3+ |
| **Frontend Bridge** | Inertia.js | 2.x |
| **Frontend Framework** | Vue 3 | 3.5+ (Composition API) |
| **State Management** | Pinia | 2.x |
| **Styling** | Tailwind CSS | 4.x |
| **Komponen UI** | Headless UI Vue + PrimeVue | Latest |
| **Icons** | Lucide Vue Next | Latest |
| **Tabel** | TanStack Table (Vue) | Latest |
| **Chart** | Chart.js + vue-chartjs | Latest |
| **PDF** | Laravel DomPDF | Latest |
| **Excel** | Laravel Excel (Maatwebsite) | 3.x |
| **Database** | MySQL | 8.0+ |
| **Cache & Queue** | Redis | 7.x |
| **Auth** | Laravel Fortify + Sanctum | — |
| **Testing Backend** | PestPHP | 3.x |
| **Testing Frontend** | Vitest + Vue Testing Library | Latest |
| **Web Server** | Nginx | Latest Stable |
| **Build Tool** | Vite | 6.x |

### 13.2 Struktur Direktori Proyek

```
klinik-yayasan/
│
├── app/
│   ├── Console/Commands/
│   │   └── ResetMcuSemester.php        # Artisan command reset MCU
│   │
│   ├── Events/
│   │   ├── PrescriptionFinalized.php
│   │   └── StockAlertTriggered.php
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/
│   │   │   │   └── AuthenticatedSessionController.php
│   │   │   ├── Admin/
│   │   │   │   ├── PatientController.php
│   │   │   │   ├── VisitController.php
│   │   │   │   └── McuScheduleController.php
│   │   │   ├── Doctor/
│   │   │   │   ├── QueueController.php
│   │   │   │   ├── MedicalRecordController.php
│   │   │   │   └── PrescriptionController.php
│   │   │   ├── Pharmacist/
│   │   │   │   ├── StockController.php
│   │   │   │   ├── StockReceivingController.php
│   │   │   │   └── StockReportController.php
│   │   │   ├── Manager/
│   │   │   │   ├── DashboardController.php
│   │   │   │   └── ReportController.php
│   │   │   └── SuperAdmin/
│   │   │       ├── ClinicController.php
│   │   │       ├── UserController.php
│   │   │       ├── MedicineController.php
│   │   │       ├── EmployeeController.php
│   │   │       ├── McuSemesterController.php
│   │   │       └── AuditLogController.php
│   │   │
│   │   ├── Middleware/
│   │   │   ├── CheckRole.php
│   │   │   └── EnsureClinicAccess.php
│   │   │
│   │   └── Requests/
│   │       ├── Patient/StorePatientRequest.php
│   │       ├── Patient/UpdatePatientRequest.php
│   │       ├── Visit/StoreVisitRequest.php
│   │       ├── Prescription/StorePrescriptionRequest.php
│   │       └── Stock/StoreStockReceivingRequest.php
│   │
│   ├── Models/
│   │   ├── Clinic.php
│   │   ├── User.php
│   │   ├── Doctor.php
│   │   ├── Patient.php
│   │   ├── PatientSantriDetail.php
│   │   ├── PatientEmployeeDetail.php
│   │   ├── Visit.php
│   │   ├── MedicalRecord.php
│   │   ├── McuRecord.php
│   │   ├── McuSemester.php
│   │   ├── EmployeeMcuStatus.php
│   │   ├── Medicine.php
│   │   ├── MedicineCategory.php
│   │   ├── MedicineStock.php
│   │   ├── Prescription.php
│   │   ├── PrescriptionItem.php
│   │   ├── StockMutation.php
│   │   └── AuditLog.php
│   │
│   ├── Policies/
│   │   ├── PatientPolicy.php
│   │   ├── VisitPolicy.php
│   │   ├── MedicalRecordPolicy.php
│   │   └── MedicineStockPolicy.php
│   │
│   ├── Repositories/
│   │   ├── Contracts/
│   │   │   ├── PatientRepositoryInterface.php
│   │   │   └── StockRepositoryInterface.php
│   │   ├── PatientRepository.php
│   │   ├── VisitRepository.php
│   │   ├── MedicineStockRepository.php
│   │   └── McuRepository.php
│   │
│   └── Services/
│       ├── PatientService.php
│       ├── VisitService.php
│       ├── MedicalRecordService.php
│       ├── PrescriptionService.php      # Finalisasi resep + kurangi stok (atomic)
│       ├── StockService.php             # FEFO deduction, alert check
│       ├── McuService.php               # Status MCU, reset semester
│       └── ReportService.php            # Generate PDF & Excel
│
├── resources/
│   ├── js/
│   │   ├── app.js
│   │   ├── bootstrap.js
│   │   │
│   │   ├── Components/                  # Shared Reusable Components
│   │   │   ├── UI/
│   │   │   │   ├── AppButton.vue
│   │   │   │   ├── AppBadge.vue
│   │   │   │   ├── AppModal.vue
│   │   │   │   ├── AppTable.vue
│   │   │   │   ├── AppAlert.vue
│   │   │   │   ├── AppToast.vue
│   │   │   │   └── AppPagination.vue
│   │   │   └── Layout/
│   │   │       ├── AppLayout.vue
│   │   │       ├── AppSidebar.vue
│   │   │       ├── AppTopbar.vue
│   │   │       └── AppBreadcrumb.vue
│   │   │
│   │   ├── Pages/                       # Inertia Pages (1:1 dengan route)
│   │   │   ├── Auth/
│   │   │   │   └── Login.vue
│   │   │   ├── Dashboard/
│   │   │   │   └── Index.vue
│   │   │   ├── Admin/
│   │   │   │   ├── Patient/
│   │   │   │   │   ├── Index.vue        # Daftar + pencarian
│   │   │   │   │   ├── Create.vue       # Form daftar baru
│   │   │   │   │   ├── Edit.vue
│   │   │   │   │   └── Show.vue         # Riwayat kunjungan
│   │   │   │   ├── Visit/
│   │   │   │   │   ├── Index.vue        # Antrian hari ini
│   │   │   │   │   └── Create.vue       # Daftarkan kunjungan
│   │   │   │   └── Mcu/
│   │   │   │       └── Schedule.vue     # Jadwal MCU karyawan
│   │   │   ├── Doctor/
│   │   │   │   ├── Queue/
│   │   │   │   │   └── Index.vue        # Antrian pasien dokter
│   │   │   │   ├── MedicalRecord/
│   │   │   │   │   ├── Create.vue       # Form SOAP + vital sign
│   │   │   │   │   └── Show.vue
│   │   │   │   └── Prescription/
│   │   │   │       ├── Create.vue       # Form resep
│   │   │   │       └── Print.vue        # Template cetak PDF
│   │   │   ├── Pharmacist/
│   │   │   │   ├── Stock/
│   │   │   │   │   ├── Index.vue        # Stok klinik sendiri
│   │   │   │   │   ├── OtherClinics.vue # View stok klinik lain
│   │   │   │   │   └── Receiving.vue    # Input penerimaan obat
│   │   │   │   └── Report/
│   │   │   │       └── Index.vue
│   │   │   ├── Manager/
│   │   │   │   ├── Dashboard.vue
│   │   │   │   ├── Report/
│   │   │   │   │   └── Index.vue
│   │   │   │   └── Mcu/
│   │   │   │       └── Index.vue
│   │   │   └── SuperAdmin/
│   │   │       ├── Clinic/
│   │   │       ├── User/
│   │   │       ├── Medicine/
│   │   │       ├── Employee/
│   │   │       ├── McuSemester/
│   │   │       └── AuditLog/
│   │   │
│   │   ├── Composables/                 # Vue Composables (reusable logic)
│   │   │   ├── usePatient.js
│   │   │   ├── useVisitQueue.js
│   │   │   ├── usePrescription.js
│   │   │   ├── useStockAlert.js
│   │   │   └── useMcu.js
│   │   │
│   │   └── Stores/                      # Pinia Global State
│   │       ├── auth.js                  # User, role, clinic info
│   │       ├── notification.js          # Toast & in-app alerts
│   │       └── clinic.js                # Active clinic context
│   │
│   └── views/
│       ├── app.blade.php                # Inertia entry point
│       └── pdf/                         # Blade templates PDF
│           ├── prescription.blade.php
│           ├── patient-card.blade.php
│           ├── stock-report.blade.php
│           └── mcu-report.blade.php
│
├── database/
│   ├── migrations/
│   ├── seeders/
│   │   ├── DatabaseSeeder.php
│   │   ├── ClinicSeeder.php
│   │   ├── UserSeeder.php
│   │   ├── MedicineSeeder.php
│   │   └── McuSemesterSeeder.php
│   └── factories/
│
├── routes/
│   ├── web.php
│   └── auth.php
│
├── tests/
│   ├── Feature/
│   │   ├── Auth/LoginTest.php
│   │   ├── Patient/PatientRegistrationTest.php
│   │   ├── Prescription/PrescriptionFinalizeTest.php
│   │   └── Stock/StockDeductionTest.php
│   └── Unit/
│       ├── Services/PrescriptionServiceTest.php
│       └── Services/StockServiceTest.php
│
├── .env.example
├── composer.json
├── package.json
├── tailwind.config.js
└── vite.config.js
```

### 13.3 Contoh Composable — `useStockAlert.js`

```javascript
// resources/js/Composables/useStockAlert.js
import { computed } from 'vue'

export function useStockAlert(stock) {
  const daysUntilExpiry = computed(() => {
    const diff = new Date(stock.expiry_date) - new Date()
    return Math.ceil(diff / (1000 * 60 * 60 * 24))
  })

  const isExpired      = computed(() => daysUntilExpiry.value <= 0)
  const isCritical     = computed(() => daysUntilExpiry.value > 0 && daysUntilExpiry.value <= 7)
  const isExpiringSoon = computed(() => daysUntilExpiry.value > 7 && daysUntilExpiry.value <= 30)
  const isBelowLimit   = computed(() => stock.quantity <= stock.minimum_stock_limit)

  const rowClass = computed(() => {
    if (isExpired.value)      return 'opacity-40 bg-gray-50 cursor-not-allowed'
    if (isCritical.value)     return 'bg-red-50 border-l-4 border-red-500'
    if (isExpiringSoon.value) return 'bg-amber-50 border-l-4 border-amber-400'
    if (isBelowLimit.value)   return 'bg-red-50 border-l-4 border-red-400'
    return ''
  })

  const badgeLabel = computed(() => {
    if (isExpired.value)      return '⛔ Kadaluarsa'
    if (isCritical.value)     return '🔴 Segera Exp.'
    if (isExpiringSoon.value) return '🟡 Hampir Exp.'
    if (isBelowLimit.value)   return '🔴 Stok Kritis'
    return null
  })

  return { isExpired, isCritical, isExpiringSoon, isBelowLimit, rowClass, badgeLabel, daysUntilExpiry }
}
```

### 13.4 Konfigurasi Tailwind CSS 4.0

```javascript
// tailwind.config.js
export default {
  content: ['./resources/**/*.{vue,js,blade.php}'],
  theme: {
    extend: {
      colors: {
        primary: {
          DEFAULT: '#1877F2',
          dark:    '#1558B0',
          light:   '#EBF3FE',
        },
        sidebar: '#0F172A',
        surface: '#F8FAFC',
      },
      fontFamily: {
        sans: ['Inter', 'Plus Jakarta Sans', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        card:  '0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04)',
        modal: '0 20px 60px rgba(0,0,0,0.15)',
      },
    },
  },
}
```

---

## 14. Non-Functional Requirements (NFR)

### 14.1 Performa

| Metrik | Target |
|---|---|
| Waktu muat halaman (LCP) | < 2.5 detik |
| Time to First Byte (TTFB) | < 500ms |
| Waktu respons API | < 300ms (p95) |
| Concurrent users | ≥ 50 user simultan |
| Generate PDF | < 5 detik |
| Export Excel | < 10 detik (maks 10.000 baris) |

### 14.2 Skalabilitas

- Arsitektur mendukung penambahan klinik baru tanpa perubahan kode
- Database query dioptimalkan dengan indexing yang tepat
- Redis caching untuk data yang sering diakses (master obat, daftar dokter)
- Background job (Queue) untuk proses berat: generate laporan, export Excel

### 14.3 Ketersediaan (Availability)

| Metrik | Target |
|---|---|
| Uptime | ≥ 99.5% |
| Recovery Time Objective (RTO) | < 4 jam |
| Recovery Point Objective (RPO) | < 24 jam (backup harian) |

### 14.4 Reliabilitas

- Transaksi database (DB::transaction) untuk operasi kritis: finalisasi resep + pengurangan stok
- Validasi data berlapis: Vue (client-side) + Laravel Form Request (server-side)
- Database backup otomatis harian
- Logging semua error ke storage/logs (Laravel Log)

### 14.5 Usabilitas

- Onboarding admin baru: < 2 jam pelatihan dengan panduan singkat
- Pendaftaran pasien baru: < 3 menit
- Pembuatan resep: < 5 menit
- Responsif: desktop (1280px+) dan tablet (768px+)

---

## 15. Keamanan & Akses Kontrol

### 15.1 Autentikasi

- Login email + password dengan bcrypt (cost factor 12)
- Throttling login: maks 5 percobaan gagal → lockout 15 menit
- Session timeout otomatis: 30 menit tidak aktif
- CSRF protection aktif di semua form (Laravel default)

### 15.2 Matriks Akses RBAC

| Fitur | Super Admin | Manager | Admin | Dokter | Apoteker |
|---|---|---|---|---|---|
| Kelola Pengguna | ✅ CRUD | ❌ | ❌ | ❌ | ❌ |
| Kelola Klinik | ✅ CRUD | 👁️ | ❌ | ❌ | ❌ |
| Kelola Master Obat | ✅ CRUD | ❌ | ❌ | ❌ | ❌ |
| Kelola Karyawan | ✅ CRUD | 👁️ | 👁️ | ❌ | ❌ |
| Daftar / Edit Pasien | ✅ | ❌ | ✅ CRUD | ❌ | ❌ |
| Lihat Data Pasien | ✅ | 👁️ | ✅ | ✅ | ❌ |
| Buat Kunjungan / Antrian | ✅ | ❌ | ✅ | ❌ | ❌ |
| Rekam Medis & SOAP | ✅ | ❌ | ❌ | ✅ CRUD | ❌ |
| Buat & Finalisasi Resep | ✅ | ❌ | ❌ | ✅ | ❌ |
| Stok Klinik Sendiri | ✅ | ❌ | ❌ | 👁️ | ✅ CRUD |
| Lihat Stok Klinik Lain | ✅ | ✅ | ❌ | ❌ | 👁️ |
| Jadwal MCU | ✅ | ❌ | ✅ | ❌ | ❌ |
| Isi Form MCU | ✅ | ❌ | ❌ | ✅ | ❌ |
| Reset Semester MCU | ✅ | ❌ | ❌ | ❌ | ❌ |
| Dashboard Semua Klinik | ✅ | ✅ | ❌ | ❌ | ❌ |
| Laporan Semua Klinik | ✅ | ✅ | ❌ | ❌ | ❌ |
| Laporan Stok Klinik Sendiri | ✅ | ✅ | ❌ | ❌ | ✅ |
| Audit Log | ✅ | ❌ | ❌ | ❌ | ❌ |

### 15.3 Keamanan Data

- HTTPS wajib (SSL/TLS) di semua endpoint
- Data sensitif (NIK, rekam medis) tidak disimpan di cache
- SQL Injection: dicegah oleh Eloquent ORM + prepared statements
- XSS: dicegah oleh Vue template escaping
- Mass Assignment: dilindungi oleh `$fillable` / `$guarded` di setiap Model
- Audit log mencatat semua aksi CRUD dengan snapshot data sebelum & sesudah

---

## 16. Rencana Pengembangan (Roadmap)

### Phase 1 — Core System (MVP) — Estimasi: 10–12 Minggu

**Sprint 1–2 | Fondasi (Minggu 1–4)**
- [ ] Setup Laravel 12 + Inertia.js + Vue 3
- [ ] Skema database & migrasi lengkap
- [ ] Seeder data awal (3 klinik, user per role)
- [ ] Autentikasi (login, logout, session, RBAC middleware)
- [ ] Layout aplikasi (sidebar, topbar, breadcrumb, responsive)
- [ ] Modul Master Data (klinik, dokter, user, obat, kategori)

**Sprint 3–4 | Pasien & Kunjungan (Minggu 5–8)**
- [ ] Modul pendaftaran pasien (3 kategori dengan form dinamis)
- [ ] Pencarian pasien & nomor RM otomatis
- [ ] Sistem antrian & kunjungan harian
- [ ] Rekam medis SOAP + vital sign
- [ ] Pembuatan resep + cetak PDF

**Sprint 5–6 | Farmasi & MCU (Minggu 9–12)**
- [ ] Manajemen stok obat per klinik (penerimaan, koreksi, FEFO)
- [ ] Alert stok minimum & kadaluarsa (dashboard & badge)
- [ ] Pengurangan stok otomatis saat resep difinalisasi
- [ ] View stok klinik lain (read-only)
- [ ] Program MCU karyawan (tracking, jadwal, form hasil)
- [ ] Dashboard per role + laporan dasar (PDF & Excel)
- [ ] Audit log

### Phase 2 — Enhancement (Bulan 4–6)

- [ ] Notifikasi in-app real-time (Laravel Broadcasting + Echo + Pusher)
- [ ] Modul transfer stok antar klinik (dengan approval)
- [ ] Modul billing / kwitansi pembayaran (pasien umum)
- [ ] Laporan analitik lanjutan (tren penyakit, top 10 obat)
- [ ] Import data pasien / karyawan via Excel
- [ ] Backup manual oleh admin

### Phase 3 — Advanced (Bulan 7+)

- [ ] Notifikasi WhatsApp untuk reminder jadwal MCU
- [ ] Modul laboratorium terintegrasi
- [ ] Progressive Web App (PWA) — offline capability
- [ ] Integrasi BPJS (jika dibutuhkan)

---

## 17. Risiko & Mitigasi

| Risiko | Dampak | Probabilitas | Mitigasi |
|---|---|---|---|
| Data pasien lama tidak lengkap | Tinggi | Sedang | Sediakan fitur import Excel + validasi manual saat migrasi |
| Resistensi pengguna terhadap sistem baru | Tinggi | Tinggi | Pelatihan per role + panduan singkat + pendampingan 2 minggu pertama |
| Stok tidak sinkron karena input manual salah | Tinggi | Sedang | Koreksi stok dengan alasan wajib + audit trail + notifikasi ke apoteker |
| Performa lambat saat antrian panjang | Sedang | Rendah | Redis cache + query optimization + indeks database yang tepat |
| Data hilang akibat server bermasalah | Tinggi | Rendah | Backup otomatis harian + monitoring server |
| Obat kadaluarsa masih bisa diresepkan | Tinggi | Sangat Rendah | Blokir keras server-side + disabled di UI + validasi saat simpan |
| Scope creep (fitur bertambah tidak terencana) | Sedang | Tinggi | Change request harus melalui approval PRD revision + roadmap yang jelas |

---

## 18. Glosarium

| Istilah | Definisi |
|---|---|
| **SOAP** | Metode pencatatan rekam medis: Subjective (keluhan pasien), Objective (hasil pemeriksaan), Assessment (diagnosis), Plan (rencana tindakan) |
| **ICD-10** | International Classification of Diseases edisi ke-10. Standar internasional kode diagnosis penyakit |
| **FEFO** | First Expired First Out. Metode pengeluaran stok: batch dengan tanggal kadaluarsa paling dekat dikeluarkan terlebih dahulu |
| **MCU** | Medical Check-Up. Pemeriksaan kesehatan rutin menyeluruh yang diwajibkan 1x per semester bagi karyawan |
| **RBAC** | Role-Based Access Control. Sistem hak akses berdasarkan peran pengguna |
| **NIS** | Nomor Induk Santri. Identitas unik santri di lingkungan pesantren |
| **SIP** | Surat Izin Praktik. Dokumen resmi yang mengizinkan dokter untuk berpraktik |
| **RM** | Rekam Medis. Nomor identitas unik catatan medis pasien yang digenerate sistem |
| **Inertia.js** | Library yang menghubungkan Laravel (server-side) dengan Vue 3 (client-side) tanpa memerlukan API REST terpisah |
| **Pinia** | Library state management resmi untuk Vue 3, pengganti Vuex |
| **Composable** | Fungsi reusable di Vue 3 (Composition API) yang mengenkapsulasi logika reaktif — setara Custom Hook di React |
| **Glassmorphism** | Tren desain UI yang menampilkan elemen semi-transparan dengan efek blur latar belakang |
| **FEFO** | First Expired First Out — metode manajemen stok obat di mana batch dengan tanggal kadaluarsa paling dekat diprioritaskan untuk dikeluarkan |
| **Batch** | Kelompok obat dari satu kali produksi yang memiliki nomor lot dan tanggal kadaluarsa yang sama |

---

*Dokumen ini adalah living document dan akan diperbarui seiring perkembangan dan persetujuan stakeholder.*
*Versi selanjutnya akan menyertakan wireframe interaktif dan spesifikasi API endpoint lengkap.*

---
**Dibuat oleh:** Tim Analisis & Pengembangan  
**Direview oleh:** Stakeholder Yayasan Pondok Pesantren  
**Terakhir diperbarui:** 10 Maret 2026
