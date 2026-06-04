<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/src/config/database.php';
require_once dirname(__DIR__, 2) . '/src/includes/helpers.php';
$appName  = env('APP_NAME', 'Arm Garage');
$waNumber = env('WA_NUMBER', '6281234567890');
$pageTitle = $pageTitle ?? $appName;
$base = BASE_URL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <link href="<?= $base ?>/public/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('public/index.php') ?>">
            <i class="bi bi-wrench-adjustable-circle-fill text-warning fs-4"></i>
            <span class="fw-bold"><?= e($appName) ?></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/index.php') ?>">
                        <i class="bi bi-house-door me-1"></i>Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/layanan.php') ?>">
                        <i class="bi bi-tools me-1"></i>Layanan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/sparepart.php') ?>">
                        <i class="bi bi-boxes me-1"></i>Sparepart
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/kontak.php') ?>">
                        <i class="bi bi-telephone me-1"></i>Kontak
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (isLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-outline-warning btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= e(currentCustomer()['nama'] ?? 'Akun') ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/dashboard.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/booking.php') ?>"><i class="bi bi-calendar-plus me-2"></i>Booking Servis</a></li>
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/history.php') ?>"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li>
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/profil.php') ?>"><i class="bi bi-person-gear me-2"></i>Profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= url('src/pages/auth/logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= url('src/pages/auth/login.php') ?>" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Login
                    </a>
                    <a href="<?= url('src/pages/auth/register.php') ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-person-plus me-1"></i>Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<div class="container mt-3">
    <?= renderFlash() ?>
</div>

<!-- WA Floating Button -->
<a href="https://wa.me/<?= e($waNumber) ?>" target="_blank" class="wa-float" title="Chat via WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>
