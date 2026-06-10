<?php
// Memuat konfigurasi database
require_once dirname(__DIR__, 3) . '/src/config/database.php';
// Memuat helper dan fungsi umum
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';

// Jika admin sudah login arahkan ke dashboard
if (isAdminLoggedIn()) redirect('src/pages/admin/dashboard.php');

// Variabel untuk menyimpan pesan error login
$error = '';
// Proses ketika form login dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    verifyCsrf();
    // Ambil username dari form
    $username = trim($_POST['username'] ?? '');
    // Ambil password dari form
    $password = $_POST['password'] ?? '';

    // Pastikan username dan password terisi
    if (!empty($username) && !empty($password)) {
        // Membuat koneksi database
        $pdo  = getDB();
        // Query mencari admin berdasarkan username
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        // Eksekusi query
        $stmt->execute([$username]);
        // Ambil data admin
        $admin = $stmt->fetch();

        // Verifikasi password admin
        if ($admin && password_verify($password, $admin['password'])) {
            // Simpan ID admin ke session
            $_SESSION['admin_id'] = $admin['id'];
            // Simpan data admin ke session
            $_SESSION['admin']    = [
                'id'           => $admin['id'], // ID admin
                'username'     => $admin['username'], // Username admin
                'nama_lengkap' => $admin['nama_lengkap'], // Nama lengkap admin
            ];
            // Redirect ke dashboard admin
            redirect('src/pages/admin/dashboard.php');
        } else {
            // Pesan jika login gagal
            $error = 'Username atau password salah.';
        }
    } else {
        // Pesan jika form belum lengkap
        $error = 'Username dan password wajib diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Pengaturan karakter UTF-8 -->
    <meta charset="UTF-8">
    <!-- Responsive viewport -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Judul halaman -->
    <title>Admin Login — Arm Garage</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Font Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Tampilan halaman login */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #1e2130; min-height: 100vh; display: flex; align-items: center; }
        /* Card login */
        .login-card { background: #fff; border-radius: 16px; max-width: 380px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
        /* Input form */
        .form-control { border-radius: 8px; font-size: 14px; }
        /* Tombol login admin */
        .btn-admin { border-radius: 8px; font-weight: 700; }
    </style>
</head>
<body>
<div class="container">
    <!-- Container utama login -->
    <div class="mx-auto login-card p-4 p-md-5">
        <div class="text-center mb-4">
            <!-- Icon keamanan -->
            <i class="bi bi-shield-lock-fill text-primary" style="font-size:2.5rem"></i>
            <!-- Judul panel admin -->
            <h5 class="fw-bold mt-2">Admin Panel</h5>
            <!-- Subtitle halaman -->
            <p class="text-muted small">Arm Garage — Akses Terbatas</p>
        </div>

        <!-- Tampilkan error jika ada -->
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Form login admin -->
        <form method="POST">
            <!-- CSRF token keamanan -->
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="mb-3">
                <!-- Label username -->
                <label class="form-label fw-semibold small">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <!-- Input username -->
                    <input type="text" name="username" class="form-control" placeholder="Username admin"
                        value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <!-- Label password -->
                <label class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <!-- Input password -->
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
            </div>
            <!-- Tombol submit login -->
            <button type="submit" class="btn btn-primary w-100 btn-admin py-2">
                <i class="bi bi-shield-check me-2"></i>Masuk sebagai Admin
            </button>
        </form>

        <div class="text-center mt-4">
            <!-- Link kembali ke website utama -->
            <a href="<?= url('public/index.php') ?>" class="text-muted small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Website
            </a>
        </div>
    </div>
</div>
</body>
</html>