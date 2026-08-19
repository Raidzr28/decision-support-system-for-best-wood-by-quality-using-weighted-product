<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/wp_engine.php';

$msg = '';
$err = '';
$kriteria   = getKriteria($pdo);
$alternatif = getAlternatif($pdo);

$wp    = null;   // hasil perhitungan (null bila belum dihitung)
$pilih = [];     // id alternatif yang dicentang

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'hitung') {
    // 1) Simpan matriks nilai yang diisi user
    $nilai = $_POST['nilai'] ?? [];
    $up = $pdo->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai)
                         VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
    foreach ($nilai as $altId => $kris) {
        foreach ($kris as $kriId => $v) {
            $up->execute([(int)$altId, (int)$kriId, (float)$v]);
        }
    }

    // 2) Ambil supplier terpilih lalu hitung WP hanya untuk mereka
    $pilih = array_map('intval', $_POST['pilih'] ?? []);
    if (count($pilih) < 2) {
        $err = 'Pilih minimal 2 supplier untuk dihitung dan diperingkat.';
    } else {
        $wp  = hitungWP($pdo, $pilih);
        $msg = 'Perhitungan Weighted Product selesai untuk ' . count($pilih) . ' supplier terpilih.';
    }
}

$matriks = getMatriks($pdo);

// Saat pertama dibuka semua supplier dicentang; setelah submit ikuti pilihan user.
$checkedDefault = ($_SERVER['REQUEST_METHOD'] !== 'POST');
$allChecked = $checkedDefault || (count($pilih) === count($alternatif) && count($pilih) > 0);

$pageTitle  = 'Penilaian & Perhitungan';
$pageDesc   = 'Isi matriks keputusan, pilih supplier, lalu hitung ranking metode Weighted Product';
$activeMenu = 'penilaian';
require_once '../includes/header.php';
?>

<?php if ($msg): ?><div class="alert ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert err"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- ============ MATRIKS + PILIH SUPPLIER ============ -->
<div class="card">
    <div class="card-head">
        <div>
            <h3>Matriks Keputusan (X)</h3>
            <div class="sub">Skala penilaian: 1 = Sangat Kurang · 2 = Kurang · 3 = Cukup · 4 = Baik · 5 = Sangat Baik. Centang supplier yang ingin dihitung.</div>
        </div>
        <a class="btn btn-ghost btn-sm" href="import.php"><i class="fa-solid fa-file-import"></i> Impor Dataset</a>
    </div>
    <form method="post">
        <input type="hidden" name="act" value="hitung">
        <div class="tbl-wrap">
            <table id="matriksTable">
                <thead>
                    <tr>
                        <th class="num" style="width:46px"><input type="checkbox" id="checkAll" onclick="toggleAll(this)" <?= $allChecked ? 'checked' : '' ?>></th>
                        <th>Supplier</th>
                        <?php foreach ($kriteria as $k): ?>
                            <th class="num"><?= htmlspecialchars($k['kode']) ?><br><span class="badge <?= $k['atribut'] ?>" style="font-size:9px"><?= ucfirst($k['atribut']) ?></span></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($alternatif as $a):
                    $isChecked = $checkedDefault || in_array((int)$a['id'], $pilih, true); ?>
                    <tr>
                        <td class="num"><input type="checkbox" class="rowChk" name="pilih[]" value="<?= $a['id'] ?>" <?= $isChecked ? 'checked' : '' ?>></td>
                        <td><span class="code-pill"><?= htmlspecialchars($a['kode']) ?></span> <b><?= htmlspecialchars($a['nama']) ?></b></td>
                        <?php foreach ($kriteria as $k):
                            $val = $matriks[$a['id']][$k['id']] ?? ''; ?>
                            <td class="num">
                                <input type="number" step="0.01" min="0" style="width:74px;text-align:center;padding:8px"
                                       name="nilai[<?= $a['id'] ?>][<?= $k['id'] ?>]"
                                       value="<?= htmlspecialchars($val) ?>" required>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div id="matriksPager"></div>
        <div class="actions" style="margin-top:18px">
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-calculator"></i> Hitung</button>
        </div>
    </form>
</div>

<?php if ($wp):
    $rank = $wp['ranking'];
    $top  = $rank[0] ?? null;
    $maxV = $top['nilai_v'] ?? 1;
?>

<!-- ============ HASIL: RANKING ============ -->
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
    <div class="card-head"><div><h3>Hasil Perankingan</h3><div class="sub">Diurutkan dari nilai preferensi (V) tertinggi ke terendah</div></div></div>
    <div class="tbl-wrap">
        <table id="rankingTable">
            <thead>
                <tr><th class="num">Ranking</th><th>Kode</th><th>Supplier</th><th class="num">Vektor S</th><th class="num">Vektor V</th><th>Preferensi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rank as $r): $pct = $maxV > 0 ? ($r['nilai_v'] / $maxV) * 100 : 0; ?>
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
    <div id="rankingPager"></div>
</div>

<!-- ============ TAHAPAN PERHITUNGAN WP ============ -->
<!-- LANGKAH 1: Normalisasi Bobot -->
<div class="card">
    <div class="step-tag"><span class="n">1</span><div class="eyebrow" style="margin:0">Normalisasi Bobot</div></div>
    <div class="sub">Bobot diperbaiki agar total = 1. Pangkat positif untuk benefit, negatif untuk cost.</div>
    <div class="formula">Wj* = Wj / &Sigma;Wj &nbsp;&nbsp;&rarr;&nbsp;&nbsp; &Sigma;Wj = <?= number_format($wp['totalBobot'], 2) ?></div>
    <div class="tbl-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Kriteria</th><th>Atribut</th><th class="num">Bobot (Wj)</th><th class="num">Wj* = Wj/&Sigma;Wj</th><th class="num">Pangkat efektif</th></tr></thead>
            <tbody>
            <?php foreach ($wp['kriteria'] as $k):
                $wn = $wp['bobotNorm'][$k['id']];
                $pangkat = $k['atribut'] === 'cost' ? -$wn : $wn; ?>
                <tr>
                    <td><span class="code-pill"><?= $k['kode'] ?></span></td>
                    <td><?= htmlspecialchars($k['nama']) ?></td>
                    <td><span class="badge <?= $k['atribut'] ?>"><?= ucfirst($k['atribut']) ?></span></td>
                    <td class="num"><?= number_format($k['bobot'], 2) ?></td>
                    <td class="num"><?= number_format($wn, 4) ?></td>
                    <td class="num" style="color:<?= $pangkat < 0 ? 'var(--danger)' : 'var(--ok)' ?>"><?= number_format($pangkat, 4) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- LANGKAH 2: Vektor S -->
<div class="card">
    <div class="step-tag"><span class="n">2</span><div class="eyebrow" style="margin:0">Menghitung Vektor S</div></div>
    <div class="sub">Perkalian seluruh nilai kriteria yang dipangkatkan bobot ternormalisasi.</div>
    <div class="formula">Si = &Pi; ( Xij ^ Wj* ) &nbsp; ; pangkat (&ndash;) bila kriteria cost</div>
    <div class="tbl-wrap">
        <table>
            <thead>
                <tr><th>Supplier</th>
                <?php foreach ($wp['kriteria'] as $k): ?><th class="num"><?= $k['kode'] ?>^Wj*</th><?php endforeach; ?>
                <th class="num">Vektor S</th></tr>
            </thead>
            <tbody>
            <?php foreach ($wp['alternatif'] as $a): ?>
                <tr>
                    <td><span class="code-pill"><?= $a['kode'] ?></span> <?= htmlspecialchars($a['nama']) ?></td>
                    <?php foreach ($wp['kriteria'] as $k):
                        $d = $wp['detailS'][$a['id']][$k['id']]; ?>
                        <td class="num" title="<?= $d['x'] ?>^<?= number_format($d['pangkat'], 4) ?>"><?= number_format($d['faktor'], 4) ?></td>
                    <?php endforeach; ?>
                    <td class="num"><b style="color:var(--cyan)"><?= number_format($wp['vektorS'][$a['id']], 4) ?></b></td>
                </tr>
            <?php endforeach; ?>
                <tr style="border-top:1px solid var(--glass-brd)">
                    <td colspan="<?= count($wp['kriteria']) + 1 ?>" style="text-align:right"><b>Total Vektor S (&Sigma;S)</b></td>
                    <td class="num"><b><?= number_format($wp['totalS'], 4) ?></b></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- LANGKAH 3: Vektor V -->
<div class="card">
    <div class="step-tag"><span class="n">3</span><div class="eyebrow" style="margin:0">Menghitung Vektor V</div></div>
    <div class="sub">Nilai preferensi relatif tiap supplier terhadap total Vektor S.</div>
    <div class="formula">Vi = Si / &Sigma;S</div>
    <div class="tbl-wrap">
        <table>
            <thead><tr><th>Supplier</th><th class="num">Vektor S</th><th class="num">&Sigma;S</th><th class="num">Vektor V</th></tr></thead>
            <tbody>
            <?php foreach ($wp['alternatif'] as $a): ?>
                <tr>
                    <td><span class="code-pill"><?= $a['kode'] ?></span> <?= htmlspecialchars($a['nama']) ?></td>
                    <td class="num"><?= number_format($wp['vektorS'][$a['id']], 4) ?></td>
                    <td class="num"><?= number_format($wp['totalS'], 4) ?></td>
                    <td class="num"><b style="color:var(--cyan)"><?= number_format($wp['vektorV'][$a['id']], 4) ?></b></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; /* $wp */ ?>

<!-- ============ KETERANGAN KRITERIA ============ -->
<div class="card">
    <div class="card-head"><h3>Keterangan Kriteria</h3></div>
    <div class="tbl-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Nama Kriteria</th><th>Atribut</th><th class="num">Bobot</th></tr></thead>
            <tbody>
            <?php foreach ($kriteria as $k): ?>
                <tr>
                    <td><span class="code-pill"><?= htmlspecialchars($k['kode']) ?></span></td>
                    <td><?= htmlspecialchars($k['nama']) ?></td>
                    <td><span class="badge <?= $k['atribut'] ?>"><?= ucfirst($k['atribut']) ?></span></td>
                    <td class="num"><?= number_format($k['bobot'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleAll(src) {
    document.querySelectorAll('.rowChk').forEach(cb => cb.checked = src.checked);
}
// header checkbox mengikuti kondisi baris
document.addEventListener('change', function (e) {
    if (e.target.classList.contains('rowChk')) {
        const all     = document.querySelectorAll('.rowChk');
        const checked = document.querySelectorAll('.rowChk:checked');
        const head    = document.getElementById('checkAll');
        if (head) head.checked = all.length === checked.length;
    }
});

// Pagination sisi-klien (fungsi tablePager didefinisikan di assets/js/app.js).
// Semua baris tetap di dalam form, jadi nilai & pilihan tetap ikut saat "Hitung".
tablePager('matriksTable', 'matriksPager', 5);
tablePager('rankingTable', 'rankingPager', 5);
</script>

<?php require_once '../includes/footer.php'; ?>
