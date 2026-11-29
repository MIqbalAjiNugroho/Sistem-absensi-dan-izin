<?php
// Persetujuan izin karyawan
// Akses: admin
$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');
date_default_timezone_set('Asia/Jakarta');

// ===== Proses setuju / tolak (form dikirim lewat POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_izin = (int) ($_POST['id_izin'] ?? 0);
    $aksi    = $_POST['aksi'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if ($id_izin > 0 && in_array($aksi, ['setuju', 'tolak'], true)) {
        $status = $aksi === 'setuju' ? 'disetujui' : 'ditolak';

        // Hanya izin yang masih 'menunggu' yang boleh diproses (cegah proses dua kali)
        $q = $pdo->prepare("UPDATE izin
                            SET status = ?, catatan_admin = ?, id_admin = ?, tanggal_diproses = NOW()
                            WHERE id_izin = ? AND status = 'menunggu'");
        $q->execute([$status, $catatan, $_SESSION['id_user'], $id_izin]);

        $_SESSION['flash'] = $q->rowCount() > 0
            ? ['success', 'Izin berhasil ' . $status . '.']
            : ['warning', 'Izin tidak ditemukan atau sudah diproses.'];
    }
    // Redirect agar refresh halaman tidak mengirim ulang form
    header('Location: izin_persetujuan.php');
    exit;
}

// ===== Ambil data =====
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$menunggu = $pdo->query("SELECT i.*, u.nama, k.nama_kategori
                         FROM izin i
                         JOIN karyawan u ON u.id_karyawan = i.id_karyawan
                         LEFT JOIN kategori_izin k ON k.id_kategori = i.id_kategori
                         WHERE i.status = 'menunggu'
                         ORDER BY i.id_izin ASC")->fetchAll();

$riwayat = $pdo->query("SELECT i.*, u.nama, k.nama_kategori
                        FROM izin i
                        JOIN karyawan u ON u.id_karyawan = i.id_karyawan
                        LEFT JOIN kategori_izin k ON k.id_kategori = i.id_kategori
                        WHERE i.status <> 'menunggu'
                        ORDER BY i.tanggal_diproses DESC
                        LIMIT 20")->fetchAll();

// ===== Tampilan halaman =====
$judul_halaman = 'Persetujuan Izin';
include $root . 'includes/header.php';
?>
<div class="container py-4">
    <a href="dashboard.php" class="small text-secondary text-decoration-none">&larr; Kembali ke dashboard</a>
    <h1 class="h3 fw-bolder mt-2">Persetujuan Izin</h1>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash[0]) ?>" role="alert"><?= h($flash[1]) ?></div>
    <?php endif; ?>

    <h2 class="h5 mt-4">Menunggu persetujuan (<?= count($menunggu) ?>)</h2>
    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Alasan</th>
                        <th>Bukti</th>
                        <th style="min-width: 260px;">Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$menunggu): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">Tidak ada pengajuan yang menunggu.</td></tr>
                <?php endif; ?>
                <?php foreach ($menunggu as $r): ?>
                    <tr>
                        <td><?= h($r['nama']) ?></td>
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
                            <form method="post">
                                <input type="hidden" name="id_izin" value="<?= (int) $r['id_izin'] ?>">
                                <input type="text" name="catatan" class="form-control form-control-sm mb-2" placeholder="Catatan (opsional)">
                                <button type="submit" name="aksi" value="setuju" class="btn btn-success btn-sm">Setujui</button>
                                <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Tolak</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <h2 class="h5 mt-4">Riwayat terakhir</h2>
    <div class="card rounded-4 shadow-sm border-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Karyawan</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$riwayat): ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada riwayat.</td></tr>
                <?php endif; ?>
                <?php foreach ($riwayat as $r): ?>
                    <?php
                    $warna = ['disetujui' => 'success', 'ditolak' => 'danger'][$r['status']] ?? 'secondary';
                    ?>
                    <tr>
                        <td><?= h($r['nama']) ?></td>
                        <td>
                            <?= h(ucfirst($r['jenis_izin'])) ?>
                            <?php if ($r['nama_kategori']): ?>
                                <div class="small text-secondary"><?= h($r['nama_kategori']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= h($r['tanggal_mulai']) ?> s/d <?= h($r['tanggal_selesai']) ?></td>
                        <td><span class="badge text-bg-<?= $warna ?>"><?= h($r['status']) ?></span></td>
                        <td><?= h($r['catatan_admin']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include $root . 'includes/footer.php'; ?>