<?php
/**
 * wp_engine.php
 * Mesin perhitungan Metode Weighted Product (WP)
 *
 * Tahapan sesuai BAB III & BAB IV paper:
 *   1. Ambil kriteria + atribut (benefit/cost) + bobot awal
 *   2. Normalisasi bobot  : Wj* = Wj / ΣWj   (sehingga ΣWj* = 1)
 *   3. Hitung Vektor S     : Si = Π ( Xij ^ Wj* )
 *                            pangkat (+) untuk benefit, (-) untuk cost
 *   4. Hitung Vektor V     : Vi = Si / ΣS
 *   5. Perankingan         : nilai V tertinggi = rekomendasi terbaik
 */

/**
 * Cetak navigasi pagination (dipakai beberapa halaman).
 * @param string $param nama parameter query (mis. 'hal')
 */
function pagination_nav(int $page, int $pages, string $param = 'hal'): void
{
    if ($pages <= 1) return;
    $win   = 2;
    $start = max(1, $page - $win);
    $end   = min($pages, $page + $win);
    $link  = fn($p, $label) => '<a href="?' . $param . '=' . $p . '">' . $label . '</a>';

    echo '<div class="pagination">';
    echo $page > 1 ? $link($page - 1, '&lsaquo;') : '<span class="disabled">&lsaquo;</span>';
    if ($start > 1) {
        echo $link(1, '1');
        if ($start > 2) echo '<span class="dots">&hellip;</span>';
    }
    for ($i = $start; $i <= $end; $i++) {
        echo $i == $page ? '<span class="active">' . $i . '</span>' : $link($i, $i);
    }
    if ($end < $pages) {
        if ($end < $pages - 1) echo '<span class="dots">&hellip;</span>';
        echo $link($pages, $pages);
    }
    echo $page < $pages ? $link($page + 1, '&rsaquo;') : '<span class="disabled">&rsaquo;</span>';
    echo '</div>';
}

/** Ambil seluruh kriteria terurut berdasarkan kode (C1..Cn). */
function getKriteria(PDO $pdo): array
{
    return $pdo->query("SELECT * FROM kriteria ORDER BY kode")->fetchAll();
}

/** Ambil seluruh alternatif/supplier terurut (S1..Sn). */
function getAlternatif(PDO $pdo): array
{
    return $pdo->query("SELECT * FROM alternatif ORDER BY kode")->fetchAll();
}

/** Bangun matriks keputusan X[alt_id][kri_id] = nilai. */
function getMatriks(PDO $pdo): array
{
    $rows = $pdo->query("SELECT alternatif_id, kriteria_id, nilai FROM penilaian")->fetchAll();
    $matriks = [];
    foreach ($rows as $r) {
        $matriks[$r['alternatif_id']][$r['kriteria_id']] = (float) $r['nilai'];
    }
    return $matriks;
}

/**
 * Hitung seluruh proses Weighted Product.
 * Mengembalikan struktur lengkap untuk ditampilkan tahap demi tahap.
 *
 * @param array $onlyAltIds Bila diisi, hanya alternatif dengan id di dalam daftar
 *                          ini yang ikut dihitung & diperingkat (untuk fitur
 *                          "pilih supplier" pada halaman Penilaian). Kosong = semua.
 */
function hitungWP(PDO $pdo, array $onlyAltIds = []): array
{
    $kriteria   = getKriteria($pdo);
    $alternatif = getAlternatif($pdo);
    $matriks    = getMatriks($pdo);

    // -- Filter alternatif terpilih (opsional) -----------------------
    if (!empty($onlyAltIds)) {
        $onlyAltIds = array_map('intval', $onlyAltIds);
        $alternatif = array_values(array_filter(
            $alternatif,
            fn($a) => in_array((int) $a['id'], $onlyAltIds, true)
        ));
    }

    // -- Langkah 2: Normalisasi bobot --------------------------------
    $totalBobot = 0.0;
    foreach ($kriteria as $k) {
        $totalBobot += (float) $k['bobot'];
    }

    $bobotNorm = [];   // Wj* per kriteria
    foreach ($kriteria as $k) {
        $bobotNorm[$k['id']] = $totalBobot > 0 ? (float) $k['bobot'] / $totalBobot : 0;
    }

    // -- Langkah 3: Vektor S -----------------------------------------
    $vektorS = [];
    $detailS = [];  // rincian pangkat tiap sel untuk ditampilkan
    foreach ($alternatif as $a) {
        $s = 1.0;
        $detailS[$a['id']] = [];
        foreach ($kriteria as $k) {
            $x = $matriks[$a['id']][$k['id']] ?? 0;
            // pangkat: positif untuk benefit, negatif untuk cost
            $pangkat = ($k['atribut'] === 'cost')
                ? -1 * $bobotNorm[$k['id']]
                :      $bobotNorm[$k['id']];
            $faktor = pow($x, $pangkat);
            $s     *= $faktor;
            $detailS[$a['id']][$k['id']] = [
                'x'       => $x,
                'pangkat' => $pangkat,
                'faktor'  => $faktor,
            ];
        }
        $vektorS[$a['id']] = $s;
    }

    // -- Langkah 4: Vektor V -----------------------------------------
    $totalS  = array_sum($vektorS);
    $vektorV = [];
    foreach ($vektorS as $altId => $s) {
        $vektorV[$altId] = $totalS > 0 ? $s / $totalS : 0;
    }

    // -- Langkah 5: Perankingan --------------------------------------
    $ranking = [];
    foreach ($alternatif as $a) {
        $ranking[] = [
            'id'      => $a['id'],
            'kode'    => $a['kode'],
            'nama'    => $a['nama'],
            'alamat'  => $a['alamat'],
            'nilai_s' => $vektorS[$a['id']] ?? 0,
            'nilai_v' => $vektorV[$a['id']] ?? 0,
        ];
    }
    usort($ranking, fn($x, $y) => $y['nilai_v'] <=> $x['nilai_v']);
    foreach ($ranking as $i => &$row) {
        $row['ranking'] = $i + 1;
    }
    unset($row);

    return [
        'kriteria'    => $kriteria,
        'alternatif'  => $alternatif,
        'matriks'     => $matriks,
        'totalBobot'  => $totalBobot,
        'bobotNorm'   => $bobotNorm,
        'vektorS'     => $vektorS,
        'detailS'     => $detailS,
        'totalS'      => $totalS,
        'vektorV'     => $vektorV,
        'ranking'     => $ranking,
    ];
}
