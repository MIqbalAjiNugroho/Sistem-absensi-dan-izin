# Sistem Absensi dan Izin Karyawan

Aplikasi web absensi berbasis QR code dengan validasi lokasi, dan pengajuan
izin karyawan, untuk usaha kecil-menengah. Final project gabungan
ADBO, Basis Data, Pemrograman Web, dan PBO.

## Fitur
- Absensi masuk dan pulang dengan scan QR + cek lokasi
- Pengajuan izin (sakit atau lainnya) dengan bukti opsional (JPG/PNG/PDF, maks. 2 MB)
- Persetujuan izin oleh admin
- Dashboard persentase kehadiran, rekap bulanan, kalender libur

## Peran
- **Karyawan**: absen, ajukan izin, lihat riwayat dan dashboard
- **Admin** (owner/pengelola): kelola QR, karyawan, izin, rekap, pengaturan, kalender libur, koreksi absensi.

## Cara menjalankan (Laragon)
1. Letakkan folder proyek di `C:\laragon\www\` dengan nama folder `FinalProject`.
2. Buka terminal Laragon, masuk ke folder proyek (`cd FinalProject`), lalu jalankan `composer install`
   (folder `vendor/` tidak ikut GitHub, jadi wajib dijalankan setelah clone).
3. Buka Laragon, klik **Start All**.
4. Buka phpMyAdmin, buat database `sistem_absensi_karyawan`,
   lalu **Import** file `database/sistem_absensi_karyawan.sql`.
5. Cek `config/koneksi.php`: nama database sudah sesuai.
6. Buka `http://localhost/FinalProject`.

## Akun contoh
| Username | Password | Peran |
|---|---|---|
| admin | admin123 | admin |
| radit | karyawan123 | karyawan |
| Riski | karyawan123 | karyawan |
| Fajar | karyawan123 | karyawan |
| Iqbal | karyawan123 | karyawan |
| ahmad | karyawan123 | karyawan |
| tegar | karyawan123 | karyawan |

Catatan: karyawan login lewat HP untuk scan QR, serta izinkan akses kamera dan lokasi.

## Struktur folder
- `config/` koneksi database
- `auth/` login, logout, ganti password
- `includes/` penjaga akses, fungsi bantu, header, footer
- `karyawan/` halaman karyawan
- `admin/` halaman admin
- `database/` file .sql (skema + data contoh)
- `assets/` css, js, gambar
- `uploads/` bukti izin (eksekusi PHP diblokir)

## Status pengerjaan
- [x] Rancangan (use case, activity diagram, ERD)
- [x] Database
- [x] Login dan penjaga akses
- [x] Absensi (QR + lokasi)
- [x] Izin
- [x] Dashboard dan Rekap