<?php

$root = '../';
require_once $root . '/includes/auth_guard.php';
wajib_login('karyawan');

date_default_timezone_set('Asia/Jakarta');

// Proses data hasil scan
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['aksi'] ?? '') === 'absensi') {

    header('Content-Type: application/json; charset=utf-8');

    try {
        $id_karyawan = $_SESSION['id_user'];
        $kode = trim($_POST['kode'] ?? '');
        $lat = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $long = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
        $csrf = $_POST['csrf'] ?? '';

        if (!hash_equals($_SESSION['csrf_scan'], $csrf)) {
            throw new Exception('Permintaan tidak valid.');
        }

        if ($kode === '' || $lat === false || $long === false ||
            $lat === null || $long === null ||
            $lat < -90 || $lat > 90 ||
            $long < -180 || $long > 180) {
            throw new Exception('Kode QR atau lokasi tidak valid.');
        }

        // Cari QR Code hari ini
        $stmt = $pdo->prepare("
            SELECT * FROM kode_qr
            WHERE kode = ? AND tanggal = ?
            LIMIT 1
        ");
        $stmt->execute([$kode, date('Y-m-d')]);
        $qr = $stmt->fetch();

        if (!$qr) {
            throw new Exception('QR Code tidak valid atau sudah kedaluwarsa.');
        }

        // Ambil pengaturan kantor
        $stmt = $pdo->query("
            SELECT * FROM pengaturan
            ORDER BY id_pengaturan DESC
            LIMIT 1
        ");
        $pengaturan = $stmt->fetch();

        if (!$pengaturan) {
            throw new Exception('Pengaturan kantor belum tersedia.');
        }

        // Hitung jarak lokasi dengan rumus Haversine
        $lat_kantor = (float) $pengaturan['lat_kantor'];
        $long_kantor = (float) $pengaturan['long_kantor'];

        $earth = 6371000;

        $dLat = deg2rad($lat - $lat_kantor);
        $dLong = deg2rad($long - $long_kantor);

        $a = sin($dLat / 2) ** 2 +
             cos(deg2rad($lat_kantor)) *
             cos(deg2rad($lat)) *
             sin($dLong / 2) ** 2;

        $jarak = $earth * 2 * atan2(
            sqrt($a),
            sqrt(1 - $a)
        );

        $dalam_area = $jarak <= (int) $pengaturan['radius_meter'];

        if (!$dalam_area) {
            throw new Exception(
                'Lokasi kamu berada di luar area kantor. Jarak: ' .
                round($jarak) . ' meter.'
            );
        }

        $tanggal = date('Y-m-d');
        $jam_sekarang = date('H:i:s');

        $pdo->beginTransaction();

        // Ambil absensi hari ini
        $stmt = $pdo->prepare("
            SELECT * FROM absensi
            WHERE id_karyawan = ? AND tanggal = ?
            FOR UPDATE
        ");
        $stmt->execute([$id_karyawan, $tanggal]);
        $absensi = $stmt->fetch();

        if ($qr['jenis'] === 'masuk') {

            if ($absensi && $absensi['jam_masuk'] !== null) {
                throw new Exception('Kamu sudah melakukan absensi masuk.');
            }

            $batas_masuk = date(
                'H:i:s',
                strtotime($pengaturan['jam_masuk']) +
                ((int) $pengaturan['toleransi_menit'] * 60)
            );

            $status = $jam_sekarang <= $batas_masuk
                ? 'tepat_waktu'
                : 'terlambat';

            if ($absensi) {
                $stmt = $pdo->prepare("
                    UPDATE absensi SET
                        jam_masuk = ?,
                        status_masuk = ?,
                        lat_masuk = ?,
                        long_masuk = ?,
                        lokasi_masuk = 'dalam_area'
                    WHERE id_absensi = ?
                ");

                $stmt->execute([
                    $jam_sekarang,
                    $status,
                    $lat,
                    $long,
                    $absensi['id_absensi']
                ]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO absensi (
                        id_karyawan, tanggal, jam_masuk,
                        status_masuk, lat_masuk, long_masuk,
                        lokasi_masuk
                    ) VALUES (?, ?, ?, ?, ?, ?, 'dalam_area')
                ");

                $stmt->execute([
                    $id_karyawan,
                    $tanggal,
                    $jam_sekarang,
                    $status,
                    $lat,
                    $long
                ]);
            }

            $pesan = 'Absensi masuk berhasil dicatat.';

        } elseif ($qr['jenis'] === 'keluar') {

            if (!$absensi || !$absensi['jam_masuk']) {
                throw new Exception(
                    'Kamu harus melakukan absensi masuk terlebih dahulu.'
                );
            }

            if ($absensi['jam_keluar'] !== null) {
                throw new Exception('Kamu sudah melakukan absensi pulang.');
            }

            $status = $jam_sekarang >= $pengaturan['jam_pulang']
                ? 'normal'
                : 'pulang_cepat';

            $stmt = $pdo->prepare("
                UPDATE absensi SET
                    jam_keluar = ?,
                    status_keluar = ?,
                    lat_keluar = ?,
                    long_keluar = ?,
                    lokasi_keluar = 'dalam_area'
                WHERE id_absensi = ?
            ");

            $stmt->execute([
                $jam_sekarang,
                $status,
                $lat,
                $long,
                $absensi['id_absensi']
            ]);

            $pesan = 'Absensi pulang berhasil dicatat.';

        } else {
            throw new Exception('Jenis QR Code tidak dikenali.');
        }

        $pdo->commit();

        echo json_encode([
            'status' => true,
            'pesan' => $pesan,
            'jenis' => $qr['jenis'],
            'jam' => $jam_sekarang,
            'jarak' => round($jarak)
        ]);

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        http_response_code(400);

        echo json_encode([
            'status' => false,
            'pesan' => get_class($e) === 'Exception' ? $e->getMessage() : 'Terjadi kesalahan server.'
        ]);
    }

    exit;
}

// Token keamanan untuk request scan
if (empty($_SESSION['csrf_scan'])) {
    $_SESSION['csrf_scan'] = bin2hex(random_bytes(32));
}

$judul_halaman = 'Scan Absensi';
include $root . '/includes/header.php';
?>

<div class="container py-4">
    <div class="kartu">
        <h2 class="mb-2">Absensi QR Code</h2>

        <p>
            Selamat datang,
            <strong><?= h($_SESSION['nama']) ?></strong>
        </p>

        <div class="alert alert-info">
            Arahkan kamera ke QR Code yang ditampilkan oleh admin.
        </div>

        <div id="reader" style="max-width:500px;margin:auto;"></div>

        <div class="text-center mt-3">
            <button type="button" id="btn-mulai"
                    class="btn btn-primary">
                Mulai Scan
            </button>

            <button type="button" id="btn-stop"
                    class="btn btn-danger" disabled>
                Hentikan Kamera
            </button>
        </div>

        <div id="hasil" class="alert mt-3" hidden></div>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode"></script>

<script>
const URL_PROSES = <?= json_encode('scan.php') ?>;
const CSRF_TOKEN = <?= json_encode($_SESSION['csrf_scan']) ?>;
</script>

<script src="<?= $root ?>assets/js/scan.js"></script>

<?php include $root . '/includes/footer.php'; ?>