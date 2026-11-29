<?php
// Koreksi absensi
// Akses: admin
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');
date_default_timezone_set('Asia/Jakarta');

$error = [];
$set   = $pdo->query('SELECT * FROM pengaturan LIMIT 1')->fetch();

// Cek format tanggal Y-m-d yang benar-benar ada di kalender
$tglValid = function ($t) {
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
};

// ===== Proses simpan koreksi (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_k    = (int) ($_POST['id_karyawan'] ?? 0);
    $tgl     = $_POST['tanggal'] ?? '';
    $masuk   = trim($_POST['jam_masuk'] ?? '');
    $keluar  = trim($_POST['jam_keluar'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    $polaJam = '/^([01]\d|2[0-3]):[0-5]\d$/';

    $q = $pdo->prepare("SELECT COUNT(*) FROM karyawan WHERE id_karyawan = ? AND peran = 'karyawan'");
    $q->execute([$id_k]);
    if (!$q->fetchColumn()) $error[] = 'Karyawan tidak ditemukan.';

    if (!$tglValid($tgl))              $error[] = 'Tanggal tidak valid.';
    elseif ($tgl > date('Y-m-d'))      $error[] = 'Tidak bisa mengoreksi tanggal yang belum terjadi.';

    if ($masuk !== '' && !preg_match($polaJam, $masuk))   $error[] = 'Format jam masuk tidak valid.';
    if ($keluar !== '' && !preg_match($polaJam, $keluar)) $error[] = 'Format jam pulang tidak valid.';
    if ($masuk === '' && $keluar === '')                  $error[] = 'Isi minimal salah satu jam.';
    if ($masuk !== '' && $keluar !== '' && $keluar <= $masuk) $error[] = 'Jam pulang harus setelah jam masuk.';
    if ($catatan === '')                                  $error[] = 'Catatan koreksi wajib diisi.';

    if (!$error) {
        // Status dihitung ulang dengan aturan yang sama seperti scan.php
        $jm    = $masuk !== '' ? $masuk . ':00' : null;
        $jk    = $keluar !== '' ? $keluar . ':00' : null;
        $batas = date('H:i:s', strtotime($set['jam_masuk'] . ' +' . $set['toleransi_menit'] . ' minutes'));
        $sm    = $jm === null ? null : ($jm > $batas ? 'terlambat' : 'tepat_waktu');
        $sk    = $jk === null ? null : ($jk < $set['jam_pulang'] ? 'pulang_cepat' : 'normal');
        $cat   = date('d/m/Y H:i') . ' - ' . $catatan;

        $q = $pdo->prepare('SELECT id_absensi FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
        $q->execute([$id_k, $tgl]);
        $ada = $q->fetchColumn();

        if ($ada) {
            // Catatan lama dipertahankan, catatan baru ditambahkan di baris berikutnya
            $pdo->prepare("UPDATE absensi
                           SET jam_masuk = ?, jam_keluar = ?, status_masuk = ?, status_keluar = ?,
                               catatan_koreksi = CONCAT_WS('\n', catatan_koreksi, ?)
                           WHERE id_absensi = ?")
                ->execute([$jm, $jk, $sm, $sk, $cat, $ada]);
        } else {
            $pdo->prepare("INSERT INTO absensi (id_karyawan, tanggal, jam_masuk, jam_keluar, status_masuk, status_keluar, catatan_koreksi)
                           VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$id_k, $tgl, $jm, $jk, $sm, $sk, $cat]);
        }

        $_SESSION['flash'] = ['success', 'Koreksi absensi berhasil disimpan.'];
        header('Location: koreksi.php?tanggal=' . urlencode($tgl));
        exit;
    }
}

// ===== Tanggal yang ditampilkan =====
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if ($error && isset($tgl) && $tglValid($tgl)) {
    $tanggal = $tgl;
}
if (!$tglValid($tanggal)) {
    $tanggal = date('Y-m-d');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// ===== Absensi semua karyawan aktif pada tanggal tersebut =====
$q = $pdo->prepare("SELECT k.id_karyawan, k.nama, a.jam_masuk, a.jam_keluar, a.status_masuk, a.status_keluar,
                           a.lokasi_masuk, a.catatan_koreksi
                    FROM karyawan k
                    LEFT JOIN absensi a ON a.id_karyawan = k.id_karyawan AND a.tanggal = ?
                    WHERE k.peran = 'karyawan' AND k.aktif = 1
                    ORDER BY k.nama ASC");
$q->execute([$tanggal]);
$baris = [];
foreach ($q->fetchAll() as $r) {
    $baris[(int) $r['id_karyawan']] = $r;
}

// ===== Data untuk form koreksi =====
$pilih = (int) ($_GET['karyawan'] ?? 0);
$form  = null;
if ($error) {
    $form = ['id_karyawan' => $id_k, 'jam_masuk' => $masuk, 'jam_keluar' => $keluar, 'catatan' => $catatan];
} elseif ($pilih && isset($baris[$pilih])) {
    $form = [
        'id_karyawan' => $pilih,
        'jam_masuk'   => substr((string) $baris[$pilih]['jam_masuk'], 0, 5),
        'jam_keluar'  => substr((string) $baris[$pilih]['jam_keluar'], 0, 5),
        'catatan'     => '',
    ];
}

// ===== Tampilan halaman =====
$judul_halaman = 'Koreksi Absensi';
include $root . 'includes/header.php';
?>
<div class="container py-4">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <h1 class="h3 fw-bolder mt-2">Koreksi Absensi</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash[0]) ?>" role="alert"><?= h($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php foreach ($error as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Pilih tanggal -->
    <form method="get" class="d-flex gap-2 align-items-end mb-3">
        <div>
            <label class="form-label mb-1">Tanggal</label>
            <input type="date" name="tanggal" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= h($tanggal) ?>">
        </div>
        <button type="submit" class="btn btn-outline-primary">Tampilkan</button>
    </form>

    <!-- Form koreksi (muncul setelah klik tombol Koreksi) -->
    <?php if ($form): ?>
        <form method="post" class="card rounded-4 shadow-sm border-0 p-3 mb-4">
            <h2 class="h5">Koreksi: <?= h($baris[$form['id_karyawan']]['nama'] ?? '') ?> &middot; <?= h($tanggal) ?></h2>
            <input type="hidden" name="id_karyawan" value="<?= (int) $form['id_karyawan'] ?>">
            <input type="hidden" name="tanggal" value="<?= h($tanggal) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Jam masuk</label>
                    <input type="time" name="jam_masuk" class="form-control" value="<?= h($form['jam_masuk']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Jam pulang</label>
                    <input type="time" name="jam_keluar" class="form-control" value="<?= h($form['jam_keluar']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan koreksi (wajib)</label>
                    <textarea name="catatan" rows="2" class="form-control" placeholder="Contoh: lupa scan, jam sesuai konfirmasi atasan" required><?= h($form['catatan']) ?></textarea>
                </div>
            </div>
            <p class="small text-secondary mt-2 mb-0">Status tepat waktu/terlambat dan normal/pulang cepat dihitung otomatis dari pengaturan jam kerja.</p>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Simpan koreksi</button>
                <a href="koreksi.php?tanggal=<?= h($tanggal) ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    <?php endif; ?>

    <!-- Daftar absensi -->
    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Lokasi</th>
                        <th>Catatan koreksi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$baris): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada karyawan aktif.</td></tr>
                <?php endif; ?>
                <?php foreach ($baris as $r): ?>
                    <tr>
                        <td><?= h($r['nama']) ?></td>
                        <td>
                            <?php if ($r['jam_masuk']): ?>
                                <?= h(substr($r['jam_masuk'], 0, 5)) ?>
                                <span class="badge text-bg-<?= $r['status_masuk'] === 'terlambat' ? 'warning' : 'success' ?>"><?= h(str_replace('_', ' ', $r['status_masuk'])) ?></span>
                            <?php else: ?>
                                <span class="text-secondary">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['jam_keluar']): ?>
                                <?= h(substr($r['jam_keluar'], 0, 5)) ?>
                                <span class="badge text-bg-<?= $r['status_keluar'] === 'pulang_cepat' ? 'warning' : 'success' ?>"><?= h(str_replace('_', ' ', $r['status_keluar'])) ?></span>
                            <?php else: ?>
                                <span class="text-secondary">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $r['lokasi_masuk'] === 'dalam_area' ? 'Dalam area' : '-' ?></td>
                        <td class="small"><?= $r['catatan_koreksi'] ? nl2br(h($r['catatan_koreksi'])) : '-' ?></td>
                        <td>
                            <a href="koreksi.php?tanggal=<?= h($tanggal) ?>&karyawan=<?= (int) $r['id_karyawan'] ?>" class="btn btn-outline-primary btn-sm">Koreksi</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>