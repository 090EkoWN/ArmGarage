<?php
// Memulai session jika belum ada session yang aktif
if (session_status() === PHP_SESSION_NONE) session_start();
// Memanggil file konfigurasi database
require_once dirname(__DIR__, 2) . '/src/config/database.php';
// Memanggil file helper
require_once dirname(__DIR__, 2) . '/src/includes/helpers.php';
// Mengambil nama aplikasi dari file .env
$appName  = env('APP_NAME', 'Arm Garage');
// Mengambil nomor WhatsApp dari file .env
$waNumber = env('WA_NUMBER', '089503344684');
// Menentukan judul halaman
$pageTitle = $pageTitle ?? $appName;
// Mengambil BASE_URL project
$base = BASE_URL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Menentukan encoding karakter UTF-8 -->
    <meta charset="UTF-8">
    <!-- Agar tampilan responsive pada perangkat mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Judul halaman browser -->
    <title><?= e($pageTitle) ?> — <?= e($appName) ?></title>
    <!-- Memanggil Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Memanggil Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Memanggil Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Sora:wght@700;800&display=swap" rel="stylesheet">
    <!-- Memanggil file CSS utama -->
    <link href="<?= $base ?>/public/css/style.css" rel="stylesheet">
</head>
<!-- Awal body website -->
<body>

<!-- Navbar utama -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container">
        <!-- Logo dan nama aplikasi -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('public/index.php') ?>">
            <i class="bi bi-wrench-adjustable-circle-fill text-warning fs-4"></i>
            <span class="fw-bold"><?= e($appName) ?></span>
        </a>

        <!-- Tombol menu mobile -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu navbar -->
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">

                <!-- Menu Beranda -->
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/index.php') ?>">
                        <i class="bi bi-house-door me-1"></i>Beranda
                    </a>
                </li>

                <!-- Menu Layanan -->
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/layanan.php') ?>">
                        <i class="bi bi-tools me-1"></i>Layanan
                    </a>
                </li>

                <!-- Menu Sparepart -->
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/sparepart.php') ?>">
                        <i class="bi bi-boxes me-1"></i>Sparepart
                    </a>
                </li>

                <!-- Menu Kontak -->
                <li class="nav-item">
                    <a class="nav-link" href="<?= url('public/kontak.php') ?>">
                        <i class="bi bi-telephone me-1"></i>Kontak
                    </a>
                </li>

            </ul>

            <!-- Area tombol akun -->
            <div class="d-flex align-items-center gap-2">

                <!-- Jika user sudah login -->
                <?php if (isLoggedIn()): ?>

                    <div class="dropdown">

                        <!-- Tombol dropdown akun -->
                        <button class="btn btn-outline-warning btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= e(currentCustomer()['nama'] ?? 'Akun') ?>
                        </button>

                        <!-- Menu dropdown akun -->
                        <ul class="dropdown-menu dropdown-menu-end">

                            <!-- Link dashboard user -->
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/dashboard.php') ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>

                            <!-- Link booking servis -->
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/booking.php') ?>"><i class="bi bi-calendar-plus me-2"></i>Booking Servis</a></li>

                            <!-- Link riwayat booking -->
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/history.php') ?>"><i class="bi bi-clock-history me-2"></i>Riwayat</a></li>

                            <!-- Link profil user -->
                            <li><a class="dropdown-item" href="<?= url('src/pages/user/profil.php') ?>"><i class="bi bi-person-gear me-2"></i>Profil</a></li>

                            <!-- Garis pemisah menu -->
                            <li><hr class="dropdown-divider"></li>

                            <!-- Tombol logout -->
                            <li><a class="dropdown-item text-danger" href="<?= url('src/pages/auth/logout.php') ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>

                        </ul>

                    </div>

                <!-- Jika user belum login -->
                <?php else: ?>

                    <!-- Tombol login -->
                    <a href="<?= url('src/pages/auth/login.php') ?>" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Login
                    </a>

                    <!-- Tombol daftar -->
                    <a href="<?= url('src/pages/auth/register.php') ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-person-plus me-1"></i>Daftar
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>
</nav>

<!-- Container untuk menampilkan flash message -->
<div class="container mt-3">
    <?= renderFlash() ?>
</div>

<!-- Tombol WhatsApp mengambang -->
<a href="https://wa.me/<?= e($waNumber) ?>" target="_blank" class="wa-float" title="Chat via WhatsApp">
    <i class="bi bi-whatsapp"></i>
</a>
