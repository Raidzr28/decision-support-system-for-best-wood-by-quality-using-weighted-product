<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/wp_engine.php';

$kriteria = getKriteria($pdo);

// Peta kode kriteria (C1..Cn) -> id, untuk memetakan kolom CSV.
$kodeToKriteriaId = [];
foreach ($kriteria as $k) {
    $kodeToKriteriaId[strtoupper($k['kode'])] = $k['id'];
}

// ---------------------------------------------------------------------
// Unduh template CSV (header + satu baris contoh)
// ---------------------------------------------------------------------
if (($_GET['template'] ?? '') !== '') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template_dataset_spk.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
    $head = array_merge(['kode', 'nama', 'alamat', 'keterangan'], array_map(fn($k) => $k['kode'], $kriteria));
    fputcsv($out, $head);
    fputcsv($out, array_merge(['S99', 'Contoh Supplier', 'Jl. Contoh No. 1', 'Profil singkat'], array_fill(0, count($kriteria), 3)));
    fclose($out);
    exit;
}

// ---------------------------------------------------------------------
// Proses impor
// ---------------------------------------------------------------------
$msg = ''; $msgType = 'ok';
$errors = [];
$done   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'import') {
    $file = $_FILES['dataset'] ?? null;

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $msg = 'Gagal mengunggah berkas. Pilih file CSV terlebih dahulu.'; $msgType = 'err';
    } elseif (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        $msg = 'Format berkas harus .csv'; $msgType = 'err';
    } else {
        $fh = fopen($file['tmp_name'], 'r');

        // Deteksi delimiter (dukung koma & titik-koma).
        $firstLine = fgets($fh);
        $delim = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        rewind($fh);

        $header = fgetcsv($fh, 0, $delim);
        if (!$header) {
            $msg = 'Berkas kosong atau tidak terbaca.'; $msgType = 'err';
        } else {
            // Normalisasi header (buang BOM & spasi, kecilkan huruf).
            $header = array_map(fn($h) => strtolower(trim($h, " \t\n\r\0\x0B\xEF\xBB\xBF")), $header);
            $idxKode       = array_search('kode', $header, true);
            $idxNama       = array_search('nama', $header, true);
            $idxAlamat     = array_search('alamat', $header, true);
            $idxKeterangan = array_search('keterangan', $header, true);

            // Kolom mana saja yang cocok dengan kode kriteria.
            $kriCols = []; // indexKolom => kriteria_id
            foreach ($header as $i => $h) {
                $up = strtoupper($h);
                if (isset($kodeToKriteriaId[$up])) {
                    $kriCols[$i] = $kodeToKriteriaId[$up];
                }
            }

            if ($idxKode === false || $idxNama === false) {
                $msg = 'Header wajib memuat kolom "kode" dan "nama".'; $msgType = 'err';
            } elseif (empty($kriCols)) {
                $msg = 'Tidak ada kolom kriteria yang cocok (mis. C1, C2, ...). Periksa header CSV.'; $msgType = 'err';
            } else {
                try {
                    $pdo->beginTransaction();

                    if (($_POST['reset'] ?? '') === '1') {
                        $pdo->exec("DELETE FROM alternatif"); // cascade → penilaian ikut terhapus
                    }

                    $selAlt = $pdo->prepare("SELECT id FROM alternatif WHERE kode = ?");
                    $insAlt = $pdo->prepare("INSERT INTO alternatif (kode, nama, alamat, keterangan) VALUES (?,?,?,?)");
                    $updAlt = $pdo->prepare("UPDATE alternatif SET nama = ?, alamat = ?, keterangan = ? WHERE id = ?");
                    $upNil  = $pdo->prepare("INSERT INTO penilaian (alternatif_id, kriteria_id, nilai)
                                             VALUES (?,?,?)
                                             ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");

                    $cntAlt = 0; $cntNilai = 0; $baris = 1;

                    while (($row = fgetcsv($fh, 0, $delim)) !== false) {
                        $baris++;
                        // Lewati baris kosong.
                        if (count(array_filter($row, fn($c) => trim((string)$c) !== '')) === 0) {
                            continue;
                        }
                        $kode   = trim($row[$idxKode] ?? '');
                        $nama   = trim($row[$idxNama] ?? '');
                        $alamat = $idxAlamat     !== false ? trim($row[$idxAlamat] ?? '')     : '';
                        $ket    = $idxKeterangan !== false ? trim($row[$idxKeterangan] ?? '') : '';

                        if ($kode === '' || $nama === '') {
                            $errors[] = "Baris $baris: kode/nama kosong — dilewati.";
                            continue;
                        }

                        // Upsert supplier berdasarkan kode.
                        $selAlt->execute([$kode]);
                        $altId = $selAlt->fetchColumn();
                        if ($altId) {
                            $updAlt->execute([$nama, $alamat, $ket, $altId]);
                        } else {
                            $insAlt->execute([$kode, $nama, $alamat, $ket]);
                            $altId = $pdo->lastInsertId();
                        }
                        $cntAlt++;

                        // Nilai per kriteria.
                        foreach ($kriCols as $ci => $kriId) {
                            $v = trim($row[$ci] ?? '');
                            if ($v === '') continue;
                            $v = str_replace(',', '.', $v); // toleransi desimal koma
                            if (!is_numeric($v)) {
                                $errors[] = "Baris $baris kolom " . strtoupper($header[$ci]) . ": '$v' bukan angka — dilewati.";
                                continue;
                            }
                            $upNil->execute([$altId, $kriId, (float)$v]);
                            $cntNilai++;
                        }
                    }

                    $pdo->commit();
                    $done = true;
                    $msg  = "Impor selesai — $cntAlt supplier & $cntNilai nilai diproses.";
                    $msgType = $errors ? 'info' : 'ok';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msg = 'Impor gagal, tidak ada data yang disimpan: ' . $e->getMessage();
                    $msgType = 'err';
                }
            }
        }
        if (is_resource($fh)) fclose($fh);
    }
}

$pageTitle  = 'Impor Dataset';
$pageDesc   = 'Unggah berkas CSV untuk mengisi data supplier dan matriks penilaian secara massal';
$activeMenu = 'import';
require_once '../includes/header.php';
?>

<?php if ($msg): ?><div class="alert <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<?php if ($errors): ?>
<div class="alert info">
    <b><?= count($errors) ?> catatan saat impor:</b>
    <ul style="margin:8px 0 0 18px">
        <?php foreach (array_slice($errors, 0, 20) as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        <?php if (count($errors) > 20): ?><li>… dan <?= count($errors) - 20 ?> lainnya.</li><?php endif; ?>
    </ul>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:22px;align-items:start">

    <!-- ======= FORM UNGGAH ======= -->
    <div class="card">
        <div class="card-head"><div><h3>Unggah Berkas CSV</h3><div class="sub">Data supplier &amp; nilai penilaian akan ditambahkan / diperbarui berdasarkan kode.</div></div></div>
        <form method="post" enctype="multipart/form-data" onsubmit="return confirmImport()">
            <input type="hidden" name="act" value="import">
            <div class="field">
                <label>Berkas dataset (.csv)</label>
                <input type="file" name="dataset" accept=".csv,text/csv" required>
            </div>
            <div class="field" style="display:flex;align-items:center;gap:9px">
                <input type="checkbox" id="reset" name="reset" value="1">
                <label for="reset" style="margin:0">Kosongkan seluruh data supplier lama sebelum impor</label>
            </div>
            <div class="actions">
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-file-import"></i> Impor Sekarang</button>
                <?php if ($done): ?><a class="btn btn-ghost" href="penilaian.php">Lihat Matriks &amp; Hitung →</a><?php endif; ?>
            </div>
        </form>
    </div>

    <!-- ======= PANDUAN FORMAT ======= -->
    <div class="card">
        <div class="card-head"><div><h3>Format &amp; Template</h3></div></div>
        <p class="sub" style="margin-bottom:12px">Baris pertama adalah header. Kolom wajib: <b>kode</b>, <b>nama</b>. Opsional: <b>alamat</b>, <b>keterangan</b>. Lalu satu kolom untuk tiap kriteria:</p>
        <div class="formula" style="display:block;overflow-x:auto">kode,nama,alamat,keterangan,<?= implode(',', array_map(fn($k) => $k['kode'], $kriteria)) ?><br>S99,Contoh Supplier,Jl. Contoh No. 1,Profil singkat,<?= implode(',', array_fill(0, count($kriteria), 3)) ?></div>
        <ul class="sub" style="margin:14px 0 0 18px;line-height:1.9">
            <li>Pemisah kolom boleh koma <code>,</code> atau titik-koma <code>;</code>.</li>
            <li>Supplier dengan <b>kode</b> yang sudah ada akan diperbarui, bukan diduplikasi.</li>
            <li>Nilai penilaian berupa angka (skala 1–5).</li>
        </ul>
        <div class="actions" style="margin-top:16px">
            <a class="btn btn-ghost" href="?template=1"><i class="fa-solid fa-download"></i> Unduh Template CSV</a>
        </div>
    </div>
</div>

<script>
function confirmImport() {
    if (document.getElementById('reset').checked) {
        return confirm('Seluruh data supplier & penilaian lama akan DIHAPUS lalu diganti dari file. Lanjutkan?');
    }
    return true;
}
</script>

<?php require_once '../includes/footer.php'; ?>
