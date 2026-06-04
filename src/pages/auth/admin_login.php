<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';

if (isAdminLoggedIn()) redirect('src/pages/admin/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin']    = [
                'id'           => $admin['id'],
                'username'     => $admin['username'],
                'nama_lengkap' => $admin['nama_lengkap'],
            ];
            redirect('src/pages/admin/dashboard.php');
        } else {
            $error = 'Username atau password salah.';
        }
    } else {
        $error = 'Username dan password wajib diisi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login — Arm Garage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #1e2130; min-height: 100vh; display: flex; align-items: center; }
        .login-card { background: #fff; border-radius: 16px; max-width: 380px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
        .form-control { border-radius: 8px; font-size: 14px; }
        .btn-admin { border-radius: 8px; font-weight: 700; }
    </style>
</head>
<body>
<div class="container">
    <div class="mx-auto login-card p-4 p-md-5">
        <div class="text-center mb-4">
            <i class="bi bi-shield-lock-fill text-primary" style="font-size:2.5rem"></i>
            <h5 class="fw-bold mt-2">Admin Panel</h5>
            <p class="text-muted small">BArm Garage — Akses Terbatas</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold small">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Username admin"
                        value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold small">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-admin py-2">
                <i class="bi bi-shield-check me-2"></i>Masuk sebagai Admin
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="<?= url('public/index.php') ?>" class="text-muted small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Website
            </a>
        </div>
    </div>
</div>
</body>
</html>
