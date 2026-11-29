<?php
// Riwayat dan status izin saya
// Akses: karyawan
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('karyawan');

// Ambil izin milik karyawan yang sedang login saja (terbaru di atas)
$q = $pdo->prepare("SELECT i.*, k.nama_kategori
                    FROM izin i
                    LEFT JOIN kategori_izin k ON k.id_kategori = i.id_kategori
                    WHERE i.id_karyawan = ?
                    ORDER BY i.tanggal_pengajuan DESC");
$q->execute([$_SESSION['id_user']]);
$daftar = $q->fetchAll();

$judul_halaman = 'Izin Saya';
include $root . 'includes/header.php';
?>
<div class="container py-4">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <div class="d-flex justify-content-between align-items-center mt-2 mb-3">
        <h1 class="h3 fw-bolder mb-0">Izin Saya</h1>
        <a href="izin_ajukan.php" class="btn btn-primary btn-sm">+ Ajukan Izin</a>
    </div>

    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Diajukan</th>
                        <th>Jenis</th>
                        <th>Tanggal izin</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th>Catatan admin</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$daftar): ?>
                    <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pengajuan izin.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $r): ?>
                    <?php
                    $warna = [
                        'menunggu'   => 'warning',
                        'disetujui'  => 'success',
                        'ditolak'    => 'danger',
                        'dibatalkan' => 'secondary',
                    ][$r['status']] ?? 'secondary';
                    ?>
                    <tr>
                        <td><?= h(date('d/m/Y H:i', strtotime($r['tanggal_pengajuan']))) ?></td>
                        <td>
                            <?= h(ucfirst($r['jenis_izin'])) ?>
                            <?php if ($r['nama_kategori']): ?>
                                <div class="small text-secondary"><?= h($r['nama_kategori']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= h($r['tanggal_mulai']) ?> s/d <?= h($r['tanggal_selesai']) ?></td>
                        <td><?= h($r['alasan']) ?></td>
                        <td>
                            <?php if ($r['bukti_file']): ?>
                                <a href="<?= $root ?>uploads/bukti/<?= h($r['bukti_file']) ?>" target="_blank">Lihat</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge text-bg-<?= $warna ?>"><?= h($r['status']) ?></span>
                            <?php if ($r['tanggal_diproses']): ?>
                                <div class="small text-secondary"><?= h(date('d/m/Y', strtotime($r['tanggal_diproses']))) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= $r['catatan_admin'] ? h($r['catatan_admin']) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>