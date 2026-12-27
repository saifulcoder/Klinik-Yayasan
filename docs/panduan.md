# Panduan Pengguna Awam Aplikasi KlinikYayasan

Dokumen ini dibuat untuk membantu orang awam memahami fungsi aplikasi tanpa harus membaca kode program. Bahasa yang dipakai sengaja dibuat sederhana, fokus pada apa yang dikerjakan aplikasi dalam kegiatan klinik sehari-hari.

## 1. Aplikasi Ini Untuk Apa?

**KlinikYayasan** adalah aplikasi web untuk membantu operasional klinik pesantren atau yayasan dalam satu tempat. Aplikasi ini dipakai untuk:

- mencatat data pasien umum, santri, dan karyawan;
- mendaftarkan pasien ke antrean berobat;
- membantu dokter mengisi hasil pemeriksaan dan rekam medis;
- memantau stok obat dan resep;
- mencatat hasil MCU karyawan;
- melihat ringkasan laporan klinik.

Singkatnya, aplikasi ini membantu alur pelayanan dari **pasien datang**, **diperiksa**, **diberi obat**, sampai **data kunjungan tersimpan rapi**.

## 2. Siapa Yang Biasanya Menggunakan?

| Peran | Tugas Utama |
| --- | --- |
| Admin Klinik | Mendaftarkan pasien, membuat antrean, melihat data harian klinik |
| Dokter | Melihat antrean pasien, mengisi rekam medis, menuliskan rencana terapi |
| Petugas Farmasi / Apotek | Melihat resep, mengelola stok obat, memantau obat yang menipis atau kedaluwarsa |
| Manajer / Pimpinan | Memantau laporan, statistik kunjungan, dan kondisi layanan |
| Super Admin | Mengatur data utama seperti klinik, pengguna, dokter, obat, dan audit log |

Catatan:
Menu yang terlihat bisa berbeda tergantung akun yang dipakai. Jadi jika layar Anda tidak persis sama, biasanya itu karena hak aksesnya berbeda.

### 2.1 Matriks Hak Akses (RBAC)

Berikut adalah detail hak akses yang dimiliki oleh masing-masing peran di dalam aplikasi:

| Fitur | Super Admin | Manager | Admin | Dokter | Apoteker |
| --- | --- | --- | --- | --- | --- |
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

✅ CRUD: Dapat Membuat, Membaca, Mengubah, dan Menghapus data.
✅: Dapat melakukan aksi tersebut (biasanya membuat/menyelesaikan).
👁️: Hanya dapat melihat data, tanpa hak mengubah.
❌: Tidak memiliki akses sama sekali.

## 3. Alur Singkat Penggunaan

1. Pengguna masuk ke aplikasi memakai email dan password.
2. Pengguna memilih klinik aktif yang sedang dikerjakan.
3. Admin mencari pasien lama atau mendaftarkan pasien baru.
4. Admin memasukkan pasien ke antrean pemeriksaan.
5. Dokter membuka data pasien dan mengisi hasil pemeriksaan.
6. Obat dan stok dipantau dari menu farmasi.
7. Hasil MCU dan laporan dapat dicatat serta dilihat kembali kapan saja.

## 4. Tampilan Utama dan Cara Memakainya

### 4.0 Portal Publik & Pendaftaran Online

![Portal publik dan pendaftaran online](screenshots/00-landing.png)

Sebelum masuk ke area staf, pengunjung dan pasien dapat mengakses halaman utama untuk:

- melihat informasi layanan, cabang klinik, dan jadwal dokter praktik;
- memantau papan antrean harian secara langsung;
- mendaftar periksa mandiri sebagai pasien **Baru** atau **Lama** (mencari data menggunakan No. RM, NIK, atau Nomor WhatsApp);
- mencetak bukti atau tiket nomor antrean.

### 4.1 Halaman Login

![Halaman login](screenshots/01-login.png)

Di halaman ini, pengguna cukup memasukkan:

- email akun;
- password;
- lalu menekan tombol **Masuk**.

Halaman ini adalah pintu masuk untuk semua peran pengguna.

### 4.2 Pilih Klinik Aktif

![Pilih klinik](screenshots/02-select-clinic.png)

Setelah login, pengguna memilih klinik yang sedang aktif. Ini penting karena data yang ditampilkan akan mengikuti klinik yang dipilih.

Contohnya:

- jika memilih Kampus 1, maka antrean, pasien, stok obat, dan laporan yang tampil akan mengikuti Kampus 1;
- jika pengguna punya akses lebih dari satu klinik, halaman ini membantu berpindah konteks kerja dengan cepat.

### 4.3 Dashboard Ringkas

![Dashboard admin](screenshots/03-dashboard-admin.png)

Dashboard adalah halaman ringkasan. Di sini pengguna bisa langsung melihat:

- jumlah antrean hari ini;
- pasien yang sedang menunggu;
- jumlah kunjungan yang sudah selesai;
- kondisi umum stok obat.

Untuk orang awam, dashboard bisa dianggap sebagai **ringkasan kondisi klinik hari ini**.

### 4.4 Pendaftaran dan Pencarian Pasien

![Form tambah pasien](screenshots/04-patients-add-modal.png)

Menu **Pasien Umum** dipakai untuk:

- mencari pasien yang sudah pernah datang;
- melihat nomor rekam medis pasien;
- menambahkan pasien baru bila belum terdaftar.

Di formulir pendaftaran, petugas mengisi data dasar seperti:

- nama;
- NIK;
- tanggal lahir;
- jenis kelamin;
- nomor telepon;
- alamat;
- riwayat alergi.

Tujuan halaman ini adalah supaya data pasien tersimpan rapi dan bisa dipakai lagi saat kunjungan berikutnya.

### 4.5 Mendaftarkan Pasien ke Antrean

![Form antrean](screenshots/05-visits-create-modal.png)

Setelah pasien terdaftar, admin bisa memasukkannya ke antrean pemeriksaan. Halaman ini dipakai untuk:

- memilih pasien;
- menentukan tanggal kunjungan;
- memilih jenis kunjungan;
- menulis keluhan awal;
- mengisi tanda-tanda vital awal bila diperlukan.

Secara sederhana, halaman ini adalah **meja pendaftaran berobat dalam bentuk digital**.

### 4.6 Rekam Medis oleh Dokter

![Rekam medis](screenshots/09-medical-records.png)

Halaman ini dipakai dokter saat memeriksa pasien. Dokter dapat melihat:

- profil pasien;
- riwayat kunjungan sebelumnya;
- tanda-tanda vital;
- catatan pemeriksaan hari ini.

Dokter lalu mengisi format pemeriksaan yang terdiri dari:

- keluhan pasien;
- hasil pemeriksaan;
- penilaian atau diagnosis;
- rencana terapi atau pengobatan.

Bagi orang awam, ini bisa dipahami sebagai **catatan resmi hasil pemeriksaan dokter**.

### 4.7 Manajemen Obat dan Stok

![Stok obat](screenshots/06-stock-management.png)

Menu ini dipakai untuk memantau persediaan obat di klinik. Petugas bisa melihat:

- obat apa saja yang tersedia;
- jumlah stok per batch;
- tanggal kedaluwarsa;
- tanda peringatan bila stok menipis;
- tanda peringatan bila obat hampir atau sudah kedaluwarsa.

Halaman ini membantu klinik menghindari dua masalah utama:

- obat habis saat dibutuhkan;
- obat kedaluwarsa masih tersimpan.

### 4.8 MCU Karyawan

![MCU karyawan](screenshots/07-mcu.png)

Menu **MCU Karyawan** dipakai untuk memantau rekapan seluruh karyawan per semester dan mencatat hasil medical check-up. Fitur utamanya mencakup:

- ringkasan KPI total karyawan, sudah MCU, belum MCU, dan perlu tindak lanjut;
- grafik ringkasan hasil pemeriksaan (`Fit`, `Fit dengan Catatan`, `Unfit Sementara`, `Unfit`, dan `Belum MCU`);
- panel cepat **"Belum Melakukan MCU"** agar petugas bisa langsung mencatat hasil pemeriksaan dalam satu klik;
- pencatatan tinggi/berat badan, tekanan darah, gula darah, asam urat, kolesterol, status kesehatan, serta saran atau rekomendasi.

Halaman ini sangat berguna untuk memantau pemeriksaan kesehatan rutin karyawan secara berkala.

### 4.9 Laporan Klinik

![Laporan klinik](screenshots/08-reports.png)

Menu laporan membantu pimpinan atau pengelola klinik melihat gambaran umum layanan, misalnya:

- tren kunjungan pasien;
- jenis diagnosis yang sering muncul;
- obat yang paling sering dipakai;
- komposisi tipe pasien.

Dengan kata lain, halaman ini dipakai untuk **melihat kondisi klinik dari sisi manajemen**, bukan hanya pelayanan harian.

## 5. Istilah Sederhana yang Perlu Dipahami

| Istilah | Arti Sederhana |
| --- | --- |
| Pasien | Orang yang datang untuk berobat |
| Antrean | Daftar urutan pasien yang menunggu diperiksa |
| Rekam Medis | Catatan hasil pemeriksaan pasien oleh dokter |
| Stok Obat | Jumlah obat yang tersedia di klinik |
| Batch | Kelompok persediaan obat dengan nomor dan tanggal kedaluwarsa tertentu |
| MCU | Medical Check-Up atau pemeriksaan kesehatan rutin |

## 6. Kesimpulan Singkat

Aplikasi ini adalah sistem pengelolaan klinik yang menyatukan beberapa pekerjaan penting dalam satu tempat:

- pendaftaran pasien;
- antrean pemeriksaan;
- rekam medis dokter;
- pemantauan obat;
- pencatatan MCU;
- laporan klinik.

Bagi pengguna awam, cara memahaminya paling mudah adalah seperti ini:

**admin menerima pasien, dokter memeriksa pasien, farmasi mengelola obat, dan pimpinan melihat laporan.**

## 7. Catatan Tambahan

- Screenshot pada dokumen ini diambil dari tampilan aplikasi yang sedang berjalan di proyek ini.
- Beberapa menu bisa terlihat berbeda tergantung peran akun.
- Jika dibutuhkan, dokumen ini bisa dilanjutkan menjadi versi yang lebih rinci per peran, misalnya panduan khusus Admin, Dokter, atau Farmasi.
