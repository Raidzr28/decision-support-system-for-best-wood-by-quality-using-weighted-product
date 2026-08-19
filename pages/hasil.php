<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/wp_engine.php';

$wp  = hitungWP($pdo);
$rank = $wp['ranking'];
$top  = $rank[0] ?? null;
$maxV = $top['nilai_v'] ?? 1;

$pageTitle  = 'Hasil & Ranking';
$pageDesc   = 'Rekomendasi supplier air mineral terbaik berdasarkan nilai preferensi tertinggi';
$activeMenu = 'hasil';

// Tanggal berformat Indonesia untuk kop surat cetak.
$namaBulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tglSurat  = (int)date('j') . ' ' . $namaBulan[(int)date('n')] . ' ' . date('Y');

require_once '../includes/header.php';
?>

<!-- ===== KOP SURAT (hanya tampil saat dicetak) ===== -->
<div class="print-only">
    <div class="print-kop">
        <h1>NAIR DISTRIBUTOR MINUMAN &amp; GAS</h1>
        <p>Jl. Caringin No.9B, RT.06/RW.05, Rangkapan Jaya, Kec. Pancoran Mas, Kota Depok, Jawa Barat 16435</p>
    </div>
    <hr class="print-rule">
    <div class="print-title">
        <h2>LAPORAN HASIL PEMILIHAN SUPPLIER AIR MINERAL</h2>
        <p>Metode Weighted Product (WP) &middot; Depok, <?= $tglSurat ?></p>
    </div>
</div>

<?php if ($top): ?>
<div class="winner-banner">
    <div class="trophy"><i class="fa-solid fa-trophy"></i></div>
    <div>
        <div class="eyebrow">Rekomendasi Supplier Terbaik</div>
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
        <div><h3>Tabel Perankingan</h3><div class="sub">Diurutkan dari nilai preferensi (V) tertinggi ke terendah</div></div>
        <button class="btn btn-ghost btn-sm" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak</button>
    </div>
    <div class="tbl-wrap">
        <table id="rankTable">
            <thead>
                <tr>
                    <th class="num">Ranking</th>
                    <th>Kode</th>
                    <th>Nama Supplier</th>
                    <th class="num">Vektor S</th>
                    <th class="num">Vektor V</th>
                    <th>Preferensi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rank as $r):
                $pct = $maxV > 0 ? ($r['nilai_v'] / $maxV) * 100 : 0; ?>
                <tr>
                    <td class="num"><span class="rank-badge <?= $r['ranking']==1?'gold':'' ?>"><?= $r['ranking'] ?></span></td>
                    <td><span class="code-pill"><?= htmlspecialchars($r['kode']) ?></span></td>
                    <td><b><?= htmlspecialchars($r['nama']) ?></b></td>
                    <td class="num"><?= number_format($r['nilai_s'], 4) ?></td>
                    <td class="num"><b style="color:var(--cyan)"><?= number_format($r['nilai_v'], 4) ?></b></td>
                    <td><div class="vbar"><span style="width:<?= $pct ?>%"></span></div></td>
                    <td><?= $r['ranking']==1 ? '<span class="badge benefit">Terpilih</span>' : '<span style="color:var(--ink-faint);font-size:12px">Alternatif</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div id="rankPager"></div>
</div>

<div class="card">
    <div class="card-head"><h3>Kesimpulan</h3></div>
    <p style="font-size:13.5px;line-height:1.7;color:var(--ink-soft)">
        Berdasarkan hasil perhitungan metode <b style="color:var(--ink)">Weighted Product (WP)</b> terhadap
        <b style="color:var(--ink)"><?= count($rank) ?> alternatif supplier</b> dengan
        <b style="color:var(--ink)"><?= count($wp['kriteria']) ?> kriteria</b> penilaian,
        <?php if ($top): ?>
            diperoleh <b style="color:var(--cyan)"><?= htmlspecialchars($top['nama']) ?> (<?= $top['kode'] ?>)</b>
            sebagai supplier dengan nilai preferensi vektor V tertinggi sebesar
            <b style="color:var(--amber)"><?= number_format($top['nilai_v'], 4) ?></b>.
            Maka <?= htmlspecialchars($top['nama']) ?> direkomendasikan sebagai supplier air mineral utama bagi
            NAIR Distributor Minuman &amp; Gas. Keputusan akhir tetap berada pada pihak manajemen.
        <?php else: ?>
            belum tersedia data yang cukup untuk menghasilkan ranking.
        <?php endif; ?>
    </p>
</div>

<!-- ===== TANDA TANGAN (hanya tampil saat dicetak) ===== -->
<div class="print-only print-sign">
    <p>Depok, <?= $tglSurat ?></p>
    <p>Hormat kami,</p>
    <div class="print-space"></div>
    <p class="print-name">Manajemen NAIR Distributor</p>
</div>

<script>
    tablePager('rankTable', 'rankPager', 5);
</script>

<?php require_once '../includes/footer.php'; ?>
