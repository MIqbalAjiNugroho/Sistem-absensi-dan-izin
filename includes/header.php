<?php
// Pembuka halaman: <head>, Bootstrap, style.css, dan (khusus admin) sidebar
// Akses: internal
$akar = $root ?? '';   // awalan alamat: '' (folder utama) atau '../' (di dalam folder)
$judul_halaman = $judul_halaman ?? 'Beranda';

$login         = isset($_SESSION['id_user']);
$pakai_sidebar = $login && ($_SESSION['peran'] ?? '') === 'admin';   // karyawan tetap pakai navbar atas
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman) ?> | Sistem Absensi dan Izin</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $akar ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $pakai_sidebar ? '' : 'd-flex flex-column min-vh-100' ?>">

<?php if ($pakai_sidebar): ?>
<?php
    $halaman_ini = basename($_SERVER['SCRIPT_NAME']);
       $menu_samping = array_merge(
        [['Dashboard', url_dashboard($_SESSION['peran']), '🏠']],
        daftar_menu($_SESSION['peran'])
    );
?>
<div class="d-flex min-vh-100">

    <!-- Sidebar: tetap di kiri di layar lebar, jadi menu geser di HP -->
    <aside class="sidebar-lebar flex-shrink-0">
        <div class="offcanvas-md offcanvas-start" tabindex="-1" id="sidebar" style="--bs-offcanvas-bg: #0c1f3f; --bs-offcanvas-width: 250px;">
            <div class="offcanvas-header">
                <span class="text-white fw-bold">Absensi &amp; Izin</span>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column p-3 h-100">
                <div class="text-white fw-bold mb-3 px-2 d-none d-md-block">Absensi &amp; Izin</div>

                <?php foreach ($menu_samping as $m):
                    $alamat = $akar . $m[1];
                    $aktif  = basename($m[1]) === $halaman_ini; ?>
                    <a href="<?= $alamat ?>" class="menu-samping <?= $aktif ? 'aktif' : '' ?>">
                       <span><?= $m[2] ?? '▪' ?></span><?= h($m[0]) ?>
                    </a>
                <?php endforeach; ?>

                <div class="mt-auto pt-3">
                    <div class="px-2 small text-white"><?= h($_SESSION['nama'] ?? '') ?></div>
                    <div class="px-2 small mb-2" style="color: #94a3b8;"><?= h($_SESSION['peran'] ?? '') ?></div>
                    <a href="<?= $akar ?>auth/logout.php" class="btn btn-primary btn-sm w-100 fw-semibold">Logout</a>
                </div>
            </div>
        </div>
    </aside>

    <div class="flex-grow-1" style="min-width: 0;">
        <!-- Bar atas khusus HP -->
        <div class="d-md-none nav-navy px-3 py-2 d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-primary fw-bold" data-bs-toggle="offcanvas" data-bs-target="#sidebar">&#9776; Menu</button>
            <span class="text-white fw-semibold small">Absensi &amp; Izin</span>
        </div>
        <main>

<?php else: ?>
<?php if ($login): ?>
<nav class="navbar nav-navy">
    <div class="container d-flex justify-content-end align-items-center gap-3 small">
        <span class="badge rounded-pill pil-navy px-3 py-2">
            <?= htmlspecialchars($_SESSION['nama'] ?? '') ?> &middot; <?= htmlspecialchars($_SESSION['peran'] ?? '') ?>
        </span>
        <a href="<?= $akar ?>auth/logout.php" class="btn btn-primary btn-sm fw-semibold">Logout</a>
    </div>
</nav>
<?php endif; ?>
<main class="flex-grow-1">
<?php endif; ?>