<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';

if (isLoggedIn()) redirect('src/pages/user/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$email]);
        $customer = $stmt->fetch();

        if ($customer && password_verify($password, $customer['password'])) {
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer']    = [
                'id'    => $customer['id'],
                'nama'  => $customer['nama'],
                'email' => $customer['email'],
            ];
            setFlash('success', 'Selamat datang, ' . $customer['nama'] . '!');
            $redir = $_SESSION['redirect_after_login'] ?? '/src/pages/user/dashboard.php';
            unset($_SESSION['redirect_after_login']);
            redirect($redir);
        } else {
            $error = 'Email atau password salah.';
        }
    } else {
        $error = 'Email dan password wajib diisi.';
    }
}

$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — Arm Garage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: linear-gradient(135deg,#1a1a2e,#16213e,#0f3460); min-height: 100vh; display: flex; align-items: center; }
        .auth-card { background: #fff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0,0,0,.3); max-width: 420px; width: 100%; }
        .auth-brand i { font-size: 2.5rem; color: #ffc107; }
        .form-control { border-radius: 8px; }
        .btn-login { border-radius: 8px; font-weight: 600; }
        .divider { position: relative; text-align: center; margin: 1rem 0; }
        .divider::before { content: ''; position: absolute; top: 50%; left: 0; right: 0; height: 1px; background: #e9ecef; }
        .divider span { background: #fff; position: relative; padding: 0 12px; color: #6c757d; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <div class="mx-auto auth-card p-4 p-md-5">
        <div class="text-center mb-4">
            <a href="<?= url('public/index.php') ?>" class="text-decoration-none">
                <div class="auth-brand mb-2"><i class="bi bi-wrench-adjustable-circle-fill"></i></div>
                <h5 class="fw-bold text-dark">Arm Garage</h5>
            </a>
            <p class="text-muted small">Masuk ke akun pelanggan Anda</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold small">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="email@contoh.com"
                        value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="passInp" class="form-control" placeholder="Password Anda" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePass()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn btn-warning w-100 btn-login py-2">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
            </button>
        </form>

        <div class="divider mt-4"><span>atau</span></div>

        <div class="text-center">
            <p class="text-muted small mb-1">Belum punya akun?</p>
            <a href="<?= url('src/pages/auth/register.php') ?>" class="btn btn-outline-primary w-100 btn-login py-2">
                <i class="bi bi-person-plus me-2"></i>Daftar Sekarang
            </a>
        </div>

        <div class="text-center mt-4">
            <a href="<?= url('public/index.php') ?>" class="text-muted small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
<script>
function togglePass() {
    const inp = document.getElementById('passInp');
    const ico = document.getElementById('eyeIcon');
    if (inp.type === 'password') { inp.type = 'text'; ico.className = 'bi bi-eye-slash'; }
    else { inp.type = 'password'; ico.className = 'bi bi-eye'; }
}
</script>
</body>
</html>
