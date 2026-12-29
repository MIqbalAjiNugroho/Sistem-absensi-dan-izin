<?php
// Form login satu pintu, lalu arahkan sesuai peran (karyawan/admin)
// Akses: publik

$root = '../';

require '../includes/fungsi.php';
require '../config/koneksi.php';   // memulai sesi
require_once '../classes/User.php';

// Sudah login? langsung ke dashboard
if (isset($_SESSION['id_user'])) {
    redirect(url_dashboard($_SESSION['peran'], $root));
}

$error = '';

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM karyawan WHERE username = ? AND aktif = 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);   // cegah pembajakan sesi
        $_SESSION['id_user'] = $user['id_karyawan'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['peran']   = $user['peran'];
        $_SESSION['wajib_ganti'] = (bool) $user['wajib_ganti_password'];

        // Login pertama -> wajib ganti password
        if ($_SESSION['wajib_ganti']) {
            redirect('ganti_password.php');
        }
        redirect(User::buat($user)->halamanUtama($root));
    }
    $error = 'Username atau password salah, atau akun tidak aktif.';
}

$judul_halaman = 'Login';
include '../includes/header.php';
?>
<div class="d-flex flex-column align-items-center justify-content-center px-3 py-5 text-center"
     style="min-height: 92vh; background: linear-gradient(135deg, #0c1f3f, #14305c);">

    <!-- Judul di atas kartu -->
    <div class="text-white fw-bolder fs-3">Sistem Absensi dan Izin Karyawan</div>
    <div class="text-white small mb-4" style="opacity: .85;">Absensi scan QR dan pengajuan izin</div>

    <!-- Kartu putih -->
    <div class="card rounded-4 shadow border-0 w-100 p-4 text-start" style="max-width: 380px;">
        <h1 class="h5 fw-bold teks-navy mb-3">Masuk ke akun</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger small py-2"><?= h($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label for="username" class="form-label fw-medium small">Username</label>
                <input type="text" id="username" name="username" value="<?= h($_POST['username'] ?? '') ?>"
                       class="form-control form-control-lg rounded-3" required autofocus>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label fw-medium small">Password</label>
                <input type="password" id="password" name="password"
                       class="form-control form-control-lg rounded-3" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary btn-lg w-100 rounded-3 fw-semibold">Masuk</button>
        </form>
    </div>

    <a href="<?= $root ?>index.php" class="text-white small text-decoration-none mt-4">&larr; Kembali ke beranda</a>
</div>
<?php include '../includes/footer.php'; ?>