<?php
// Kelola data karyawan
// Akses: admin
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');
date_default_timezone_set('Asia/Jakarta');

$error = [];

// ===== Proses form (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    // --- Tambah / ubah karyawan ---
    if ($aksi === 'simpan') {
        $id       = (int) ($_POST['id_karyawan'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $peran    = $_POST['peran'] ?? 'karyawan';
        $masuk    = $_POST['tanggal_masuk'] ?? '';
        $saldo    = (int) ($_POST['saldo_cuti'] ?? 0);

        if ($nama === '')                                       $error[] = 'Nama wajib diisi.';
        if ($username === '')                                   $error[] = 'Username wajib diisi.';
        if (!in_array($peran, ['karyawan', 'admin'], true))     $error[] = 'Peran tidak valid.';
        if ($masuk === '')                                      $error[] = 'Tanggal masuk wajib diisi.';
        if ($saldo < 0)                                         $error[] = 'Saldo cuti tidak boleh negatif.';
        if ($id === 0 && strlen($password) < 6)                 $error[] = 'Password awal minimal 6 karakter.';
        if ($id > 0 && $password !== '' && strlen($password) < 6) $error[] = 'Password baru minimal 6 karakter.';

        if (!$error) {
            try {
                if ($id === 0) {
                    // Karyawan baru: wajib_ganti_password dan aktif otomatis bernilai 1
                    $pdo->prepare("INSERT INTO karyawan (nama, username, password, peran, tanggal_masuk, saldo_cuti)
                                   VALUES (?, ?, ?, ?, ?, ?)")
                        ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $peran, $masuk, $saldo]);
                    $_SESSION['flash'] = ['success', 'Karyawan baru berhasil ditambahkan.'];
                } else {
                    if ($password !== '') {
                        // Password diisi = reset password, karyawan wajib menggantinya saat login
                        $pdo->prepare("UPDATE karyawan
                                       SET nama = ?, username = ?, peran = ?, tanggal_masuk = ?, saldo_cuti = ?,
                                           password = ?, wajib_ganti_password = 1
                                       WHERE id_karyawan = ?")
                            ->execute([$nama, $username, $peran, $masuk, $saldo, password_hash($password, PASSWORD_DEFAULT), $id]);
                    } else {
                        $pdo->prepare("UPDATE karyawan
                                       SET nama = ?, username = ?, peran = ?, tanggal_masuk = ?, saldo_cuti = ?
                                       WHERE id_karyawan = ?")
                            ->execute([$nama, $username, $peran, $masuk, $saldo, $id]);
                    }
                    $_SESSION['flash'] = ['success', 'Data karyawan berhasil diperbarui.'];
                }
                header('Location: karyawan.php');
                exit;
            } catch (PDOException $e) {
                // Kode 23000 = pelanggaran UNIQUE (username kembar)
                if ($e->getCode() === '23000') {
                    $error[] = 'Username sudah dipakai karyawan lain.';
                } else {
                    throw $e;
                }
            }
        }
    }

    // --- Aktifkan / hapus akun ---
    if ($aksi === 'aktif') {
        $id = (int) ($_POST['id_karyawan'] ?? 0);

        $q = $pdo->prepare("SELECT peran, aktif FROM karyawan WHERE id_karyawan = ?");
        $q->execute([$id]);
        $akun = $q->fetch();

        if ($id === (int) $_SESSION['id_user']) {
            $_SESSION['flash'] = ['warning', 'Anda tidak bisa menghapus akun sendiri.'];
        } elseif (!$akun) {
            $_SESSION['flash'] = ['warning', 'Akun tidak ditemukan.'];
        } elseif (!$akun['aktif']) {
            $pdo->prepare("UPDATE karyawan SET aktif = 1 WHERE id_karyawan = ?")->execute([$id]);
            $_SESSION['flash'] = ['success', 'Akun diaktifkan kembali.'];
        } elseif ($akun['peran'] === 'admin') {
            $_SESSION['flash'] = ['warning', 'Akun admin tidak bisa dihapus.'];
        } else {
            try {
                // Hapus data terkait dulu, baru akunnya
                $pdo->beginTransaction();
                $pdo->prepare("DELETE FROM absensi WHERE id_karyawan = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM izin WHERE id_karyawan = ?")->execute([$id]);
                $pdo->prepare("DELETE FROM karyawan WHERE id_karyawan = ?")->execute([$id]);
                $pdo->commit();
                $_SESSION['flash'] = ['success', 'Akun berhasil dihapus.'];
            } catch (PDOException $e) {
                $pdo->rollBack();
                error_log($e->getMessage());
                $_SESSION['flash'] = ['danger', 'Akun gagal dihapus karena masih dipakai data lain.'];
            }
        }
        header('Location: karyawan.php');
        exit;
    }
}

// ===== Data untuk form (tambah atau edit) =====
$form = [
    'id_karyawan'   => 0,
    'nama'          => '',
    'username'      => '',
    'peran'         => 'karyawan',
    'tanggal_masuk' => date('Y-m-d'),
    'saldo_cuti'    => 12,
];
if (isset($_GET['edit'])) {
    $q = $pdo->prepare("SELECT id_karyawan, nama, username, peran, tanggal_masuk, saldo_cuti
                        FROM karyawan WHERE id_karyawan = ?");
    $q->execute([(int) $_GET['edit']]);
    $row = $q->fetch();
    if ($row) {
        $form = $row;
    }
}
// Jika validasi gagal, tampilkan kembali isian yang tadi diketik
if ($error) {
    $form = [
        'id_karyawan'   => $id,
        'nama'          => $nama,
        'username'      => $username,
        'peran'         => $peran,
        'tanggal_masuk' => $masuk,
        'saldo_cuti'    => $saldo,
    ];
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$daftar = $pdo->query("SELECT id_karyawan, nama, username, peran, tanggal_masuk, saldo_cuti, aktif
                       FROM karyawan
                       ORDER BY aktif DESC, nama ASC")->fetchAll();

$sedang_edit = (int) $form['id_karyawan'] > 0;

// ===== Tampilan halaman =====
$judul_halaman = 'Kelola Karyawan';
include $root . 'includes/header.php';
?>
<div class="container py-4">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <h1 class="h3 fw-bolder mt-2">Kelola Karyawan</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash[0]) ?>" role="alert"><?= h($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?php foreach ($error as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Form tambah / ubah -->
    <form method="post" class="card rounded-4 shadow-sm border-0 p-3 mb-4">
        <h2 class="h5"><?= $sedang_edit ? 'Ubah karyawan' : 'Tambah karyawan' ?></h2>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_karyawan" value="<?= (int) $form['id_karyawan'] ?>">

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nama</label>
                <input type="text" name="nama" class="form-control" value="<?= h($form['nama']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="<?= h($form['username']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">
                    <?= $sedang_edit ? 'Password baru (kosongkan jika tidak diubah)' : 'Password awal' ?>
                </label>
                <input type="password" name="password" class="form-control" autocomplete="new-password" <?= $sedang_edit ? '' : 'required' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label">Peran</label>
                <select name="peran" class="form-select">
                    <option value="karyawan" <?= $form['peran'] === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                    <option value="admin" <?= $form['peran'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Tanggal masuk</label>
                <input type="date" name="tanggal_masuk" class="form-control" value="<?= h($form['tanggal_masuk']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Saldo cuti (hari)</label>
                <input type="number" name="saldo_cuti" min="0" class="form-control" value="<?= (int) $form['saldo_cuti'] ?>" required>
            </div>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary"><?= $sedang_edit ? 'Simpan perubahan' : 'Tambah karyawan' ?></button>
            <?php if ($sedang_edit): ?>
                <a href="karyawan.php" class="btn btn-outline-secondary">Batal</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Daftar karyawan -->
    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Tanggal masuk</th>
                        <th>Saldo cuti</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $r): ?>
                    <tr class="<?= $r['aktif'] ? '' : 'text-secondary' ?>">
                        <td><?= h($r['nama']) ?></td>
                        <td><?= h($r['username']) ?></td>
                        <td><?= h(ucfirst($r['peran'])) ?></td>
                        <td><?= h($r['tanggal_masuk']) ?></td>
                        <td><?= (int) $r['saldo_cuti'] ?> hari</td>
                        <td>
                            <span class="badge text-bg-<?= $r['aktif'] ? 'success' : 'secondary' ?>">
                                <?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td class="d-flex gap-2">
                            <a href="karyawan.php?edit=<?= (int) $r['id_karyawan'] ?>" class="btn btn-outline-primary btn-sm">Ubah</a>
                            <form method="post" onsubmit="return confirm('<?= $r['aktif'] ? 'Akun ini akan DIHAPUS PERMANEN beserta absensi dan izinnya. Lanjutkan?' : 'Aktifkan akun ini?' ?>');">
                                <input type="hidden" name="aksi" value="aktif">
                                <input type="hidden" name="id_karyawan" value="<?= (int) $r['id_karyawan'] ?>">
                                <button type="submit" class="btn btn-outline-<?= $r['aktif'] ? 'danger' : 'success' ?> btn-sm">
                                    <?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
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