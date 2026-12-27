# Presentasi User Aplikasi KlinikYayasan

Dokumen ini adalah naskah pendamping untuk file PowerPoint `KlinikYayasan-Presentasi-User.pptx`.

## Tujuan Presentasi

Menjelaskan aplikasi KlinikYayasan ke user non-teknis secara sederhana:

- apa masalah yang diselesaikan;
- bagaimana alur kerjanya;
- modul apa saja yang dipakai harian;
- manfaat yang dirasakan tim klinik.

## Struktur Slide (10 Slide)

### Slide 1 - Cover

Narasi:
KlinikYayasan adalah solusi digital untuk merapikan layanan klinik dari front office sampai manajemen.

### Slide 2 - Kenapa KlinikYayasan?

Narasi:
Sebelum digitalisasi, data sering tersebar dan alur antar tim tidak sinkron. KlinikYayasan menyatukan data pasien, dokter, farmasi, dan laporan dalam satu sistem.

### Slide 3 - Alur Layanan End-to-End

Narasi:
Alur utama: login, pilih klinik, registrasi pasien, antrean, pemeriksaan dokter, resep/farmasi, lalu data masuk ke laporan.

### Slide 4 - Akses Aman & Dashboard

Narasi:
Setiap user masuk sesuai peran. Dashboard membantu melihat kondisi klinik hari ini secara cepat.

### Slide 5 - Pendaftaran Pasien & Antrean

Narasi:
Petugas bisa mencari pasien lama atau menambah pasien baru, lalu mendaftarkan antrean pemeriksaan dengan cepat.

### Slide 6 - Rekam Medis Dokter

Narasi:
Dokter melihat riwayat pasien dan mengisi hasil pemeriksaan dalam rekam medis digital yang terstruktur.

### Slide 7 - Farmasi & Stok Obat

Narasi:
Apotek memantau stok per batch, obat menipis, dan kedaluwarsa agar pelayanan obat lebih aman.

### Slide 8 - MCU & Laporan Manajemen

Narasi:
MCU karyawan dan laporan klinik membantu manajemen membaca tren kesehatan dan performa layanan.

### Slide 9 - Peran Pengguna

Narasi:
Hak akses dibagi sesuai pekerjaan: admin, dokter, apoteker, dan manajer. Ini membuat sistem aman dan fokus.

### Slide 10 - Kesimpulan

Narasi:
KlinikYayasan membuat pelayanan lebih cepat, data lebih rapi, dan keputusan manajemen lebih berbasis data.

## Cara Generate Ulang PPT

Jalankan perintah berikut dari root project:

```powershell
py docs/scripts/generate_user_presentation.py
```

Output akan dibuat di:

`docs/KlinikYayasan-Presentasi-User.pptx`
