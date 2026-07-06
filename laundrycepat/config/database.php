<?php
// config/database.php

$host = '127.0.0.1';
$db   = 'laundrycepat';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Attempt connecting to the specific database
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // If the database does not exist, try to connect without db specified (useful for setup.php)
    try {
        $pdo_raw = new PDO("mysql:host=$host;charset=$charset", $user, $pass, $options);
    } catch (\PDOException $e2) {
        $pdo_error = "Koneksi database gagal. Pastikan Laragon/MySQL sudah aktif. Error: " . $e2->getMessage();
    }
}

// Global helper functions
if (!isset($_SESSION)) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isCustomer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'customer';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>
