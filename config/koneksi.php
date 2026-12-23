<?php
// Koneksi database (PDO) dan sesi
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



$host = 'db.starshipcloud.my.id';
$port = '31016';
$db   = 'db_141a0be6';
$user = 'usr_141a0be6';
$pass = '4Ibe7qnhtt40a9JErD8Cg5nC';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Koneksi database gagal. Pastikan MySQL menyala dan nama database benar.');
}