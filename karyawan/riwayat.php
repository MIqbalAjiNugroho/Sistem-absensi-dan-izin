<?php
// Riwayat absensi (hadir, terlambat, pulang cepat, izin, alpa)
// Akses: karyawan
// Aturan hitung sama dengan ringkasan_kehadiran() di includes/fungsi.php:
//   hari kerja = Senin-Jumat bukan libur; hadir = ada jam_masuk; izin = izin 'disetujui'
//   pada hari kerja yang tidak hadir; alpa = hari kerja yang sudah lewat tanpa hadir/izin.
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('karyawan');
date_default_timezone_set('Asia/Jakarta');

$id  = $_SESSION['id_user'];
$tz  = new DateTimeZone('Asia/Jakarta');
$f   = 'Y-m-d';
$hari_ini = new DateTimeImmutable('today', $tz);
$kini     = $hari_ini->format($f);

// ===== Bulan yang dipilih (format YYYY-MM, tidak boleh melewati bulan ini) =====
$bulan = $_GET['bulan'] ?? $hari_ini->format('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) || $bulan > $hari_ini->format('Y-m')) {
    $bulan = $hari_ini->format('Y-m');
}
$awal  = new DateTimeImmutable($bulan . '-01', $tz);
$akhir = $awal->modify('last day of this month');
$batas = $akhir < $hari_ini ? $akhir : $hari_ini;   // tanggal setelah hari ini tidak ditampilkan

$bulan_sebelum = $awal->modify('-1 month')->format('Y-m');
$bulan_sesudah = $awal->modify('+1 month')->format('Y-m');
$ada_sesudah   = $bulan_sesudah <= $hari_ini->format('Y-m');

// ===== Data =====
// Tanggal karyawan mulai bekerja
$stmt = $pdo->prepare('SELECT tanggal_masuk FROM karyawan WHERE id_karyawan = ?');
$stmt->execute([$id]);
$mulai_kerja = (string) $stmt->fetchColumn();
// Hari libur
$stmt = $pdo->prepare('SELECT tanggal, keterangan FROM kalender_libur WHERE tanggal BETWEEN ? AND ?');
$stmt->execute([$awal->format($f), $akhir->format($f)]);
$libur = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Absensi
$stmt = $pdo->prepare('SELECT * FROM absensi WHERE id_karyawan = ? AND tanggal BETWEEN ? AND ?');
$stmt->execute([$id, $awal->format($f), $akhir->format($f)]);
$absen = [];
foreach ($stmt->fetchAll() as $r) {
    $absen[$r['tanggal']] = $r;
}

// Izin yang disetujui: tanggal => keterangan
$stmt = $pdo->prepare("SELECT i.tanggal_mulai, i.tanggal_selesai, i.jenis_izin, k.nama_kategori
                       FROM izin i LEFT JOIN kategori_izin k ON k.id_kategori = i.id_kategori
                       WHERE i.id_karyawan = ? AND i.status = 'disetujui'
                         AND i.tanggal_mulai <= ? AND i.tanggal_selesai >= ?");
$stmt->execute([$id, $akhir->format($f), $awal->format($f)]);
$izin = [];
foreach ($stmt->fetchAll() as $r) {
    $mulai   = max(new DateTimeImmutable($r['tanggal_mulai'], $tz), $awal);
    $selesai = min(new DateTimeImmutable($r['tanggal_selesai'], $tz), $akhir);
    $ket = ucfirst($r['jenis_izin']) . ($r['nama_kategori'] ? ' - ' . $r['nama_kategori'] : '');
    for ($d = $mulai; $d <= $selesai; $d = $d->modify('+1 day')) {
        $izin[$d->format($f)] = $ket;
    }
}

// ===== Susun baris per hari (terbaru di atas) dan hitung ringkasan =====
$nama_hari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$baris = [];
$ringkas = ['hadir' => 0, 'terlambat' => 0, 'pulang_cepat' => 0, 'izin' => 0, 'alpa' => 0];

for ($d = $batas; $d >= $awal; $d = $d->modify('-1 day')) {
    $k    = $d->format($f);
    if ($k < $mulai_kerja) {
        break;
    }
    $kerja = (int) $d->format('N') <= 5 && !isset($libur[$k]);
    $a    = $absen[$k] ?? null;
    $ada_masuk = $a && $a['jam_masuk'] !== null;

    $b = ['tanggal' => $d, 'hari' => $nama_hari[(int) $d->format('N')], 'absen' => $a,
          'status' => '', 'warna' => 'secondary', 'ket' => ''];

    if ($ada_masuk) {
        $b['status'] = 'Hadir';
        $b['warna']  = 'success';
        if ($kerja) {
            $ringkas['hadir']++;
            if ($a['status_masuk'] === 'terlambat')       { $ringkas['terlambat']++; }
            if ($a['status_keluar'] === 'pulang_cepat')   { $ringkas['pulang_cepat']++; }
        }
        $b['ket'] = (string) ($a['catatan_koreksi'] ?? '');
    } elseif (!$kerja) {
        if (!isset($libur[$k])) {
            continue;                      // Sabtu/Minggu biasa: tidak ditampilkan
        }
        $b['status'] = 'Libur';
        $b['warna']  = 'info';
        $b['ket']    = $libur[$k];
    } elseif (isset($izin[$k])) {
        $b['status'] = 'Izin';
        $b['warna']  = 'primary';
        $b['ket']    = $izin[$k];
        $ringkas['izin']++;
    } elseif ($k < $kini) {
        $b['status'] = 'Alpa';
        $b['warna']  = 'danger';
        $ringkas['alpa']++;
    } else {
        $b['status'] = 'Belum absen';      // hari ini, belum scan
        $b['warna']  = 'secondary';
    }
    $baris[] = $b;
}

// Tampilan jam: 08:03:12 -> 08:03
function jam_pendek($jam)
{
    return $jam ? substr($jam, 0, 5) : null;
}

$judul_halaman = 'Riwayat Absensi';
include $root . 'includes/header.php';
?>
<div class="container py-4">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-3">
        <h1 class="h3 fw-bolder mb-0">Riwayat Absensi</h1>

        <form method="get" class="d-flex align-items-center gap-2">
            <a href="?bulan=<?= h($bulan_sebelum) ?>" class="btn btn-outline-secondary btn-sm" title="Bulan sebelumnya">&lsaquo;</a>
            <input type="month" name="bulan" value="<?= h($bulan) ?>" max="<?= h($hari_ini->format('Y-m')) ?>"
                   class="form-control form-control-sm" onchange="this.form.submit()">
            <?php if ($ada_sesudah): ?>
                <a href="?bulan=<?= h($bulan_sesudah) ?>" class="btn btn-outline-secondary btn-sm" title="Bulan berikutnya">&rsaquo;</a>
            <?php else: ?>
                <span class="btn btn-outline-secondary btn-sm disabled">&rsaquo;</span>
            <?php endif; ?>
        </form>
    </div>

    <div class="text-secondary small mb-2"><?= h(nama_bulan_id($awal->format('n')) . ' ' . $awal->format('Y')) ?></div>

    <!-- Ringkasan bulan -->
    <div class="row g-2 mb-3">
        <?php
        $kartu = [
            ['Hadir',        $ringkas['hadir'],        'success'],
            ['Terlambat',    $ringkas['terlambat'],    'warning'],
            ['Pulang cepat', $ringkas['pulang_cepat'], 'warning'],
            ['Izin',         $ringkas['izin'],         'primary'],
            ['Alpa',         $ringkas['alpa'],         'danger'],
        ];
        foreach ($kartu as [$label, $nilai, $warna]): ?>
            <div class="col-6 col-md">
                <div class="card rounded-4 border-0 shadow-sm p-3 text-center">
                    <div class="h3 fw-bolder mb-0 text-<?= $warna ?>"><?= (int) $nilai ?></div>
                    <div class="small text-secondary"><?= h($label) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Daftar harian -->
    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$baris): ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data pada bulan ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($baris as $b):
                    $a = $b['absen'];
                    $hari_ini_baris = $b['tanggal']->format('Y-m-d') === $kini;
                    ?>
                    <tr>
                        <td>
                            <?= h($b['tanggal']->format('d/m/Y')) ?>
                            <div class="small text-secondary"><?= h($b['hari']) ?></div>
                        </td>

                        <td>
                            <?php if ($a && $a['jam_masuk']): ?>
                                <?= h(jam_pendek($a['jam_masuk'])) ?>
                                <?php if ($a['status_masuk'] === 'terlambat'): ?>
                                    <div><span class="badge text-bg-warning">Terlambat</span></div>
                                <?php else: ?>
                                    <div class="small text-success">Tepat waktu</div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-secondary">-</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($a && $a['jam_keluar']): ?>
                                <?= h(jam_pendek($a['jam_keluar'])) ?>
                                <?php if ($a['status_keluar'] === 'pulang_cepat'): ?>
                                    <div><span class="badge text-bg-warning">Pulang cepat</span></div>
                                <?php else: ?>
                                    <div class="small text-success">Normal</div>
                                <?php endif; ?>
                            <?php elseif ($a && $a['jam_masuk']): ?>
                                <span class="small text-secondary"><?= $hari_ini_baris ? 'Belum pulang' : 'Tidak absen pulang' ?></span>
                            <?php else: ?>
                                <span class="text-secondary">-</span>
                            <?php endif; ?>
                        </td>

                        <td><span class="badge text-bg-<?= h($b['warna']) ?>"><?= h($b['status']) ?></span></td>
                        <td><?= $b['ket'] !== '' ? h($b['ket']) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>