<?php
/** auth.php — proteksi sesi untuk halaman yang butuh login. */
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}
$currentUser = [
    'nama'     => $_SESSION['nama']     ?? 'Pengguna',
    'username' => $_SESSION['username'] ?? '',
    'role'     => $_SESSION['role']     ?? 'admin',
];
