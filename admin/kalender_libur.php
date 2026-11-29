<?php
// Kalender libur
// Akses: admin
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');
date_default_timezone_set('Asia/Jakarta');

$error = [];
$nama_hari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

// ===== Proses form (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // --- Tambah hari libur ---
    if ($aksi === 'tambah') {
        $tgl = $_POST['tanggal'] ?? '';
        $ket = trim($_POST['keterangan'] ?? '');

        // Pastikan tanggal benar-benar ada di kalender
        $d = DateTime::createFromFormat('Y-m-d', $tgl);
        if (!$d || $d->format('Y-m-d') !== $tgl) $error[] = 'Tanggal tidak valid.';
        if ($ket === '')                          $error[] = 'Keterangan wajib diisi.';
        if (mb_strlen($ket) > 150)                $error[] = 'Keterangan maksimal 150 karakter.';

        if (!$error) {
            try {
                $pdo->prepare('INSERT INTO kalender_libur (id_admin, tanggal, keterangan) VALUES (?, ?, ?)')
                    ->execute([$_SESSION['id_user'], $tgl, $ket]);
                $_SESSION['flash'] = ['success', 'Hari libur berhasil ditambahkan.'];
                header('Location: kalender_libur.php?tahun=' . $d->format('Y'));
                exit;
            } catch (PDOException $e) {
                // Kode 23000 = pelanggaran UNIQUE (tanggal sudah terdaftar)
                if ($e->getCode() === '23000') {
                    $error[] = 'Tanggal itu sudah terdaftar sebagai hari libur.';
                } else {
                    throw $e;
                }
            }
        }
    }

    // --- Hapus hari libur ---
    if ($aksi === 'hapus') {
        $id = (int) ($_POST['id_libur'] ?? 0);
        $q  = $pdo->prepare('DELETE FROM kalender_libur WHERE id_libur = ?');
        $q->execute([$id]);
        $_SESSION['flash'] = $q->rowCount() > 0
            ? ['success', 'Hari libur dihapus.']
            : ['warning', 'Data tidak ditemukan.'];
        header('Location: kalender_libur.php?tahun=' . (int) ($_POST['tahun'] ?? date('Y')));
        exit;
    }
}

// ===== Ambil data =====
$tahun = (int) ($_GET['tahun'] ?? date('Y'));
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int) date('Y');
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$q = $pdo->prepare('SELECT * FROM kalender_libur WHERE YEAR(tanggal) = ? ORDER BY tanggal ASC');
$q->execute([$tahun]);
$daftar = $q->fetchAll();

// ===== Tampilan halaman =====
$judul_halaman = 'Kalender Libur';
include $root . 'includes/header.php';
?>
<div class="container py-4" style="max-width: 800px;">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <h1 class="h3 fw-bolder mt-2">Kalender Libur</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash[0]) ?>" role="alert"><?= h($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php foreach ($error as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Form tambah -->
    <form method="post" class="card rounded-4 shadow-sm border-0 p-3 mb-4">
        <h2 class="h5">Tambah hari libur</h2>
        <input type="hidden" name="aksi" value="tambah">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= h($_POST['tanggal'] ?? '') ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Keterangan</label>
                <input type="text" name="keterangan" maxlength="150" class="form-control" placeholder="Contoh: Hari Raya Natal" value="<?= h($_POST['keterangan'] ?? '') ?>" required>
            </div>
        </div>
        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Tambah</button>
        </div>
    </form>

    <!-- Filter tahun -->
    <form method="get" class="d-flex gap-2 align-items-center mb-3">
        <label class="form-label mb-0">Tahun</label>
        <select name="tahun" class="form-select w-auto" onchange="this.form.submit()">
            <?php for ($t = (int) date('Y') - 1; $t <= (int) date('Y') + 2; $t++): ?>
                <option value="<?= $t ?>" <?= $t === $tahun ? 'selected' : '' ?>><?= $t ?></option>
            <?php endfor; ?>
        </select>
    </form>

    <!-- Daftar hari libur -->
    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$daftar): ?>
                    <tr><td colspan="4" class="text-center text-secondary py-4">Belum ada hari libur di tahun <?= $tahun ?>.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $r): ?>
                    <tr class="<?= $r['tanggal'] < date('Y-m-d') ? 'text-secondary' : '' ?>">
                        <td><?= h(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
                        <td><?= h($nama_hari[(int) date('N', strtotime($r['tanggal']))]) ?></td>
                        <td><?= h($r['keterangan']) ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Hapus hari libur ini?');">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id_libur" value="<?= (int) $r['id_libur'] ?>">
                                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>