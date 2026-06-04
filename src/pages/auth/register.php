<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';

if (isLoggedIn()) redirect('src/pages/user/dashboard.php');

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $old = $_POST;
    $pdo = getDB();

    $nama           = trim($_POST['nama'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $password       = $_POST['password'] ?? '';
    $password_conf  = $_POST['password_confirm'] ?? '';
    $no_telp        = trim($_POST['no_telp'] ?? '');
    $alamat         = trim($_POST['alamat'] ?? '');
    $plat_nomor     = strtoupper(trim($_POST['plat_nomor'] ?? ''));
    $jenis          = $_POST['jenis_kendaraan'] ?? 'motor';
    $merek          = trim($_POST['merek_kendaraan'] ?? '');
    $tahun          = (int)($_POST['tahun_kendaraan'] ?? 0);

    if (!$nama)        $errors[] = 'Nama wajib diisi.';
    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if (strlen($password) < 6)  $errors[] = 'Password minimal 6 karakter.';
    if ($password !== $password_conf) $errors[] = 'Konfirmasi password tidak cocok.';
    if (!$no_telp)     $errors[] = 'Nomor telepon wajib diisi.';
    if (!$plat_nomor)  $errors[] = 'Plat nomor wajib diisi.';

    if (empty($errors)) {
        $dup = $pdo->prepare("SELECT id FROM customers WHERE email = ?");
        $dup->execute([$email]);
        if ($dup->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan login.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO customers
                (nama, email, password, no_telp, alamat, plat_nomor, jenis_kendaraan, merek_kendaraan, tahun_kendaraan)
                VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$nama, $email, $hash, $no_telp, $alamat, $plat_nomor, $jenis, $merek, $tahun ?: null]);
            $id = $pdo->lastInsertId();

            $_SESSION['customer_id'] = $id;
            $_SESSION['customer']    = ['id' => $id, 'nama' => $nama, 'email' => $email];
            setFlash('success', 'Akun berhasil dibuat! Selamat datang, ' . $nama . '.');
            redirect('src/pages/user/dashboard.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar — Arm Garage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg,#1a1a2e,#16213e,#0f3460); min-height: 100vh; padding: 2rem 0; }
        .auth-card { background: #fff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.3); max-width: 560px; width: 100%; }
        .form-control, .form-select { border-radius: 8px; font-size: 14px; }
        .section-divider { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #6c757d; border-bottom: 1px solid #e9ecef; padding-bottom: 6px; margin: 1.25rem 0 1rem; }
    </style>
</head>
<body>
<div class="container">
    <div class="mx-auto auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            <a href="<?= url('public/index.php') ?>" class="text-decoration-none">
                <i class="bi bi-wrench-adjustable-circle-fill text-warning" style="font-size:2.5rem"></i>
                <h5 class="fw-bold text-dark mt-1">Arm Garage</h5>
            </a>
            <p class="text-muted small">Buat akun pelanggan baru</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <div class="section-divider">Data Diri</div>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?= e($old['nama'] ?? '') ?>" placeholder="Nama lengkap Anda" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="<?= e($old['email'] ?? '') ?>" placeholder="email@contoh.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">No. Telepon <span class="text-danger">*</span></label>
                    <input type="tel" name="no_telp" class="form-control" value="<?= e($old['no_telp'] ?? '') ?>" placeholder="08xxxxxxxxxx" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold small">Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap"><?= e($old['alamat'] ?? '') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 6 karakter" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirm" class="form-control" placeholder="Ulangi password" required>
                </div>
            </div>

            <div class="section-divider">Data Kendaraan</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Plat Nomor <span class="text-danger">*</span></label>
                    <input type="text" name="plat_nomor" class="form-control" value="<?= e($old['plat_nomor'] ?? '') ?>" placeholder="AD 1234 AB" required style="text-transform:uppercase">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Jenis Kendaraan</label>
                    <select name="jenis_kendaraan" class="form-select">
                        <option value="motor" <?= ($old['jenis_kendaraan'] ?? '') === 'motor' ? 'selected' : '' ?>>Motor</option>
                        <option value="mobil" <?= ($old['jenis_kendaraan'] ?? '') === 'mobil' ? 'selected' : '' ?>>Mobil</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Merek / Tipe Kendaraan</label>
                    <input type="text" name="merek_kendaraan" class="form-control" value="<?= e($old['merek_kendaraan'] ?? '') ?>" placeholder="Honda Beat, Toyota Avanza, dll.">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Tahun</label>
                    <input type="number" name="tahun_kendaraan" class="form-control" value="<?= e($old['tahun_kendaraan'] ?? '') ?>" placeholder="2020" min="1990" max="<?= date('Y') ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-warning w-100 fw-bold py-2 mt-4" style="border-radius:8px">
                <i class="bi bi-person-check me-2"></i>Buat Akun
            </button>
        </form>

        <div class="text-center mt-3">
            <span class="text-muted small">Sudah punya akun? </span>
            <a href="<?= url('src/pages/auth/login.php') ?>" class="small fw-semibold">Masuk di sini</a>
        </div>
        <div class="text-center mt-2">
            <a href="<?= url('public/index.php') ?>" class="text-muted small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
</body>
</html>
