<?php
/**
 * seed_password.php — jalankan SEKALI di browser setelah import database.sql
 * untuk mengeset hash kata sandi yang valid (admin123), lalu hapus file ini.
 */
require_once '../config/database.php';
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'")->execute([$hash]);
echo "Kata sandi admin berhasil diset ke 'admin123'. Silakan hapus file ini lalu login.";
