<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$msg = ''; $msgType = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'save') {
    $id     = (int) ($_POST['id'] ?? 0);
    $kode   = trim($_POST['kode'] ?? '');
    $nama   = trim($_POST['nama'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $ket    = trim($_POST['keterangan'] ?? '');
    if ($kode && $nama) {
        if ($id) {
            $pdo->prepare("UPDATE alternatif SET kode=?,nama=?,alamat=?,keterangan=? WHERE id=?")
                ->execute([$kode, $nama, $alamat, $ket, $id]);
            $msg = 'Data supplier berhasil diperbarui.';
        } else {
            $pdo->prepare("INSERT INTO alternatif (kode,nama,alamat,keterangan) VALUES (?,?,?,?)")
                ->execute([$kode, $nama, $alamat, $ket]);
            $msg = 'Supplier baru berhasil ditambahkan.';
        }
    } else { $msg = 'Kode dan nama wajib diisi.'; $msgType = 'err'; }
}

if (($_GET['hapus'] ?? '') !== '') {
    $pdo->prepare("DELETE FROM alternatif WHERE id=?")->execute([(int) $_GET['hapus']]);
    $msg = 'Supplier berhasil dihapus.';
}

$perPage = 5;
$total   = (int) $pdo->query("SELECT COUNT(*) FROM alternatif")->fetchColumn();
$pages   = max(1, (int) ceil($total / $perPage));
$page    = max(1, min($pages, (int) ($_GET['hal'] ?? 1)));
$offset  = ($page - 1) * $perPage;
$list    = $pdo->query("SELECT * FROM alternatif ORDER BY kode LIMIT $perPage OFFSET $offset")->fetchAll();
$edit = null;
if (($_GET['edit'] ?? '') !== '') {
    $st = $pdo->prepare("SELECT * FROM alternatif WHERE id=?"); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch();
}

$pageTitle  = 'Data Supplier';
$pageDesc   = 'Kelola daftar alternatif supplier air mineral yang akan dievaluasi';
$activeMenu = 'alternatif';
require_once '../includes/header.php';
?>

<?php if ($msg): ?><div class="alert <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1.6fr 1fr;gap:22px;align-items:start">
    <div class="card">
        <div class="card-head"><h3>Daftar Supplier</h3><div class="sub"><?= $total ?> alternatif terdaftar · Halaman <?= $page ?> dari <?= $pages ?></div></div>
        <div class="tbl-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Nama Supplier</th><th>Alamat</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($list as $a): ?>
                    <tr>
                        <td><span class="code-pill"><?= htmlspecialchars($a['kode']) ?></span></td>
                        <td><b><?= htmlspecialchars($a['nama']) ?></b><br><small style="color:var(--ink-faint)"><?= htmlspecialchars($a['keterangan']) ?></small></td>
                        <td><?= htmlspecialchars($a['alamat']) ?></td>
                        <td class="actions">
                            <a class="btn btn-danger btn-sm" href="?hapus=<?= $a['id'] ?>" onclick="return confirm('Hapus supplier ini? Penilaian terkait ikut terhapus.')">Hapus</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($list)): ?>
                    <tr><td colspan="4" style="text-align:center;color:var(--ink-faint);padding:22px">Belum ada data supplier.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
        <div class="pagination">
            <?php
            $win   = 2;
            $start = max(1, $page - $win);
            $end   = min($pages, $page + $win);

            echo $page > 1
                ? '<a href="?hal=' . ($page - 1) . '">&lsaquo;</a>'
                : '<span class="disabled">&lsaquo;</span>';

            if ($start > 1) {
                echo '<a href="?hal=1">1</a>';
                if ($start > 2) echo '<span class="dots">&hellip;</span>';
            }
            for ($i = $start; $i <= $end; $i++) {
                echo $i == $page
                    ? '<span class="active">' . $i . '</span>'
                    : '<a href="?hal=' . $i . '">' . $i . '</a>';
            }
            if ($end < $pages) {
                if ($end < $pages - 1) echo '<span class="dots">&hellip;</span>';
                echo '<a href="?hal=' . $pages . '">' . $pages . '</a>';
            }

            echo $page < $pages
                ? '<a href="?hal=' . ($page + 1) . '">&rsaquo;</a>'
                : '<span class="disabled">&rsaquo;</span>';
            ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h3><?= $edit ? 'Edit Supplier' : 'Tambah Supplier' ?></h3></div>
        <form method="post">
            <input type="hidden" name="act" value="save">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <div class="field"><label>Kode</label><input name="kode" value="<?= htmlspecialchars($edit['kode'] ?? '') ?>" placeholder="S6" required></div>
            <div class="field"><label>Nama Supplier</label><input name="nama" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" placeholder="Contoh: Tirta Jaya" required></div>
            <div class="field"><label>Alamat</label><input name="alamat" value="<?= htmlspecialchars($edit['alamat'] ?? '') ?>" placeholder="Jl. ..."></div>
            <div class="field"><label>Keterangan</label><textarea name="keterangan" rows="3" placeholder="Profil singkat supplier"><?= htmlspecialchars($edit['keterangan'] ?? '') ?></textarea></div>
            <div class="actions">
                <button class="btn btn-primary" type="submit"><?= $edit ? 'Perbarui' : 'Simpan' ?></button>
                <?php if ($edit): ?><a class="btn btn-ghost" href="alternatif.php">Batal</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
