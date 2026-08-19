<?php
/**
 * Koneksi Database (PHP Native - PDO)
 * SPK Pemilihan Supplier Air Mineral - Metode Weighted Product
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'spk_wp_nair');
define('DB_USER', 'root');   // sesuaikan
define('DB_PASS', '');       // sesuaikan

define('APP_NAME', 'SPK Supplier Air Mineral');
define('APP_SUB',  'Metode Weighted Product · NAIR Distributor');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}
