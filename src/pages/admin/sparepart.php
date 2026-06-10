<?php
// Judul halaman admin
$pageTitle = 'Kelola Sparepart';

// Memanggil header admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

// Proses ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF
    verifyCsrf();

    // Ambil aksi dari form
    $action = $_POST['action'] ?? '';

    // Tambah atau edit sparepart
    if (in_array($action, ['tambah','edit'])) {

        // Ambil data form
        $id     = (int)($_POST['id'] ?? 0);
        $nama   = trim($_POST['nama_part'] ?? '');
        $desc   = trim($_POST['deskripsi'] ?? '');
        $harga  = (float)($_POST['harga'] ?? 0);
        $stok   = (int)($_POST['stok'] ?? 0);
        $kat    = trim($_POST['kategori'] ?? 'umum');
        $active = isset($_POST['is_active']) ? 1 : 0;

        // Nama sparepart wajib diisi
        if (!$nama) { redirect('src/pages/admin/sparepart.php'); exit; }

        // Variabel penyimpan path gambar
        $gambar = null;

        // Jika ada file gambar yang diupload
        if (!empty($_FILES['gambar']['name'])) {

            // Upload gambar ke folder sparepart
            $gambar = uploadGambar($_FILES['gambar'], 'sparepart');

            // Jika upload gagal kembali ke halaman
            if (!$gambar) { redirect('src/pages/admin/sparepart.php'); exit; }
        }

        // Tambah data sparepart baru
        if ($action === 'tambah') {

            // Simpan data sparepart ke database
            $pdo->prepare("INSERT INTO spare_parts (nama_part,deskripsi,harga,stok,kategori,is_active,gambar) VALUES (?,?,?,?,?,?,?)")
                ->execute([$nama,$desc,$harga,$stok,$kat,$active,$gambar]);

        } else {

            // Jika edit dengan gambar baru
            if ($gambar) {

                // Ambil gambar lama
                $old = $pdo->prepare("SELECT gambar FROM spare_parts WHERE id=?");
                $old->execute([$id]);

                // Simpan path gambar lama
                $og  = $old->fetchColumn();

                // Hapus gambar lama jika ada
                if ($og) hapusGambar($og);

                // Update data termasuk gambar baru
                $pdo->prepare("UPDATE spare_parts SET nama_part=?,deskripsi=?,harga=?,stok=?,kategori=?,is_active=?,gambar=? WHERE id=?")
                    ->execute([$nama,$desc,$harga,$stok,$kat,$active,$gambar,$id]);

            } else {

                // Update data tanpa mengubah gambar
                $pdo->prepare("UPDATE spare_parts SET nama_part=?,deskripsi=?,harga=?,stok=?,kategori=?,is_active=? WHERE id=?")
                    ->execute([$nama,$desc,$harga,$stok,$kat,$active,$id]);
            }
        }

        // Kembali ke halaman sparepart
        redirect('src/pages/admin/sparepart.php');
    }

    // Hapus sparepart
    if ($action === 'hapus') {

        // Ambil ID sparepart
        $id = (int)$_POST['id'];

        // Ambil gambar lama
        $old = $pdo->prepare("SELECT gambar FROM spare_parts WHERE id=?");
        $old->execute([$id]);

        // Simpan path gambar
        $og = $old->fetchColumn();

        // Hapus file gambar jika ada
        if ($og) hapusGambar($og);

        // Hapus data sparepart
        $pdo->prepare("DELETE FROM spare_parts WHERE id=?")->execute([$id]);

        // Refresh halaman
        redirect('src/pages/admin/sparepart.php');
    }

    // Update stok cepat
    if ($action === 'update_stok') {

        // Ambil data stok baru
        $id   = (int)$_POST['id'];
        $stok = (int)$_POST['stok'];

        // Update stok di database
        $pdo->prepare("UPDATE spare_parts SET stok=? WHERE id=?")->execute([$stok,$id]);

        // Refresh halaman
        redirect('src/pages/admin/sparepart.php');
    }
}

// ID sparepart yang diedit
$editId = (int)($_GET['edit'] ?? 0);

// Menentukan apakah form ditampilkan
$showForm = ($_GET['action'] ?? '') === 'tambah' || $editId > 0;

// Data sparepart yang sedang diedit
$editData = null;

// Jika mode edit
if ($editId) {

    // Ambil data sparepart berdasarkan ID
    $e = $pdo->prepare("SELECT * FROM spare_parts WHERE id=?");
    $e->execute([$editId]);

    // Simpan hasil query
    $editData = $e->fetch();
}

// Ambil seluruh data sparepart
$parts = $pdo->query("SELECT * FROM spare_parts ORDER BY is_active DESC, kategori, nama_part")->fetchAll();
?>

<div class="page-header">
    <!-- Judul halaman -->
    <h4><i class="bi bi-boxes me-2"></i>Kelola Sparepart</h4>

    <!-- Tombol tambah sparepart -->
    <a href="?action=tambah" class="btn btn-warning">
        <i class="bi bi-plus-circle me-1"></i>Tambah Sparepart
    </a>
</div>

<!-- Form tambah/edit sparepart -->
<?php if ($showForm): ?>

<div class="form-card mb-4">

    <!-- Judul form -->
    <h6 class="fw-bold mb-4">
        <?= $editData ? 'Edit Sparepart' : 'Tambah Sparepart Baru' ?>
    </h6>

    <!-- Form input sparepart -->
    <form method="POST" enctype="multipart/form-data">

        <!-- Token keamanan -->
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- Aksi form -->
        <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'tambah' ?>">

        <!-- ID saat mode edit -->
        <?php if ($editData): ?>
            <input type="hidden" name="id" value="<?= $editData['id'] ?>">
        <?php endif; ?>

        <!-- Grid form -->
        <div class="row g-3">

            <!-- Nama sparepart -->
            <div class="col-md-5">
                <label class="form-label small fw-semibold">
                    Nama Sparepart <span class="text-danger">*</span>
                </label>
                <input type="text" name="nama_part" class="form-control"
                    value="<?= e($editData['nama_part'] ?? '') ?>" required>
            </div>

            <!-- Harga -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Harga (Rp)</label>
                <input type="number" name="harga" class="form-control"
                    value="<?= $editData['harga'] ?? 0 ?>" min="0">
            </div>

            <!-- Stok -->
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Stok</label>
                <input type="number" name="stok" class="form-control"
                    value="<?= $editData['stok'] ?? 0 ?>" min="0">
            </div>

            <!-- Kategori sparepart -->
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kategori</label>
                <select name="kategori" class="form-select">

                    <!-- Daftar kategori -->
                    <?php foreach (['sparepart rutin','sparepart berkala'] as $k): ?>

                    <option value="<?= $k ?>"
                        <?= ($editData['kategori']??'umum')===$k?'selected':'' ?>>
                        <?= ucfirst($k) ?>
                    </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <!-- Upload gambar -->
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Gambar</label>

                <input type="file" name="gambar"
                    class="form-control"
                    accept="image/jpeg,image/png"
                    data-preview="prevPart">

                <!-- Preview gambar lama -->
                <?php if (!empty($editData['gambar'])): ?>
                    <img src="<?= imgUrl($editData['gambar'] ?? '') ?>"
                        class="img-fluid rounded mt-1"
                        style="max-height:60px">
                <?php endif; ?>

                <!-- Preview gambar baru -->
                <img id="prevPart"
                    class="img-fluid rounded mt-1 d-none"
                    style="max-height:60px">
            </div>

            <!-- Status aktif -->
            <div class="col-md-2 d-flex align-items-center pt-4">
                <div class="form-check">

                    <input type="checkbox"
                        name="is_active"
                        class="form-check-input"
                        id="spChkActive"
                        <?= ($editData['is_active']??1)?'checked':'' ?>>

                    <label class="form-check-label small" for="spChkActive">
                        Aktif
                    </label>

                </div>
            </div>

            <!-- Deskripsi sparepart -->
            <div class="col-12">
                <label class="form-label small fw-semibold">Deskripsi</label>

                <textarea name="deskripsi"
                    rows="2"
                    class="form-control"><?= e($editData['deskripsi'] ?? '') ?></textarea>
            </div>

            <!-- Tombol aksi -->
            <div class="col-12 d-flex gap-2">

                <!-- Simpan data -->
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i>
                    <?= $editData ? 'Simpan Perubahan' : 'Tambah Sparepart' ?>
                </button>

                <!-- Batal -->
                <a href="<?= url('src/pages/admin/sparepart.php') ?>"
                    class="btn btn-outline-secondary">
                    Batal
                </a>

            </div>

        </div>
    </form>
</div>

<?php endif; ?>
<!-- Tabel daftar sparepart -->
<div class="admin-table">

    <!-- Wrapper responsive table -->
    <div class="table-responsive">

        <!-- Tabel data sparepart -->
        <table class="table table-hover mb-0 align-middle">

            <!-- Header tabel -->
            <thead>
                <tr>
                    <th>#</th>
                    <th>Gambar</th>
                    <th>Nama Part</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <!-- Isi tabel -->
            <tbody>

            <!-- Loop seluruh sparepart -->
            <?php foreach ($parts as $p): ?>

            <!-- Beri warna berbeda jika nonaktif -->
            <tr class="<?= !$p['is_active']?'table-light text-muted':'' ?>">

                <!-- ID sparepart -->
                <td class="small"><?= $p['id'] ?></td>

                <!-- Kolom gambar -->
                <td>

                    <!-- Jika ada gambar -->
                    <?php if ($p['gambar']): ?>

                        <img src="<?= imgUrl($p['gambar'] ?? '') ?>"
                             style="width:48px;height:36px;object-fit:cover;border-radius:6px">

                    <!-- Jika tidak ada gambar -->
                    <?php else: ?>

                        <div class="bg-light rounded d-flex align-items-center justify-content-center"
                             style="width:48px;height:36px">

                            <i class="bi bi-box text-muted small"></i>

                        </div>

                    <?php endif; ?>

                </td>

                <!-- Nama sparepart dan deskripsi singkat -->
                <td>

                    <!-- Nama sparepart -->
                    <div class="fw-semibold small">
                        <?= e($p['nama_part']) ?>
                    </div>

                    <!-- Potongan deskripsi -->
                    <div class="text-muted" style="font-size:11px">
                        <?= e(substr($p['deskripsi']??'',0,45)) ?>
                    </div>

                </td>

                <!-- Kategori sparepart -->
                <td>

                    <span class="badge bg-secondary bg-opacity-10 text-secondary small">
                        <?= ucfirst($p['kategori']) ?>
                    </span>

                </td>

                <!-- Harga sparepart -->
                <td class="small fw-semibold">
                    <?= rupiah($p['harga']) ?>
                </td>

                <!-- Informasi stok -->
                <td>

                    <!-- Stok aman -->
                    <?php if ($p['stok'] > 5): ?>

                        <span class="badge bg-success">
                            <?= $p['stok'] ?>
                        </span>

                    <!-- Stok menipis -->
                    <?php elseif ($p['stok'] > 0): ?>

                        <span class="badge bg-warning text-dark">
                            <?= $p['stok'] ?>
                        </span>

                    <!-- Stok habis -->
                    <?php else: ?>

                        <span class="badge bg-danger">
                            Habis
                        </span>

                    <?php endif; ?>

                </td>

                <!-- Status aktif/nonaktif -->
                <td>

                    <?= $p['is_active']
                        ? '<span class="badge bg-success">Aktif</span>'
                        : '<span class="badge bg-secondary">Nonaktif</span>' ?>

                </td>

                <!-- Tombol aksi -->
                <td>

                    <div class="d-flex gap-1">

                        <!-- Tombol edit -->
                        <a href="?edit=<?= $p['id'] ?>"
                           class="btn btn-sm btn-outline-primary">

                            <i class="bi bi-pencil"></i>

                        </a>

                        <!-- Form hapus -->
                        <form method="POST" class="d-inline">

                            <!-- Token CSRF -->
                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= csrfToken() ?>">

                            <!-- Aksi hapus -->
                            <input type="hidden"
                                   name="action"
                                   value="hapus">

                            <!-- ID sparepart -->
                            <input type="hidden"
                                   name="id"
                                   value="<?= $p['id'] ?>">

                            <!-- Tombol hapus -->
                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger"
                                    data-confirm="Hapus sparepart &quot;<?= e($p['nama_part']) ?>&quot;?">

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

<!-- Memanggil footer admin -->
<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
