<?php
// Memuat konfigurasi database
require_once dirname(__DIR__, 3) . '/src/config/database.php';
// Memuat helper dan fungsi umum aplikasi
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';

// Jika customer sudah login arahkan ke dashboard
if (isLoggedIn()) redirect('src/pages/user/dashboard.php');

// Variabel untuk menyimpan pesan error
$error = '';
// Proses ketika form login dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    verifyCsrf();
    // Ambil email dari form
    $email    = trim($_POST['email'] ?? '');
    // Ambil password dari form
    $password = $_POST['password'] ?? '';

    // Pastikan email dan password terisi
    if (!empty($email) && !empty($password)) {
        // Membuat koneksi database
        $pdo  = getDB();
        // Query mencari customer berdasarkan email aktif
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ? AND is_active = 1 LIMIT 1");
        // Eksekusi query
        $stmt->execute([$email]);
        // Ambil data customer
        $customer = $stmt->fetch();

        // Verifikasi password customer
        if ($customer && password_verify($password, $customer['password'])) {
            // Simpan ID customer ke session
            $_SESSION['customer_id'] = $customer['id'];
            // Simpan data customer ke session
            $_SESSION['customer']    = [
                'id'    => $customer['id'], // ID customer
                'nama'  => $customer['nama'], // Nama customer
                'email' => $customer['email'], // Email customer
            ];
            // Ambil tujuan redirect setelah login
            $redir = $_SESSION['redirect_after_login'] ?? 'src/pages/user/dashboard.php';
            // Hapus session redirect
            unset($_SESSION['redirect_after_login']);
            // Redirect ke halaman tujuan
            redirect($redir);
        } else {
            // Pesan jika login gagal
            $error = 'Email atau password salah.';
        }
    } else {
        // Pesan jika email atau password kosong
        $error = 'Email dan password wajib diisi.';
    }
}

// Judul halaman
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Pengaturan karakter UTF-8 -->
    <meta charset="UTF-8">
    <!-- Pengaturan responsive viewport -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Judul halaman browser -->
    <title>Login — Arm Garage</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Font Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Tampilan utama halaman login */
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg,#1a1a2e,#16213e,#0f3460); min-height: 100vh; display: flex; align-items: center; }
        /* Card login */
        .auth-card { background: #fff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.3); max-width: 420px; width: 100%; }
        /* Logo brand */
        .auth-brand i { font-size: 2.5rem; color: #ffc107; }
        /* Input form */
        .form-control { border-radius: 8px; }
        /* Tombol login */
        .btn-login { border-radius: 8px; font-weight: 600; }
        /* Garis pemisah */
        .divider { position: relative; text-align: center; margin: 1rem 0; }
        /* Garis divider */
        .divider::before { content: ''; position: absolute; top: 50%; left: 0; right: 0; height: 1px; background: #e9ecef; }
        /* Teks divider */
        .divider span { background: #fff; position: relative; padding: 0 12px; color: #6c757d; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <!-- Container utama login -->
    <div class="mx-auto auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            <!-- Link ke halaman utama -->
            <a href="<?= url('public/index.php') ?>" class="text-decoration-none">
                <!-- Logo bengkel -->
                <div class="auth-brand mb-2"><i class="bi bi-wrench-adjustable-circle-fill"></i></div>
                <!-- Nama aplikasi -->
                <h5 class="fw-bold text-dark">Arm Garage</h5>
            </a>
            <!-- Deskripsi halaman login -->
            <p class="text-muted small">Masuk ke akun pelanggan Anda</p>
        </div>

        <!-- Menampilkan pesan error -->
        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <!-- Form login customer -->
        <form method="POST">
            <!-- CSRF token keamanan -->
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="mb-3">
                <!-- Label email -->
                <label class="form-label fw-semibold small">Email</label>
                <div class="input-group">
                    <!-- Icon email -->
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <!-- Input email -->
                    <input type="email" name="email" class="form-control" placeholder="email@contoh.com"
                        value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <!-- Label password -->
                <label class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <!-- Icon password -->
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <!-- Input password -->
                    <input type="password" name="password" id="passInp" class="form-control" placeholder="Password Anda" required>
                    <!-- Tombol tampil/sembunyi password -->
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePass()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <!-- Tombol login -->
            <button type="submit" class="btn btn-warning w-100 btn-login py-2">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
            </button>
        </form>

        <!-- Divider -->
        <div class="divider mt-4"><span>atau</span></div>

        <div class="text-center">
            <!-- Informasi registrasi -->
            <p class="text-muted small mb-1">Belum punya akun?</p>
            <!-- Tombol menuju halaman registrasi -->
            <a href="<?= url('src/pages/auth/register.php') ?>" class="btn btn-outline-primary w-100 btn-login py-2">
                <i class="bi bi-person-plus me-2"></i>Daftar Sekarang
            </a>
        </div>

        <div class="text-center mt-4">
            <!-- Link kembali ke beranda -->
            <a href="<?= url('public/index.php') ?>" class="text-muted small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
<script>
// Fungsi menampilkan atau menyembunyikan password
function togglePass() {
    // Ambil elemen input password
    const inp = document.getElementById('passInp');
    // Ambil icon mata
    const ico = document.getElementById('eyeIcon');
    // Jika password sedang disembunyikan
    if (inp.type === 'password') { inp.type = 'text'; ico.className = 'bi bi-eye-slash'; }
    // Jika password sedang ditampilkan
    else { inp.type = 'password'; ico.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
