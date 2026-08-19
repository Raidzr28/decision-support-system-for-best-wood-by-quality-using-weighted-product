<?php
/**
 * header.php — kerangka layout (navbar atas horizontal + konten).
 * Variabel yang diharapkan sebelum include:
 *   $pageTitle, $pageDesc, $activeMenu, $currentUser
 */
$active = $activeMenu ?? '';
function navItem($key, $active, $href, $icon, $text) {
    $cls = $key === $active ? 'active' : '';
    echo "<a class='$cls' href='$href'><span class='ic'>$icon</span> $text</a>";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? APP_NAME) ?> · <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../assets/css/style.css?v=7">
    <script src="../assets/js/app.js?v=1"></script>
</head>
<body>
<div class="shell">
    <header class="topnav">
        <div class="brand">
            <div class="drop"><i class="fa-solid fa-droplet"></i></div>
            <div>
                <h1>SPK Air Mineral</h1>
                <span>Weighted Product</span>
            </div>
        </div>

        <button class="menu-toggle" type="button" onclick="document.getElementById('mainnav').classList.toggle('open')"><i class="fa-solid fa-bars"></i></button>

        <nav class="nav" id="mainnav">
            <?php
            navItem('dashboard',   $active, 'dashboard.php',   '<i class="fa-solid fa-gauge-high"></i>',    'Dashboard');
            navItem('kriteria',    $active, 'kriteria.php',    '<i class="fa-solid fa-list-check"></i>',    'Data Kriteria');
            navItem('alternatif',  $active, 'alternatif.php',  '<i class="fa-solid fa-building"></i>',      'Data Supplier');
            navItem('penilaian',   $active, 'penilaian.php',   '<i class="fa-solid fa-calculator"></i>',    'Penilaian &amp; Hitung');
            navItem('hasil',       $active, 'hasil.php',       '<i class="fa-solid fa-trophy"></i>',        'Hasil &amp; Ranking');
            ?>
        </nav>

        <div class="user-chip">
            <div class="av"><?= strtoupper(substr($currentUser['nama'], 0, 1)) ?></div>
            <div>
                <b><?= htmlspecialchars($currentUser['nama']) ?></b>
                <small><?= htmlspecialchars(ucfirst($currentUser['role'])) ?> · <a href="../auth/logout.php" style="color:var(--cyan)">Keluar</a></small>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="page-head">
            <h2><?= htmlspecialchars($pageTitle ?? '') ?></h2>
            <?php if (!empty($pageDesc)): ?><p><?= htmlspecialchars($pageDesc) ?></p><?php endif; ?>
        </div>
