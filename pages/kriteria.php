<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$msg = ''; $msgType = 'ok';

// CREATE / UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'save') {
    $id      = (int) ($_POST['id'] ?? 0);
    $kode    = trim($_POST['kode'] ?? '');
    $nama    = trim($_POST['nama'] ?? '');
    $atribut = $_POST['atribut'] ?? 'benefit';
    $bobot   = (float) ($_POST['bobot'] ?? 0);
    $ket     = trim($_POST['keterangan'] ?? '');
    if ($kode && $nama) {
        if ($id) {
            $pdo->prepare("UPDATE kriteria SET kode=?,nama=?,atribut=?,bobot=?,keterangan=? WHERE id=?")
                ->execute([$kode, $nama, $atribut, $bobot, $ket, $id]);
            $msg = 'Kriteria berhasil diperbarui.';
        } else {
            $pdo->prepare("INSERT INTO kriteria (kode,nama,atribut,bobot,keterangan) VALUES (?,?,?,?,?)")
                ->execute([$kode, $nama, $atribut, $bobot, $ket]);
            $msg = 'Kriteria baru berhasil ditambahkan.';
        }
    } else { $msg = 'Kode dan nama wajib diisi.'; $msgType = 'err'; }
}

// DELETE
if (($_GET['hapus'] ?? '') !== '') {
    $pdo->prepare("DELETE FROM kriteria WHERE id=?")->execute([(int) $_GET['hapus']]);
    $msg = 'Kriteria berhasil dihapus.';
}

$list  = $pdo->query("SELECT * FROM kriteria ORDER BY kode")->fetchAll();
$total = 0; foreach ($list as $k) { $total += (float) $k['bobot']; }
$edit  = null;
if (($_GET['edit'] ?? '') !== '') {
    $st = $pdo->prepare("SELECT * FROM kriteria WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch();
}

$pageTitle  = 'Data Kriteria';
$pageDesc   = 'Kelola kriteria penilaian beserta atribut (benefit/cost) dan bobot kepentingan';
$activeMenu = 'kriteria';
require_once '../includes/header.php';
?>

<?php if ($msg): ?><div class="alert <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div class="grid-2" style="grid-template-columns:1.6fr 1fr;align-items:start;display:grid;gap:22px">
    <div class="card">
        <div class="card-head">
            <div><h3>Daftar Kriteria</h3><div class="sub">Total bobot saat ini: <b style="color:<?= abs($total-1)<0.0001?'var(--ok)':'var(--danger)' ?>"><?= number_format($total,2) ?></b> (syarat WP = 1.00)</div></div>
        </div>
        <div class="tbl-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Nama Kriteria</th><th>Atribut</th><th class="num">Bobot</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($list as $k): ?>
                    <tr>
                        <td><span class="code-pill"><?= htmlspecialchars($k['kode']) ?></span></td>
                        <td><b><?= htmlspecialchars($k['nama']) ?></b><br><small style="color:var(--ink-faint)"><?= htmlspecialchars($k['keterangan']) ?></small></td>
                        <td><span class="badge <?= $k['atribut'] ?>"><?= ucfirst($k['atribut']) ?></span></td>
                        <td class="num"><?= number_format($k['bobot'], 2) ?></td>
                        <td class="actions">
                            <a class="btn btn-ghost btn-sm" href="?edit=<?= $k['id'] ?>">Edit</a>
                            <a class="btn btn-danger btn-sm" href="?hapus=<?= $k['id'] ?>" onclick="return confirm('Hapus kriteria ini?')">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3><?= $edit ? 'Edit Kriteria' : 'Tambah Kriteria' ?></h3></div>
        <form method="post">
            <input type="hidden" name="act" value="save">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <div class="field"><label>Kode</label><input name="kode" value="<?= htmlspecialchars($edit['kode'] ?? '') ?>" placeholder="C7" required></div>
            <div class="field"><label>Nama Kriteria</label><input name="nama" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" placeholder="Contoh: Kualitas Air" required></div>
            <div class="field"><label>Atribut</label>
                <select name="atribut">
                    <option value="benefit" <?= ($edit['atribut'] ?? '')==='benefit'?'selected':'' ?>>Benefit (semakin besar semakin baik)</option>
                    <option value="cost" <?= ($edit['atribut'] ?? '')==='cost'?'selected':'' ?>>Cost (semakin kecil semakin baik)</option>
                </select>
            </div>
            <div class="field"><label>Bobot (W)</label><input type="number" step="0.01" min="0" name="bobot" value="<?= htmlspecialchars($edit['bobot'] ?? '') ?>" placeholder="0.20" required></div>
            <div class="field"><label>Keterangan</label><input name="keterangan" value="<?= htmlspecialchars($edit['keterangan'] ?? '') ?>" placeholder="Penting"></div>
            <div class="actions">
                <button class="btn btn-primary" type="submit"><?= $edit ? 'Perbarui' : 'Simpan' ?></button>
                <?php if ($edit): ?><a class="btn btn-ghost" href="kriteria.php">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
