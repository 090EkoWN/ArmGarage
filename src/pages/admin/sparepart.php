<?php
$pageTitle = 'Kelola Sparepart';
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['tambah','edit'])) {
        $id     = (int)($_POST['id'] ?? 0);
        $nama   = trim($_POST['nama_part'] ?? '');
        $desc   = trim($_POST['deskripsi'] ?? '');
        $harga  = (float)($_POST['harga'] ?? 0);
        $stok   = (int)($_POST['stok'] ?? 0);
        $kat    = trim($_POST['kategori'] ?? 'umum');
        $active = isset($_POST['is_active']) ? 1 : 0;

        if (!$nama) { setFlash('error','Nama sparepart wajib diisi.'); redirect('src/pages/admin/sparepart.php'); }

        $gambar = null;
        if (!empty($_FILES['gambar']['name'])) {
            $gambar = uploadGambar($_FILES['gambar'], 'sparepart');
            if (!$gambar) { setFlash('error','Gagal upload gambar.'); redirect('src/pages/admin/sparepart.php'); }
        }

        if ($action === 'tambah') {
            $pdo->prepare("INSERT INTO spare_parts (nama_part,deskripsi,harga,stok,kategori,is_active,gambar) VALUES (?,?,?,?,?,?,?)")
                ->execute([$nama,$desc,$harga,$stok,$kat,$active,$gambar]);
            setFlash('success',"Sparepart \"$nama\" berhasil ditambahkan.");
        } else {
            if ($gambar) {
                $old = $pdo->prepare("SELECT gambar FROM spare_parts WHERE id=?"); $old->execute([$id]);
                $og  = $old->fetchColumn(); if ($og) hapusGambar($og);
                $pdo->prepare("UPDATE spare_parts SET nama_part=?,deskripsi=?,harga=?,stok=?,kategori=?,is_active=?,gambar=? WHERE id=?")
                    ->execute([$nama,$desc,$harga,$stok,$kat,$active,$gambar,$id]);
            } else {
                $pdo->prepare("UPDATE spare_parts SET nama_part=?,deskripsi=?,harga=?,stok=?,kategori=?,is_active=? WHERE id=?")
                    ->execute([$nama,$desc,$harga,$stok,$kat,$active,$id]);
            }
            setFlash('success',"Sparepart berhasil diperbarui.");
        }
        redirect('src/pages/admin/sparepart.php');
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $old = $pdo->prepare("SELECT gambar FROM spare_parts WHERE id=?"); $old->execute([$id]);
        $og = $old->fetchColumn(); if ($og) hapusGambar($og);
        $pdo->prepare("DELETE FROM spare_parts WHERE id=?")->execute([$id]);
        setFlash('success','Sparepart berhasil dihapus.');
        redirect('src/pages/admin/sparepart.php');
    }

    if ($action === 'update_stok') {
        $id   = (int)$_POST['id'];
        $stok = (int)$_POST['stok'];
        $pdo->prepare("UPDATE spare_parts SET stok=? WHERE id=?")->execute([$stok,$id]);
        setFlash('success','Stok berhasil diperbarui.');
        redirect('src/pages/admin/sparepart.php');
    }
}

$editId   = (int)($_GET['edit'] ?? 0);
$showForm = ($_GET['action'] ?? '') === 'tambah' || $editId > 0;
$editData = null;
if ($editId) {
    $e = $pdo->prepare("SELECT * FROM spare_parts WHERE id=?"); $e->execute([$editId]);
    $editData = $e->fetch();
}

$parts = $pdo->query("SELECT * FROM spare_parts ORDER BY is_active DESC, kategori, nama_part")->fetchAll();
?>

<div class="page-header">
    <h4><i class="bi bi-boxes me-2"></i>Kelola Sparepart</h4>
    <a href="?action=tambah" class="btn btn-warning"><i class="bi bi-plus-circle me-1"></i>Tambah Sparepart</a>
</div>

<!-- FORM -->
<?php if ($showForm): ?>
<div class="form-card mb-4">
    <h6 class="fw-bold mb-4"><?= $editData ? 'Edit Sparepart' : 'Tambah Sparepart Baru' ?></h6>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'tambah' ?>">
        <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Nama Sparepart <span class="text-danger">*</span></label>
                <input type="text" name="nama_part" class="form-control" value="<?= e($editData['nama_part'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Harga (Rp)</label>
                <input type="number" name="harga" class="form-control" value="<?= $editData['harga'] ?? 0 ?>" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Stok</label>
                <input type="number" name="stok" class="form-control" value="<?= $editData['stok'] ?? 0 ?>" min="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kategori</label>
                <select name="kategori" class="form-select">
                    <?php foreach (['oli','filter','pengapian','rem','aki','ban','transmisi','kelistrikan','umum'] as $k): ?>
                    <option value="<?= $k ?>" <?= ($editData['kategori']??'umum')===$k?'selected':'' ?>><?= ucfirst($k) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Gambar</label>
                <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png" data-preview="prevPart">
                <?php if (!empty($editData['gambar'])): ?>
                    <img src=\"<?= imgUrl($editData['gambar'] ?? '') ?>\" class="img-fluid rounded mt-1" style="max-height:60px">
                <?php endif; ?>
                <img id="prevPart" class="img-fluid rounded mt-1 d-none" style="max-height:60px">
            </div>
            <div class="col-md-2 d-flex align-items-center pt-4">
                <div class="form-check">
                    <input type="checkbox" name="is_active" class="form-check-input" id="spChkActive"
                        <?= ($editData['is_active']??1)?'checked':'' ?>>
                    <label class="form-check-label small" for="spChkActive">Aktif</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi</label>
                <textarea name="deskripsi" rows="2" class="form-control"><?= e($editData['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i><?= $editData ? 'Simpan Perubahan' : 'Tambah Sparepart' ?>
                </button>
                <a href="<?= url('src/pages/admin/sparepart.php') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- TABEL -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>#</th><th>Gambar</th><th>Nama Part</th><th>Kategori</th>
                <th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($parts as $p): ?>
            <tr class="<?= !$p['is_active']?'table-light text-muted':'' ?>">
                <td class="small"><?= $p['id'] ?></td>
                <td>
                    <?php if ($p['gambar']): ?>
                        <img src=\"<?= imgUrl($p['gambar'] ?? '') ?>\" style="width:48px;height:36px;object-fit:cover;border-radius:6px">
                    <?php else: ?>
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:48px;height:36px">
                            <i class="bi bi-box text-muted small"></i>
                        </div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold small"><?= e($p['nama_part']) ?></div>
                    <div class="text-muted" style="font-size:11px"><?= e(substr($p['deskripsi']??'',0,45)) ?></div>
                </td>
                <td><span class="badge bg-secondary bg-opacity-10 text-secondary small"><?= ucfirst($p['kategori']) ?></span></td>
                <td class="small fw-semibold"><?= rupiah($p['harga']) ?></td>
                <td>
                    <?php if ($p['stok'] > 5): ?>
                        <span class="badge bg-success"><?= $p['stok'] ?></span>
                    <?php elseif ($p['stok'] > 0): ?>
                        <span class="badge bg-warning text-dark"><?= $p['stok'] ?></span>
                    <?php else: ?>
                        <span class="badge bg-danger">Habis</span>
                    <?php endif; ?>
                </td>
                <td><?= $p['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus sparepart \"<?= e($p['nama_part']) ?>\"?">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
