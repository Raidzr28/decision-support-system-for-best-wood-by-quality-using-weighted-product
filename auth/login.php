<?php
session_start();
require_once '../config/database.php';
if (!empty($_SESSION['user_id'])) { header('Location: ../pages/dashboard.php'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$u]);
    $user = $stmt->fetch();
    if ($user && password_verify($p, $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['nama']     = $user['nama'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        header('Location: ../pages/dashboard.php');
        exit;
    }
    $err = 'Username atau kata sandi salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk · <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../assets/css/style.css?v=3">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <div class="brand">
            <div class="drop"><i class="fa-solid fa-droplet"></i></div>
            <div>
                <h1>SPK Air Mineral</h1>
                <span>Weighted Product</span>
            </div>
        </div>
        <div class="welcome">
            <h2>Selamat datang kembali</h2>
            <p>Masuk untuk mengelola pemilihan supplier air mineral di NAIR Distributor.</p>
        </div>
        <?php if ($err): ?><div class="alert err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        <form method="post">
            <div class="field">
                <label>Username</label>
                <input type="text" name="username" placeholder="admin" autofocus required>
            </div>
            <div class="field">
                <label>Kata Sandi</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button class="btn btn-primary" type="submit">Masuk →</button>
        </form>
        <p class="login-hint">Demo: <b>admin</b> / <b>admin123</b></p>
    </div>
</div>
</body>
</html>
