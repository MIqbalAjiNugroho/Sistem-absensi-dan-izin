<?php
// Koneksi database (PDO) dan sesi
ini_set('display_errors', '0');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$file = __DIR__ . '/../.env';
$env  = is_file($file) ? parse_ini_file($file) : getenv();
require_once __DIR__ . '/../classes/Database.php';

try {
    $pdo = (new Database($env))->getKoneksi();
} catch (PDOException $e) {
    die('Koneksi database gagal. Pastikan MySQL menyala dan nama database benar.');
}