<?php
$root = '';   // index.php ada di folder paling luar

require_once $root . 'config/koneksi.php';
require_once $root . 'includes/fungsi.php';

// Kalau sudah login, langsung ke dashboard
if (isset($_SESSION['id_user'])) {
    redirect(url_dashboard($_SESSION['peran'], $root));
}

$judul_halaman = 'Beranda';
include $root . 'includes/header.php';
?>
<div class="container py-4" style="max-width: 1320px;">

    <!-- Kotak judul -->
    <div class="bg-beranda text-center mb-3">
        <h1 class="display-6 fw-bolder mb-3">Sistem Absensi dan Izin Karyawan</h1>
        <a class="btn btn-primary btn-lg px-5 rounded-pill fw-bold" href="<?= $root ?>auth/login.php">Login</a>
        <p class="mt-3 mb-0" style="opacity: .9;">Absensi dengan scan QR dan validasi lokasi, serta pengajuan izin.</p>
    </div>

    <!-- Tiga fitur: kartu putih, ikon di kotak aprikot -->
    <div class="row g-3 row-cols-1 row-cols-md-3 mb-3">
        <div class="col">
            <div class="card h-100 rounded-4 border-0 shadow-sm px-4 py-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="ikon-kotak">📷</div>
                    <div>
                        <div class="fw-bold fs-4 teks-navy">Scan QR</div>
                        <div class="text-secondary">Absen masuk dan pulang cukup dengan scan QR.</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 rounded-4 border-0 shadow-sm px-4 py-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="ikon-kotak">📍</div>
                    <div>
                        <div class="fw-bold fs-4 teks-navy">Validasi Lokasi</div>
                        <div class="text-secondary">Absen hanya bisa di area kantor.</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 rounded-4 border-0 shadow-sm px-4 py-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="ikon-kotak">📝</div>
                    <div>
                        <div class="fw-bold fs-4 teks-navy">Pengajuan Izin</div>
                        <div class="text-secondary">Ajukan izin dan pantau statusnya.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Cara kerja: strip biru tua -->
    <div class="rounded-4 py-3 px-4 bg-navy">
        <div class="row g-2 row-cols-1 row-cols-md-3">
            <div class="col d-flex align-items-center gap-2 justify-content-center">
                <span class="rounded-circle bg-primary teks-navy fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">1</span>
                <span class="fw-semibold small text-white">Login dengan akun dari admin</span>
            </div>
            <div class="col d-flex align-items-center gap-2 justify-content-center">
                <span class="rounded-circle bg-primary teks-navy fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">2</span>
                <span class="fw-semibold small text-white">Scan QR di kantor</span>
            </div>
            <div class="col d-flex align-items-center gap-2 justify-content-center">
                <span class="rounded-circle bg-primary teks-navy fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">3</span>
                <span class="fw-semibold small text-white">Absensi tercatat otomatis</span>
            </div>
        </div>
    </div>

</div>

<?php include $root . 'includes/footer.php'; ?>