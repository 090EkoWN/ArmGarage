<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
requireLogin();

$pdo    = getDB();
$custId = currentCustomer()['id'];
$stmt   = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$custId]);
$cust = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? 'profil';

    if ($action === 'profil') {
        $nama    = trim($_POST['nama'] ?? '');
        $no_telp = trim($_POST['no_telp'] ?? '');
        $alamat  = trim($_POST['alamat'] ?? '');
        $plat    = strtoupper(trim($_POST['plat_nomor'] ?? ''));
        $jenis   = $_POST['jenis_kendaraan'] ?? 'motor';
        $merek   = trim($_POST['merek_kendaraan'] ?? '');
        $tahun   = (int)($_POST['tahun_kendaraan'] ?? 0);

        if (!$nama || !$no_telp || !$plat) {
            setFlash('error', 'Nama, no. telepon, dan plat nomor wajib diisi.');
        } else {
            $upd = $pdo->prepare("UPDATE customers SET nama=?,no_telp=?,alamat=?,plat_nomor=?,jenis_kendaraan=?,merek_kendaraan=?,tahun_kendaraan=? WHERE id=?");
            $upd->execute([$nama, $no_telp, $alamat, $plat, $jenis, $merek, $tahun ?: null, $custId]);

            // Refresh session
            $_SESSION['customer']['nama'] = $nama;
            setFlash('success', 'Profil berhasil diperbarui.');
            redirect('src/pages/user/profil.php');
        }
    }

    if ($action === 'password') {
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confPass= $_POST['confirm_password'] ?? '';

        if (!password_verify($oldPass, $cust['password'])) {
            setFlash('error', 'Password lama tidak sesuai.');
        } elseif (strlen($newPass) < 6) {
            setFlash('error', 'Password baru minimal 6 karakter.');
        } elseif ($newPass !== $confPass) {
            setFlash('error', 'Konfirmasi password tidak cocok.');
        } else {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE customers SET password=? WHERE id=?")->execute([$hash, $custId]);
            setFlash('success', 'Password berhasil diperbarui.');
            redirect('src/pages/user/profil.php');
        }
    }
}

$pageTitle = 'Profil Saya';
require_once dirname(__DIR__, 3) . '/src/includes/header.php';
?>

<div class="container py-4" style="max-width:640px">
    <h4 class="fw-bold mb-4"><i class="bi bi-person-gear text-primary me-2"></i>Profil Saya</h4>

    <!-- EDIT PROFIL -->
    <div class="card border-0 shadow-sm p-4 mb-4">
        <h6 class="fw-bold mb-4">Data Diri & Kendaraan</h6>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="profil">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?= e($cust['nama']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">No. Telepon <span class="text-danger">*</span></label>
                    <input type="tel" name="no_telp" class="form-control" value="<?= e($cust['no_telp']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Alamat</label>
                    <textarea name="alamat" rows="2" class="form-control"><?= e($cust['alamat'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Plat Nomor <span class="text-danger">*</span></label>
                    <input type="text" name="plat_nomor" class="form-control" value="<?= e($cust['plat_nomor']) ?>" style="text-transform:uppercase" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Jenis Kendaraan</label>
                    <select name="jenis_kendaraan" class="form-select">
                        <option value="motor" <?= $cust['jenis_kendaraan']==='motor'?'selected':'' ?>>Motor</option>
                        <option value="mobil" <?= $cust['jenis_kendaraan']==='mobil'?'selected':'' ?>>Mobil</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Merek / Tipe Kendaraan</label>
                    <input type="text" name="merek_kendaraan" class="form-control" value="<?= e($cust['merek_kendaraan'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Tahun</label>
                    <input type="number" name="tahun_kendaraan" class="form-control" value="<?= e($cust['tahun_kendaraan'] ?? '') ?>" min="1990" max="<?= date('Y') ?>">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- GANTI PASSWORD -->
    <div class="card border-0 shadow-sm p-4">
        <h6 class="fw-bold mb-4">Ganti Password</h6>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="action" value="password">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Password Lama</label>
                    <input type="password" name="old_password" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Password Baru</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Min. 6 karakter" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-warning px-4">
                        <i class="bi bi-lock me-1"></i>Ganti Password
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?>
