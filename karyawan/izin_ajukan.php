<?php
// Ajukan izin
// Akses: karyawan
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('karyawan');
date_default_timezone_set('Asia/Jakarta');

$error = [];

if (isset($_POST['ajukan'])) {
    $jenis   = $_POST['jenis_izin'] ?? '';
    $mulai   = $_POST['tanggal_mulai'] ?? '';
    $selesai = $_POST['tanggal_selesai'] ?? '';
    $alasan  = trim($_POST['alasan'] ?? '');
    $bukti   = null;

    if (!in_array($jenis, ['sakit', 'lainnya'], true)) $error[] = 'Jenis izin tidak valid.';
    if ($mulai < date('Y-m-d'))                        $error[] = 'Tanggal mulai tidak boleh sebelum hari ini.';
    if ($selesai < $mulai)                             $error[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    if ($alasan === '')                                $error[] = 'Alasan wajib diisi.';

    // Validasi file bukti (opsional)
    if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f   = $_FILES['bukti'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if ($f['error'] !== UPLOAD_ERR_OK)                           $error[] = 'Upload bukti gagal.';
        elseif ($f['size'] > 2 * 1024 * 1024)                        $error[] = 'Ukuran bukti maksimal 2 MB.';
        elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) $error[] = 'Bukti harus JPG, PNG, atau PDF.';
        else $bukti = bin2hex(random_bytes(8)) . '.' . $ext;
    }

    // Simpan jika semua valid
    if (!$error && $bukti && !@move_uploaded_file($f['tmp_name'], $root . 'uploads/bukti/' . $bukti)) {
        error_log('Upload bukti gagal: ' . (error_get_last()['message'] ?? 'tidak diketahui'));
        $error[] = 'Bukti gagal disimpan di server. Coba lagi atau hubungi admin.';
    }
    if (!$error) {
        $pdo->prepare("INSERT INTO izin (id_karyawan, jenis_izin, tanggal_mulai, tanggal_selesai, alasan, bukti_file)
                       VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$_SESSION['id_user'], $jenis, $mulai, $selesai, $alasan, $bukti]);
        $_SESSION['flash'] = 'Pengajuan izin berhasil dikirim.';
        header('Location: izin_ajukan.php');
        exit;
    }

}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$judul_halaman = 'Ajukan Izin';
include $root . 'includes/header.php';
?>
<div class="container py-4" style="max-width: 560px;">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <h1 class="h3 fw-bolder mt-2">Ajukan Izin</h1>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= h($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger mb-3">
            <?php foreach ($error as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="card rounded-4 shadow-sm border-0 p-3">
        <div class="mb-3">
            <label class="form-label">Jenis izin</label>
            <select name="jenis_izin" class="form-select">
                <option value="sakit" <?= ($_POST['jenis_izin'] ?? '') === 'sakit' ? 'selected' : '' ?>>Sakit</option>
                <option value="lainnya" <?= ($_POST['jenis_izin'] ?? '') === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal mulai</label>
            <input type="date" name="tanggal_mulai" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= h($_POST['tanggal_mulai'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Tanggal selesai</label>
            <input type="date" name="tanggal_selesai" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= h($_POST['tanggal_selesai'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Alasan</label>
            <textarea name="alasan" rows="3" class="form-control" required><?= h($_POST['alasan'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Bukti <span class="text-secondary small">(JPG, PNG, PDF, maks 2 MB, boleh kosong)</span></label>
            <input type="file" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
        </div>
        <button type="submit" name="ajukan" class="btn btn-primary">Kirim Pengajuan</button>
    </form>
</div>
<?php include $root . 'includes/footer.php'; ?>