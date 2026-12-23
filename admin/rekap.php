<?php
// Rekap absensi -> unduh Excel (.xlsx)
// Akses: admin
// Pakai: admin/rekap.php  (semua data)  atau  admin/rekap.php?bulan=2026-12

$root = '../';
require_once $root . 'includes/auth_guard.php';
wajib_login('admin');
require_once $root . 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// 1. Ambil data (koneksi $pdo sudah tersedia dari auth_guard.php)
$bulan = $_GET['bulan'] ?? '';
$sql = "SELECT k.nama, a.tanggal, a.jam_masuk, a.jam_keluar, a.status_masuk, a.status_keluar
        FROM absensi a
        JOIN karyawan k ON k.id_karyawan = a.id_karyawan";
$param = [];
if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
    $sql .= " WHERE DATE_FORMAT(a.tanggal, '%Y-%m') = ?";
    $param[] = $bulan;
}
$sql .= " ORDER BY a.tanggal DESC, k.nama ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($param);
$data = $stmt->fetchAll();

// 2. Buat spreadsheet dan isi header
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Rekap Absensi');
foreach (['Nama', 'Tanggal', 'Jam Masuk', 'Jam Pulang', 'Status Masuk', 'Status Pulang'] as $i => $judul) {
    $sheet->setCellValue([$i + 1, 1], $judul);
}
$sheet->getStyle('A1:F1')->getFont()->setBold(true);

// 3. Isi data mulai baris 2
$baris = 2;
foreach ($data as $row) {
    $sheet->setCellValue('A' . $baris, $row['nama']);
    $sheet->setCellValue('B' . $baris, $row['tanggal']);
    $sheet->setCellValue('C' . $baris, $row['jam_masuk']);
    $sheet->setCellValue('D' . $baris, $row['jam_keluar']);
    $sheet->setCellValue('E' . $baris, $row['status_masuk']);
    $sheet->setCellValue('F' . $baris, $row['status_keluar']);
    $baris++;
}
foreach (range('A', 'F') as $kol) {
    $sheet->getColumnDimension($kol)->setAutoSize(true);
}

// 4. Kirim sebagai file unduhan
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="rekap_absensi' . ($bulan ? '_' . $bulan : '') . '.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;