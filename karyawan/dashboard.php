<?php
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('karyawan');

$stat = ringkasan_kehadiran($pdo, $_SESSION['id_user']);   // data kehadiran bulan ini
$h = $stat['hari'];                                         // data absensi hari ini

// Tombol atau keterangan untuk absensi hari ini
$aksi = null;
$info = null;
if (!$h['hari_kerja'])  { $info = 'Hari ini bukan hari kerja.'; }
elseif ($h['izin'])     { $info = 'Anda sedang izin hari ini.'; }
elseif (!$h['masuk'])   { $aksi = 'Scan QR Masuk'; }
elseif (!$h['keluar'])  { $aksi = 'Scan QR Pulang'; }
else                    { $info = 'Absensi hari ini sudah lengkap.'; }

// Label dan warna badge status
$label_masuk  = ['tepat_waktu' => ['Tepat waktu', 'success'], 'terlambat' => ['Terlambat', 'warning']];
$label_keluar = ['normal' => ['Normal', 'success'], 'pulang_cepat' => ['Pulang cepat', 'warning']];
$bm = $label_masuk[$h['status_masuk']] ?? ['Belum absen', 'secondary'];
$bk = $label_keluar[$h['status_keluar']] ?? ['Belum absen', 'secondary'];

// 5 catatan absensi terakhir milik sendiri
$stmt = $pdo->prepare('SELECT tanggal, jam_masuk, jam_keluar, status_masuk FROM absensi
                       WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 5');
$stmt->execute([$_SESSION['id_user']]);
$riwayat = $stmt->fetchAll();

$judul_halaman = 'Dashboard Karyawan';
include $root . 'includes/header.php';
?>
<div class="p-3 p-md-4" style="max-width: 1100px;">
    <h1 class="h4 fw-bolder mb-0 teks-navy">Dashboard <span class="text-primary">Karyawan</span></h1>
    <div class="text-secondary small mb-3">Selamat datang, <?= h($_SESSION['nama']) ?> &middot; <?= h($stat['tanggal']) ?></div>

    <div class="row g-3 mb-3">
        <!-- Kehadiran bulan ini -->
        <div class="col-lg-7">
            <div class="card rounded-4 border-0 shadow-sm p-3 h-100">
                <div class="d-flex justify-content-between align-items-end">
                    <div>
                        <div class="small text-secondary">Kehadiran <?= h($stat['bulan']) ?></div>
                        <div class="display-6 fw-bolder teks-navy lh-1"><?= $stat['persen'] ?>%</div>
                    </div>
                    <div class="small text-secondary"><?= $stat['hadir'] ?> dari <?= $stat['hari_kerja'] ?> hari kerja</div>
                </div>
                <div class="progress my-2" style="height: 8px;">
                    <div class="progress-bar" style="width: <?= $stat['persen'] ?>%; background: #f5a35c;"></div>
                </div>
                <div class="row g-2 text-center">
                    <div class="col-3"><div class="rounded-3 py-2 text-bg-success"><div class="fw-bold fs-5 lh-1"><?= $stat['hadir'] ?></div><div class="small">Hadir</div></div></div>
                    <div class="col-3"><div class="rounded-3 py-2 text-bg-info"><div class="fw-bold fs-5 lh-1"><?= $stat['izin'] ?></div><div class="small">Izin</div></div></div>
                    <div class="col-3"><div class="rounded-3 py-2 text-bg-danger"><div class="fw-bold fs-5 lh-1"><?= $stat['alpa'] ?></div><div class="small">Alpa</div></div></div>
                    <div class="col-3"><div class="rounded-3 py-2 text-bg-warning"><div class="fw-bold fs-5 lh-1"><?= $stat['terlambat'] ?></div><div class="small">Terlambat</div></div></div>
                </div>
            </div>
        </div>

        <!-- Absensi hari ini -->
        <div class="col-lg-5">
            <div class="card rounded-4 border-0 shadow-sm p-3 h-100">
                <div class="small text-secondary">Absensi hari ini</div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <span>Masuk <b><?= h($h['masuk'] ?? '--:--') ?></b></span>
                    <span class="badge text-bg-<?= $bm[1] ?>"><?= $bm[0] ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
                    <span>Pulang <b><?= h($h['keluar'] ?? '--:--') ?></b></span>
                    <span class="badge text-bg-<?= $bk[1] ?>"><?= $bk[0] ?></span>
                </div>
                <?php if ($aksi): ?>
                    <a href="scan.php" class="btn btn-primary w-100 mt-auto rounded-3 fw-semibold"><?= h($aksi) ?></a>
                <?php else: ?>
                    <div class="small text-secondary mt-auto"><?= h($info) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 5 absensi terakhir -->
    <div class="card rounded-4 border-0 shadow-sm p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold teks-navy">5 absensi terakhir</div>
            <a href="riwayat.php" class="small text-decoration-none">Lihat semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r):
                    $st = $r['status_masuk'] === 'terlambat' ? ['Terlambat', 'warning'] : ['Tepat waktu', 'success']; ?>
                    <tr>
                        <td><?= h(date('d-m-Y', strtotime($r['tanggal']))) ?></td>
                        <td><?= h($r['jam_masuk'] ? substr($r['jam_masuk'], 0, 5) : '—') ?></td>
                        <td><?= h($r['jam_keluar'] ? substr($r['jam_keluar'], 0, 5) : '—') ?></td>
                        <td><span class="badge text-bg-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$riwayat): ?>
                    <tr><td colspan="4" class="text-center text-secondary py-3">Belum ada catatan absensi.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>