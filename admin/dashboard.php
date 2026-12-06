<?php
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');

$hari = (new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

// Fungsi kecil: jalankan query hitung, kembalikan angkanya
function hitung(PDO $pdo, $sql, $param = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    return (int) $stmt->fetchColumn();
}

$total     = hitung($pdo, "SELECT COUNT(*) FROM karyawan WHERE aktif = 1 AND peran = 'karyawan'");
$hadir     = hitung($pdo, "SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND jam_masuk IS NOT NULL", [$hari]);
$terlambat = hitung($pdo, "SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND status_masuk = 'terlambat'", [$hari]);
$izin_hari = hitung($pdo, "SELECT COUNT(DISTINCT id_karyawan) FROM izin
                           WHERE status = 'disetujui' AND tanggal_mulai <= ? AND tanggal_selesai >= ?", [$hari, $hari]);
$menunggu  = hitung($pdo, "SELECT COUNT(*) FROM izin WHERE status = 'menunggu'");
$persen    = $total > 0 ? (int) round($hadir / $total * 100) : 0;

// Daftar karyawan + absensi hari ini (yang sudah absen tampil lebih dulu)
$stmt = $pdo->prepare("SELECT k.nama, a.jam_masuk, a.jam_keluar, a.status_masuk,
        (SELECT COUNT(*) FROM izin i WHERE i.id_karyawan = k.id_karyawan AND i.status = 'disetujui'
            AND i.tanggal_mulai <= ? AND i.tanggal_selesai >= ?) AS izin_hari
    FROM karyawan k
    LEFT JOIN absensi a ON a.id_karyawan = k.id_karyawan AND a.tanggal = ?
    WHERE k.aktif = 1 AND k.peran = 'karyawan'
    ORDER BY (a.jam_masuk IS NULL), a.jam_masuk, k.nama
    LIMIT 8");
$stmt->execute([$hari, $hari, $hari]);
$daftar = $stmt->fetchAll();

$judul_halaman = 'Dashboard Admin';
include $root . 'includes/header.php';
?>
<div class="p-3 p-md-4" style="max-width: 1100px;">
    <h1 class="h4 fw-bolder mb-0 teks-navy">Dashboard <span class="text-primary">Admin</span></h1>
    <div class="text-secondary small mb-3">Selamat datang, <?= h($_SESSION['nama']) ?> &middot; <?= h(date('d-m-Y', strtotime($hari))) ?></div>

    <!-- Empat kotak ringkasan -->
    <div class="row g-3 row-cols-2 row-cols-lg-4 mb-3">
        <div class="col"><div class="rounded-4 p-3 bg-navy text-white h-100">
            <div class="display-6 fw-bold lh-1"><?= $total ?></div><div class="small mt-1">Total karyawan</div></div></div>
        <div class="col"><div class="rounded-4 p-3 text-bg-success h-100">
            <div class="display-6 fw-bold lh-1"><?= $hadir ?></div><div class="small mt-1">Hadir hari ini (<?= $persen ?>%)</div></div></div>
        <div class="col"><div class="rounded-4 p-3 text-bg-info h-100">
            <div class="display-6 fw-bold lh-1"><?= $izin_hari ?></div><div class="small mt-1">Izin hari ini</div></div></div>
        <div class="col"><div class="rounded-4 p-3 bg-primary teks-navy h-100">
            <div class="display-6 fw-bold lh-1"><?= $menunggu ?></div><div class="small mt-1">Izin menunggu persetujuan</div></div></div>
    </div>

    <!-- Tabel absensi hari ini -->
    <div class="card rounded-4 border-0 shadow-sm p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold teks-navy">Absensi hari ini</div>
            <div class="small text-secondary">Terlambat: <?= $terlambat ?></div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead><tr><th>Nama</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $d):
                    if ($d['jam_masuk'])     { $st = $d['status_masuk'] === 'terlambat' ? ['Terlambat', 'warning'] : ['Tepat waktu', 'success']; }
                    elseif ($d['izin_hari']) { $st = ['Izin', 'info']; }
                    else                     { $st = ['Belum absen', 'secondary']; } ?>
                    <tr>
                        <td><?= h($d['nama']) ?></td>
                        <td><?= h($d['jam_masuk'] ? substr($d['jam_masuk'], 0, 5) : '—') ?></td>
                        <td><?= h($d['jam_keluar'] ? substr($d['jam_keluar'], 0, 5) : '—') ?></td>
                        <td><span class="badge text-bg-<?= $st[1] ?>"><?= $st[0] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$daftar): ?>
                    <tr><td colspan="4" class="text-center text-secondary py-3">Belum ada data karyawan.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>