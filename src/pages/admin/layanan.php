<?php
$pageTitle = 'Kelola Layanan';
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah' || $action === 'edit') {
        $id      = (int)($_POST['id'] ?? 0);
        $nama    = trim($_POST['nama_layanan'] ?? '');
        $desc    = trim($_POST['deskripsi'] ?? '');
        $harga   = (float)str_replace(['.', ','], ['', '.'], $_POST['harga_estimasi'] ?? 0);
        $durasi  = (int)($_POST['durasi_estimasi'] ?? 60);
        $kat     = trim($_POST['kategori'] ?? 'umum');
        $active  = isset($_POST['is_active']) ? 1 : 0;

        if (!$nama) { setFlash('error', 'Nama layanan wajib diisi.'); redirect('src/pages/admin/layanan.php'); }

        $gambar = null;
        if (!empty($_FILES['gambar']['name'])) {
            $gambar = uploadGambar($_FILES['gambar'], 'layanan');
            if (!$gambar) { setFlash('error', 'Gagal upload gambar. JPG/PNG max 2MB.'); redirect('src/pages/admin/layanan.php'); }
        }

        if ($action === 'tambah') {
            $ins = $pdo->prepare("INSERT INTO services (nama_layanan,deskripsi,harga_estimasi,durasi_estimasi,kategori,is_active,gambar) VALUES (?,?,?,?,?,?,?)");
            $ins->execute([$nama,$desc,$harga,$durasi,$kat,$active,$gambar]);
            setFlash('success', "Layanan \"$nama\" berhasil ditambahkan.");
        } else {
            if ($gambar) {
                // Hapus gambar lama
                $old = $pdo->prepare("SELECT gambar FROM services WHERE id=?"); $old->execute([$id]);
                $oldGambar = $old->fetchColumn();
                if ($oldGambar) hapusGambar($oldGambar);
                $pdo->prepare("UPDATE services SET nama_layanan=?,deskripsi=?,harga_estimasi=?,durasi_estimasi=?,kategori=?,is_active=?,gambar=? WHERE id=?")
                    ->execute([$nama,$desc,$harga,$durasi,$kat,$active,$gambar,$id]);
            } else {
                $pdo->prepare("UPDATE services SET nama_layanan=?,deskripsi=?,harga_estimasi=?,durasi_estimasi=?,kategori=?,is_active=? WHERE id=?")
                    ->execute([$nama,$desc,$harga,$durasi,$kat,$active,$id]);
            }
            setFlash('success', "Layanan berhasil diperbarui.");
        }
        redirect('src/pages/admin/layanan.php');
    }

    if ($action === 'hapus') {
        $id  = (int)$_POST['id'];
        $old = $pdo->prepare("SELECT gambar FROM services WHERE id=?"); $old->execute([$id]);
        $oldGambar = $old->fetchColumn();
        if ($oldGambar) hapusGambar($oldGambar);
        $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);
        setFlash('success', 'Layanan berhasil dihapus.');
        redirect('src/pages/admin/layanan.php');
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$showForm = ($_GET['action'] ?? '') === 'tambah' || $editId > 0;
$editData = null;
if ($editId) {
    $e = $pdo->prepare("SELECT * FROM services WHERE id=?"); $e->execute([$editId]);
    $editData = $e->fetch();
}

$services = $pdo->query("SELECT * FROM services ORDER BY is_active DESC, kategori, nama_layanan")->fetchAll();
?>

<div class="page-header">
    <h4><i class="bi bi-tools me-2"></i>Kelola Layanan</h4>
    <a href="?action=tambah" class="btn btn-warning"><i class="bi bi-plus-circle me-1"></i>Tambah Layanan</a>
</div>

<!-- FORM -->
<?php if ($showForm): ?>
<div class="form-card mb-4">
    <h6 class="fw-bold mb-4"><?= $editData ? 'Edit Layanan' : 'Tambah Layanan Baru' ?></h6>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'tambah' ?>">
        <?php if ($editData): ?><input type="hidden" name="id" value="<?= $editData['id'] ?>"><?php endif; ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nama Layanan <span class="text-danger">*</span></label>
                <input type="text" name="nama_layanan" class="form-control" value="<?= e($editData['nama_layanan'] ?? '') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Harga Estimasi (Rp)</label>
                <input type="number" name="harga_estimasi" class="form-control" value="<?= $editData['harga_estimasi'] ?? 0 ?>" min="0">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Durasi (menit)</label>
                <input type="number" name="durasi_estimasi" class="form-control" value="<?= $editData['durasi_estimasi'] ?? 60 ?>" min="1">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Kategori</label>
                <select name="kategori" class="form-select">
                    <?php foreach (['perawatan','tune_up','cleaning','ban','rem','kelistrikan','umum'] as $k): ?>
                    <option value="<?= $k ?>" <?= ($editData['kategori']??'umum')===$k?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$k)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Gambar (JPG/PNG, max 2MB)</label>
                <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png" data-preview="prevLayanan">
                <?php if (!empty($editData['gambar'])): ?>
                    <img src=\"<?= imgUrl($editData['gambar'] ?? '') ?>\" class="img-fluid rounded mt-1" style="max-height:60px" alt="Gambar">
                <?php endif; ?>
                <img id="prevLayanan" class="img-fluid rounded mt-1 d-none" style="max-height:60px" alt="">
            </div>
            <div class="col-md-4 d-flex align-items-center pt-4">
                <div class="form-check">
                    <input type="checkbox" name="is_active" class="form-check-input" id="chkActive" value="1"
                        <?= ($editData['is_active']??1) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chkActive">Aktif (tampil di website)</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi</label>
                <textarea name="deskripsi" rows="3" class="form-control"><?= e($editData['deskripsi'] ?? '') ?></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i><?= $editData ? 'Simpan Perubahan' : 'Tambah Layanan' ?>
                </button>
                <a href="<?= url('src/pages/admin/layanan.php') ?>" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- TABEL LAYANAN -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>#</th><th>Gambar</th><th>Nama Layanan</th><th>Kategori</th>
                <th>Harga Estimasi</th><th>Durasi</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
            <tr class="<?= !$s['is_active']?'table-light text-muted':'' ?>">
                <td class="small"><?= $s['id'] ?></td>
                <td>
                    <?php if ($s['gambar']): ?>
                        <img src=\"<?= imgUrl($s['gambar'] ?? '') ?>\" style="width:48px;height:36px;object-fit:cover;border-radius:6px" alt="">
                    <?php else: ?>
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:48px;height:36px">
                            <i class="bi bi-image text-muted small"></i>
                        </div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold small"><?= e($s['nama_layanan']) ?></div>
                    <div class="text-muted" style="font-size:11px"><?= e(substr($s['deskripsi']??'',0,50)) ?></div>
                </td>
                <td><span class="badge bg-secondary bg-opacity-10 text-secondary"><?= e(ucfirst(str_replace('_',' ',$s['kategori']))) ?></span></td>
                <td class="small fw-semibold"><?= rupiah($s['harga_estimasi']) ?></td>
                <td class="small"><?= $s['durasi_estimasi'] ?> mnt</td>
                <td><?= $s['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus layanan \"<?= e($s['nama_layanan']) ?>\"?">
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
