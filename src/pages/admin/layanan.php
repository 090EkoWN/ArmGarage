<?php
// Menentukan judul halaman
$pageTitle = 'Kelola Layanan';

// Memanggil header halaman admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

// Memproses data ketika form dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Memverifikasi CSRF Token untuk keamanan form
    verifyCsrf();

    // Mengambil token submit saat ini
    $submitToken = $_POST['submit_token'] ?? '';

    // Mengambil token submit sebelumnya dari session
    $lastToken = $_SESSION['last_submit_token'] ?? '';

    // Mencegah pengiriman form ganda (double submit)
    if ($submitToken && $submitToken === $lastToken) {
        redirect('src/pages/admin/layanan.php');
        exit;
    }

    // Menyimpan token submit terbaru ke session
    if ($submitToken) {
        $_SESSION['last_submit_token'] = $submitToken;
    }

    // Mengambil aksi yang dipilih (tambah, edit, hapus)
    $action = $_POST['action'] ?? '';

    // Memproses tambah atau edit layanan
    if ($action === 'tambah' || $action === 'edit') {

        // Mengambil data layanan dari form
        $id = (int)($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_layanan'] ?? '');
        $desc = trim($_POST['deskripsi'] ?? '');
        $harga = (float)str_replace(['.', ','], ['', '.'], $_POST['harga_estimasi'] ?? 0);
        $durasi = (int)($_POST['durasi_estimasi'] ?? 60);
        $kat = trim($_POST['kategori'] ?? 'umum');
        $active = isset($_POST['is_active']) ? 1 : 0;

        // Validasi nama layanan wajib diisi
        if (!$nama) {
            redirect('src/pages/admin/layanan.php');
            exit;
        }

        // Variabel penyimpanan nama file gambar
        $gambar = null;

        // Mengunggah gambar jika ada file yang dipilih
        if (!empty($_FILES['gambar']['name'])) {
            $gambar = uploadGambar($_FILES['gambar'], 'layanan');

            // Kembali ke halaman jika upload gagal
            if (!$gambar) {
                redirect('src/pages/admin/layanan.php');
                exit;
            }
        }

        // Menambahkan layanan baru ke database
        if ($action === 'tambah') {

            $ins = $pdo->prepare("
                INSERT INTO services
                (nama_layanan,deskripsi,harga_estimasi,durasi_estimasi,kategori,is_active,gambar)
                VALUES (?,?,?,?,?,?,?)
            ");

            $ins->execute([
                $nama,
                $desc,
                $harga,
                $durasi,
                $kat,
                $active,
                $gambar
            ]);

        } else {

            // Mengubah data layanan yang sudah ada
            if ($gambar) {

                // Mengambil gambar lama
                $old = $pdo->prepare("SELECT gambar FROM services WHERE id=?");
                $old->execute([$id]);

                $oldGambar = $old->fetchColumn();

                // Menghapus gambar lama dari server
                if ($oldGambar) {
                    hapusGambar($oldGambar);
                }

                // Update data termasuk gambar baru
                $pdo->prepare("
                    UPDATE services
                    SET nama_layanan=?,deskripsi=?,harga_estimasi=?,
                        durasi_estimasi=?,kategori=?,is_active=?,gambar=?
                    WHERE id=?
                ")->execute([
                    $nama,
                    $desc,
                    $harga,
                    $durasi,
                    $kat,
                    $active,
                    $gambar,
                    $id
                ]);

            } else {

                // Update data tanpa mengganti gambar
                $pdo->prepare("
                    UPDATE services
                    SET nama_layanan=?,deskripsi=?,harga_estimasi=?,
                        durasi_estimasi=?,kategori=?,is_active=?
                    WHERE id=?
                ")->execute([
                    $nama,
                    $desc,
                    $harga,
                    $durasi,
                    $kat,
                    $active,
                    $id
                ]);
            }
        }

        // Kembali ke halaman layanan setelah proses berhasil
        redirect('src/pages/admin/layanan.php');
        exit;
    }

    // Memproses penghapusan layanan
    if ($action === 'hapus') {

        // Mengambil id layanan
        $id = (int)$_POST['id'];

        // Mengambil nama file gambar lama
        $old = $pdo->prepare("SELECT gambar FROM services WHERE id=?");
        $old->execute([$id]);

        $oldGambar = $old->fetchColumn();

        // Menghapus file gambar dari server
        if ($oldGambar) {
            hapusGambar($oldGambar);
        }

        // Menghapus data layanan dari database
        $pdo->prepare("DELETE FROM services WHERE id=?")->execute([$id]);

        redirect('src/pages/admin/layanan.php');
        exit;
    }
}

// Mengambil id layanan yang akan diedit
$editId = (int)($_GET['edit'] ?? 0);

// Menentukan apakah form tambah/edit ditampilkan
$showForm = ($_GET['action'] ?? '') === 'tambah' || $editId > 0;

// Variabel data layanan yang akan diedit
$editData = null;

// Mengambil data layanan berdasarkan id edit
if ($editId) {
    $e = $pdo->prepare("SELECT * FROM services WHERE id=?");
    $e->execute([$editId]);
    $editData = $e->fetch();
}

// Mengambil seluruh data layanan dari database
$services = $pdo->query("
    SELECT * FROM services
    ORDER BY is_active DESC, kategori, nama_layanan
")->fetchAll();
?>
<!-- Header halaman kelola layanan -->
<div class="page-header">
    <h4><i class="bi bi-tools me-2"></i>Kelola Layanan</h4>

    <!-- Tombol menuju form tambah layanan -->
    <a href="?action=tambah" class="btn btn-warning">
        <i class="bi bi-plus-circle me-1"></i>Tambah Layanan
    </a>
</div>

<!-- Menampilkan form jika mode tambah atau edit aktif -->
<?php if ($showForm): ?>
<div class="form-card mb-4">

    <!-- Judul form sesuai aksi -->
    <h6 class="fw-bold mb-4">
        <?= $editData ? 'Edit Layanan' : 'Tambah Layanan Baru' ?>
    </h6>

    <!-- Form tambah/edit layanan -->
    <form method="POST" enctype="multipart/form-data">

        <!-- Token keamanan CSRF -->
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- Token untuk mencegah double submit -->
        <input type="hidden" name="submit_token" value="<?= uniqid('submit_', true) ?>">

        <!-- Menentukan aksi form -->
        <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'tambah' ?>">

        <!-- Menyimpan id layanan saat edit -->
        <?php if ($editData): ?>
        <input type="hidden" name="id" value="<?= $editData['id'] ?>">
        <?php endif; ?>

        <div class="row g-3">

            <!-- Input nama layanan -->
            <div class="col-md-6">
                <label class="form-label small fw-semibold">
                    Nama Layanan <span class="text-danger">*</span>
                </label>
                <input type="text" name="nama_layanan" class="form-control"
                    value="<?= e($editData['nama_layanan'] ?? '') ?>" required>
            </div>

            <!-- Input harga estimasi -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">
                    Harga Estimasi (Rp)
                </label>
                <input type="number" name="harga_estimasi" class="form-control"
                    value="<?= $editData['harga_estimasi'] ?? 0 ?>" min="0">
            </div>

            <!-- Input durasi estimasi layanan -->
            <div class="col-md-3">
                <label class="form-label small fw-semibold">
                    Durasi (menit)
                </label>
                <input type="number" name="durasi_estimasi" class="form-control"
                    value="<?= $editData['durasi_estimasi'] ?? 60 ?>" min="1">
            </div>

            <!-- Pilihan kategori layanan -->
            <div class="col-md-4">
                <label class="form-label small fw-semibold">
                    Kategori
                </label>

                <select name="kategori" class="form-select">
                    <?php foreach (['service berat','service ringan'] as $k): ?>

                    <!-- Menampilkan pilihan kategori -->
                    <option value="<?= $k ?>"
                        <?= ($editData['kategori']??'umum')===$k?'selected':'' ?>>
                        <?= ucfirst(str_replace('_',' ',$k)) ?>
                    </option>

                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Upload gambar layanan -->
            <div class="col-md-4">
                <label class="form-label small fw-semibold">
                    Gambar (JPG/PNG, max 2MB)
                </label>

                <input type="file" name="gambar"
                    class="form-control"
                    accept="image/jpeg,image/png"
                    data-preview="prevLayanan">

                <!-- Menampilkan gambar lama saat edit -->
                <?php if (!empty($editData['gambar'])): ?>
                    <img src="<?= imgUrl($editData['gambar'] ?? '') ?>"
                        class="img-fluid rounded mt-1"
                        style="max-height:60px"
                        alt="Gambar">
                <?php endif; ?>

                <!-- Preview gambar baru -->
                <img id="prevLayanan"
                    class="img-fluid rounded mt-1 d-none"
                    style="max-height:60px"
                    alt="">
            </div>

            <!-- Status aktif layanan -->
            <div class="col-md-4 d-flex align-items-center pt-4">
                <div class="form-check">

                    <!-- Checkbox aktif/nonaktif -->
                    <input type="checkbox"
                        name="is_active"
                        class="form-check-input"
                        id="chkActive"
                        value="1"
                        <?= ($editData['is_active']??1) ? 'checked' : '' ?>>

                    <label class="form-check-label small" for="chkActive">
                        Aktif (tampil di website)
                    </label>

                </div>
            </div>

            <!-- Input deskripsi layanan -->
            <div class="col-12">
                <label class="form-label small fw-semibold">
                    Deskripsi
                </label>

                <textarea name="deskripsi"
                    rows="3"
                    class="form-control"><?= e($editData['deskripsi'] ?? '') ?></textarea>
            </div>

            <!-- Tombol aksi form -->
            <div class="col-12 d-flex gap-2">

                <!-- Tombol simpan -->
                <button type="submit"
                    class="btn btn-primary px-4"
                    id="submitBtn">
                    <i class="bi bi-save me-1"></i>
                    <?= $editData ? 'Simpan Perubahan' : 'Tambah Layanan' ?>
                </button>

                <!-- Tombol batal -->
                <a href="<?= url('src/pages/admin/layanan.php') ?>"
                    class="btn btn-outline-secondary">
                    Batal
                </a>

            </div>

        </div>
    </form>
</div>
<?php endif; ?>

<!-- Tabel daftar layanan -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">

            <!-- Header tabel -->
            <thead>
                <tr>
                    <th>#</th>
                    <th>Gambar</th>
                    <th>Nama Layanan</th>
                    <th>Kategori</th>
                    <th>Harga Estimasi</th>
                    <th>Durasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <!-- Menampilkan seluruh data layanan -->
            <?php foreach ($services as $s): ?>

            <!-- Memberi warna berbeda jika layanan nonaktif -->
            <tr class="<?= !$s['is_active']?'table-light text-muted':'' ?>">

                <!-- ID layanan -->
                <td class="small"><?= $s['id'] ?></td>

                <!-- Gambar layanan -->
                <td>

                    <!-- Menampilkan gambar jika tersedia -->
                    <?php if ($s['gambar']): ?>
                        <img src="<?= imgUrl($s['gambar'] ?? '') ?>"
                            style="width:48px;height:36px;object-fit:cover;border-radius:6px"
                            alt="">
                    <?php else: ?>

                    <!-- Placeholder jika gambar tidak tersedia -->
                    <div class="bg-light rounded d-flex align-items-center justify-content-center"
                        style="width:48px;height:36px">
                        <i class="bi bi-image text-muted small"></i>
                    </div>

                    <?php endif; ?>

                </td>

                <!-- Informasi layanan -->
                <td>
                    <div class="fw-semibold small">
                        <?= e($s['nama_layanan']) ?>
                    </div>

                    <div class="text-muted" style="font-size:11px">
                        <?= e(substr($s['deskripsi']??'',0,50)) ?>
                    </div>
                </td>

                <!-- Kategori layanan -->
                <td>
                    <span class="badge bg-secondary bg-opacity-10 text-secondary">
                        <?= e(ucfirst(str_replace('_',' ',$s['kategori']))) ?>
                    </span>
                </td>

                <!-- Harga estimasi -->
                <td class="small fw-semibold">
                    <?= rupiah($s['harga_estimasi']) ?>
                </td>

                <!-- Durasi estimasi -->
                <td class="small">
                    <?= $s['durasi_estimasi'] ?> mnt
                </td>

                <!-- Status layanan -->
                <td>
                    <?= $s['is_active']
                        ? '<span class="badge bg-success">Aktif</span>'
                        : '<span class="badge bg-secondary">Nonaktif</span>' ?>
                </td>

                <!-- Tombol aksi -->
                <td>
                    <div class="d-flex gap-1">

                        <!-- Tombol edit -->
                        <a href="?edit=<?= $s['id'] ?>"
                            class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>

                        <!-- Form hapus layanan -->
                        <form method="POST" class="d-inline delete-form">

                            <!-- Token CSRF -->
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                            <!-- Token submit -->
                            <input type="hidden" name="submit_token" value="<?= uniqid('submit_', true) ?>">

                            <!-- Aksi hapus -->
                            <input type="hidden" name="action" value="hapus">

                            <!-- ID layanan -->
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">

                            <!-- Tombol hapus -->
                            <button type="submit"
                                class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus layanan &quot;<?= e($s['nama_layanan']) ?>&quot;?">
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

<script>
// Menunggu halaman selesai dimuat
document.addEventListener('DOMContentLoaded', () => {

    // Mengambil seluruh form POST
    const forms = document.querySelectorAll('form[method="POST"]');

    forms.forEach(form => {

        // Event saat form disubmit
        form.addEventListener('submit', function(e) {

            // Mengambil tombol submit
            const submitBtn = form.querySelector('button[type="submit"]');

            // Mencegah submit ganda
            if (submitBtn && submitBtn.disabled) {
                e.preventDefault();
                return false;
            }

            // Mengubah tombol menjadi loading
            if (submitBtn) {

                submitBtn.disabled = true;

                const originalText = submitBtn.innerHTML;

                submitBtn.innerHTML =
                    '<i class="spinner-border spinner-border-sm me-1"></i>Menyimpan...';

                // Mengembalikan tombol setelah 5 detik
                setTimeout(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }, 5000);

            }
        });
    });
});
</script>

<?php
// Memanggil footer admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php';
?>
