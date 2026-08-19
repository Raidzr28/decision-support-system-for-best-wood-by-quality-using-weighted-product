<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/wp_engine.php';

$jmlKriteria   = $pdo->query("SELECT COUNT(*) FROM kriteria")->fetchColumn();
$jmlAlternatif = $pdo->query("SELECT COUNT(*) FROM alternatif")->fetchColumn();
$jmlPenilaian  = $pdo->query("SELECT COUNT(*) FROM penilaian")->fetchColumn();
$wp = hitungWP($pdo);
$top = $wp['ranking'][0] ?? null;

// Pagination tabel peringkat (5 per halaman)
$perPage  = 5;
$totalR   = count($wp['ranking']);
$pagesR   = max(1, (int) ceil($totalR / $perPage));
$pageR    = max(1, min($pagesR, (int) ($_GET['hal'] ?? 1)));
$rankPage = array_slice($wp['ranking'], ($pageR - 1) * $perPage, $perPage);

$pageTitle  = 'Dashboard';
$pageDesc   = 'Ringkasan sistem pendukung keputusan pemilihan supplier air mineral';
$activeMenu = 'dashboard';
require_once '../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat">
        <div class="ic"><i class="fa-solid fa-list-check"></i></div>
        <div class="val"><?= $jmlKriteria ?></div>
        <div class="lab">Kriteria Penilaian</div>
    </div>
    <div class="stat">
        <div class="ic"><i class="fa-solid fa-building"></i></div>
        <div class="val"><?= $jmlAlternatif ?></div>
        <div class="lab">Alternatif Supplier</div>
    </div>
    <div class="stat">
        <div class="ic"><i class="fa-solid fa-pen-to-square"></i></div>
        <div class="val"><?= $jmlPenilaian ?></div>
        <div class="lab">Data Penilaian</div>
    </div>
    <div class="stat">
        <div class="ic" style="color:var(--amber)"><i class="fa-solid fa-medal"></i></div>
        <div class="val" style="font-size:22px"><?= $top ? htmlspecialchars($top['kode']) : '–' ?></div>
        <div class="lab"><?= $top ? 'Rekomendasi: ' . htmlspecialchars($top['nama']) : 'Belum ada hasil' ?></div>
    </div>
</div>

<?php if ($top): ?>
<div class="winner-banner">
    <div class="trophy"><i class="fa-solid fa-trophy"></i></div>
    <div>
        <div class="eyebrow">Supplier Terbaik</div>
        <h3><?= htmlspecialchars($top['nama']) ?> <span class="code-pill"><?= htmlspecialchars($top['kode']) ?></span></h3>
        <p><?= htmlspecialchars($top['alamat']) ?></p>
    </div>
    <div class="score">
        <b><?= number_format($top['nilai_v'], 4) ?></b>
        <small>Nilai Vektor V tertinggi</small>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-head">
        <div>
            <h3>Peringkat Supplier</h3>
            <div class="sub">Hasil akhir perhitungan metode Weighted Product · Halaman <?= $pageR ?> dari <?= $pagesR ?></div>
        </div>
        <a class="btn btn-ghost btn-sm" href="hasil.php">Lihat detail →</a>
    </div>
    <div class="tbl-wrap">
        <table>
            <thead>
                <tr>
                    <th class="num">Ranking</th>
                    <th>Kode</th>
                    <th>Supplier</th>
                    <th class="num">Vektor S</th>
                    <th class="num">Vektor V</th>
                    <th>Preferensi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $maxV = $wp['ranking'][0]['nilai_v'] ?? 1;
                foreach ($rankPage as $r):
                    $pct = $maxV > 0 ? ($r['nilai_v'] / $maxV) * 100 : 0;
                ?>
                <tr>
                    <td class="num"><span class="rank-badge <?= $r['ranking'] == 1 ? 'gold' : '' ?>"><?= $r['ranking'] ?></span></td>
                    <td><span class="code-pill"><?= htmlspecialchars($r['kode']) ?></span></td>
                    <td><b><?= htmlspecialchars($r['nama']) ?></b></td>
                    <td class="num"><?= number_format($r['nilai_s'], 4) ?></td>
                    <td class="num"><b style="color:var(--cyan)"><?= number_format($r['nilai_v'], 4) ?></b></td>
                    <td><div class="vbar"><span style="width:<?= $pct ?>%"></span></div></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php pagination_nav($pageR, $pagesR); ?>
</div>

<?php require_once '../includes/footer.php'; ?>
