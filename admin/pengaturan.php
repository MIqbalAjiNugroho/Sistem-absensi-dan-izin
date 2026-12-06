<?php
// Pengaturan sistem absensi
// Akses: admin
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');
date_default_timezone_set('Asia/Jakarta');

$error = [];

// Pengaturan hanya satu baris, ambil yang pertama
$set = $pdo->query('SELECT * FROM pengaturan LIMIT 1')->fetch();

// ===== Proses simpan (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat     = str_replace(',', '.', trim($_POST['lat_kantor'] ?? ''));
    $lng     = str_replace(',', '.', trim($_POST['long_kantor'] ?? ''));
    $radius  = (int) ($_POST['radius_meter'] ?? 0);
    $masuk   = trim($_POST['jam_masuk'] ?? '');
    $pulang  = trim($_POST['jam_pulang'] ?? '');
    $toleran = (int) ($_POST['toleransi_menit'] ?? 0);
    $jatah   = (int) ($_POST['jatah_cuti_tahunan'] ?? 0);
    $polaJam = '/^([01]\d|2[0-3]):[0-5]\d$/';

    if (!is_numeric($lat) || $lat < -90 || $lat > 90)     $error[] = 'Latitude harus angka antara -90 dan 90.';
    if (!is_numeric($lng) || $lng < -180 || $lng > 180)   $error[] = 'Longitude harus angka antara -180 dan 180.';
    if ($radius < 1 || $radius > 10000)                   $error[] = 'Radius harus 1 sampai 10.000 meter.';
    if (!preg_match($polaJam, $masuk))                    $error[] = 'Jam masuk tidak valid.';
    if (!preg_match($polaJam, $pulang))                   $error[] = 'Jam pulang tidak valid.';
    if (!$error && $pulang <= $masuk)                     $error[] = 'Jam pulang harus setelah jam masuk.';
    if ($toleran < 0 || $toleran > 120)                   $error[] = 'Toleransi 0 sampai 120 menit.';
    if ($jatah < 0 || $jatah > 60)                        $error[] = 'Jatah cuti 0 sampai 60 hari.';

    if (!$error) {
        $data = [$_SESSION['id_user'], $lat, $lng, $radius, $masuk . ':00', $pulang . ':00', $toleran, $jatah];
        if ($set) {
            $pdo->prepare("UPDATE pengaturan
                           SET id_admin = ?, lat_kantor = ?, long_kantor = ?, radius_meter = ?,
                               jam_masuk = ?, jam_pulang = ?, toleransi_menit = ?, jatah_cuti_tahunan = ?
                           WHERE id_pengaturan = ?")
                ->execute(array_merge($data, [$set['id_pengaturan']]));
        } else {
            $pdo->prepare("INSERT INTO pengaturan (id_admin, lat_kantor, long_kantor, radius_meter, jam_masuk, jam_pulang, toleransi_menit, jatah_cuti_tahunan)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute($data);
        }
        $_SESSION['flash'] = ['success', 'Pengaturan berhasil disimpan.'];
        header('Location: pengaturan.php');
        exit;
    }
}

// ===== Nilai form: dari POST jika error, selain itu dari database =====
if ($error) {
    $f = [
        'lat_kantor' => $lat, 'long_kantor' => $lng, 'radius_meter' => $radius,
        'jam_masuk' => $masuk, 'jam_pulang' => $pulang,
        'toleransi_menit' => $toleran, 'jatah_cuti_tahunan' => $jatah,
    ];
} else {
    $f = [
        'lat_kantor'         => $set['lat_kantor'] ?? '',
        'long_kantor'        => $set['long_kantor'] ?? '',
        'radius_meter'       => $set['radius_meter'] ?? 100,
        'jam_masuk'          => substr($set['jam_masuk'] ?? '07:00', 0, 5),
        'jam_pulang'         => substr($set['jam_pulang'] ?? '16:00', 0, 5),
        'toleransi_menit'    => $set['toleransi_menit'] ?? 15,
        'jatah_cuti_tahunan' => $set['jatah_cuti_tahunan'] ?? 12,
    ];
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ===== Tampilan halaman =====
$judul_halaman = 'Pengaturan';
include $root . 'includes/header.php';
?>
<div class="container py-4" style="max-width: 700px;">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <h1 class="h3 fw-bolder mt-2">Pengaturan</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash[0]) ?>" role="alert"><?= h($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php foreach ($error as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" class="card rounded-4 shadow-sm border-0 p-3">
        <h2 class="h5">Lokasi kantor</h2>
        <div class="row g-3 mb-2">
            <div class="col-md-4">
                <label class="form-label">Latitude</label>
                <input type="text" id="lat" name="lat_kantor" class="form-control" value="<?= h($f['lat_kantor']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Longitude</label>
                <input type="text" id="lng" name="long_kantor" class="form-control" value="<?= h($f['long_kantor']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Radius (meter)</label>
                <input type="number" name="radius_meter" min="1" max="10000" class="form-control" value="<?= (int) $f['radius_meter'] ?>" required>
            </div>
        </div>
        <div class="mb-3">
            <button type="button" id="btn-lokasi" class="btn btn-outline-secondary btn-sm">Gunakan lokasi saya sekarang</button>
            <span id="info-lokasi" class="small text-secondary ms-2"></span>
        </div>

        <h2 class="h5 mt-2">Jam kerja</h2>
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label">Jam masuk</label>
                <input type="time" name="jam_masuk" class="form-control" value="<?= h($f['jam_masuk']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Jam pulang</label>
                <input type="time" name="jam_pulang" class="form-control" value="<?= h($f['jam_pulang']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Toleransi (menit)</label>
                <input type="number" name="toleransi_menit" min="0" max="120" class="form-control" value="<?= (int) $f['toleransi_menit'] ?>" required>
            </div>
        </div>

        <h2 class="h5 mt-2">Cuti</h2>
        <div class="mb-3">
            <label class="form-label">Jatah cuti tahunan (hari)</label>
            <input type="number" name="jatah_cuti_tahunan" min="0" max="60" class="form-control" value="<?= (int) $f['jatah_cuti_tahunan'] ?>" required>
            <div class="form-text">Hanya mengubah jatah standar. Saldo cuti karyawan yang sudah ada tidak berubah otomatis.</div>
        </div>

        <div>
            <button type="submit" class="btn btn-primary">Simpan pengaturan</button>
        </div>
    </form>
</div>

<script>
// Isi latitude/longitude dari lokasi perangkat admin (jalankan dari kantor)
document.getElementById('btn-lokasi').onclick = function () {
    const info = document.getElementById('info-lokasi');
    info.textContent = 'Membaca lokasi...';
    navigator.geolocation.getCurrentPosition(function (pos) {
        document.getElementById('lat').value = pos.coords.latitude.toFixed(7);
        document.getElementById('lng').value = pos.coords.longitude.toFixed(7);
        info.textContent = 'Lokasi terisi. Klik Simpan untuk menyimpan.';
    }, function () {
        info.textContent = 'Lokasi tidak bisa dibaca. Izinkan akses lokasi.';
    }, { enableHighAccuracy: true, timeout: 15000 });
};
</script>
<?php include $root . 'includes/footer.php'; ?>