<?php

$root = '../';

require_once $root . '/includes/auth_guard.php';
wajib_login('admin');

require_once $root . '/vendor/autoload.php';

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\Writer\PngWriter;

date_default_timezone_set('Asia/Jakarta');

$tanggal = date('Y-m-d');
$id_admin = $_SESSION['id_user'];

// Menentukan sesi yang ditampilkan
$sesi = $_GET['sesi'] ?? 'masuk';

if (!in_array($sesi, ['masuk', 'keluar'], true)) {
    $sesi = 'masuk';
}

$error = null;
$gambar_qr = null;

try {

    // Mengambil QR berdasarkan tanggal dan sesi
    $stmt = $pdo->prepare("
        SELECT kode
        FROM kode_qr
        WHERE tanggal = ? AND jenis = ?
        LIMIT 1
    ");

    $stmt->execute([$tanggal, $sesi]);

    $data = $stmt->fetch();

    if ($data) {

        $kode = $data['kode'];

    } else {

        // Membuat token QR baru
        $kode = bin2hex(random_bytes(32));

        $stmt = $pdo->prepare("
            INSERT INTO kode_qr
            (id_admin, tanggal, jenis, kode)
            VALUES (?, ?, ?, ?)
        ");

        $stmt->execute([
            $id_admin,
            $tanggal,
            $sesi,
            $kode
        ]);

    }

    // Membuat gambar QR
    $result = (new Builder(
        writer: new PngWriter(),
        data: $kode,
        encoding: new Encoding('UTF-8'),
        size: 400,
        margin: 15
    ))->build();

    $gambar_qr = $result->getDataUri();

} catch (Throwable $e) {

    error_log($e->getMessage());

    $error = 'Gagal membuat QR Code. Periksa database dan library QR Code.';

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Display QR Absensi</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>

        body {
            margin: 0;
            background: #f1f5f9;
            font-family: Arial, sans-serif;
        }

        .header {
            background: #0f172a;
            color: white;
            text-align: center;
            padding: 25px;
        }

        .header h1 {
            font-size: 30px;
            font-weight: bold;
        }

        .waktu {
            color: #cbd5e1;
            font-size: 18px;
        }

        .container-qr {
            min-height: 65vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .qr-card {
            background: white;
            width: 100%;
            max-width: 550px;
            padding: 35px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 25px rgba(0,0,0,.08);
        }

        .qr-card img {
            width: 100%;
            max-width: 400px;
            display: block;
            margin: 20px auto;
        }

        .masuk {
            color: #16a34a;
        }

        .keluar {
            color: #2563eb;
        }

        .pilihan-sesi {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .footer {
            text-align: center;
            color: #64748b;
            padding: 20px;
        }

        @media (max-width: 600px) {

            .header h1 {
                font-size: 23px;
            }

            .qr-card {
                padding: 20px;
            }

        }

    </style>

</head>

<body>

    <!-- HEADER -->

    <div class="header">

        <h1>SISTEM ABSENSI KARYAWAN</h1>

        <p>Silakan scan QR Code menggunakan HP Anda</p>

        <div class="waktu">

            <span id="tanggal"></span>

            |

            <span id="jam"></span>

        </div>

    </div>


    <!-- PILIHAN SESI -->

    <div class="pilihan-sesi">

        <a href="?sesi=masuk"
           class="btn btn-lg <?= $sesi === 'masuk' ? 'btn-success' : 'btn-outline-success' ?>">

            ABSENSI MASUK

        </a>

        <a href="?sesi=keluar"
           class="btn btn-lg <?= $sesi === 'keluar' ? 'btn-primary' : 'btn-outline-primary' ?>">

            ABSENSI PULANG

        </a>

    </div>


    <!-- QR CODE -->

    <div class="container-qr">

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php else: ?>

            <div class="qr-card">

                <?php if ($sesi === 'masuk'): ?>

                    <h2 class="masuk fw-bold">
                        ABSENSI MASUK
                    </h2>

                    <p class="text-secondary">
                        Scan QR Code untuk mencatat jam masuk.
                    </p>

                    <img src="<?= htmlspecialchars($gambar_qr) ?>"
                         alt="QR Absensi Masuk">

                    <span class="badge bg-success fs-6">
                        SESI MASUK
                    </span>

                <?php else: ?>

                    <h2 class="keluar fw-bold">
                        ABSENSI PULANG
                    </h2>

                    <p class="text-secondary">
                        Scan QR Code untuk mencatat jam pulang.
                    </p>

                    <img src="<?= htmlspecialchars($gambar_qr) ?>"
                         alt="QR Absensi Pulang">

                    <span class="badge bg-primary fs-6">
                        SESI PULANG
                    </span>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>


    <!-- FOOTER -->

    <div class="footer">

        <p>
            Pastikan GPS HP aktif sebelum melakukan absensi.
        </p>

        <button class="btn btn-dark"
                onclick="layarPenuh()">

            Mode Fullscreen

        </button>

        <a href="<?= $root ?>/admin/dashboard.php"
           class="btn btn-secondary">

            Kembali ke Dashboard

        </a>

    </div>


    <script>

        function updateWaktu() {

            const sekarang = new Date();

            document.getElementById('tanggal').textContent =
                sekarang.toLocaleDateString('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });

            document.getElementById('jam').textContent =
                sekarang.toLocaleTimeString('id-ID');

        }

        function layarPenuh() {

            if (!document.fullscreenElement) {

                document.documentElement.requestFullscreen();

            } else {

                document.exitFullscreen();

            }

        }

        updateWaktu();

        setInterval(updateWaktu, 1000);

    </script>

</body>

</html>