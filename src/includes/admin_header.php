<?php
// Memulai output buffering untuk mencegah error "headers already sent"
ob_start();
// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) session_start();
// Memanggil file konfigurasi database
require_once dirname(__DIR__, 2) . '/src/config/database.php';
// Memanggil file helper
require_once dirname(__DIR__, 2) . '/src/includes/helpers.php';
// Memastikan pengguna yang mengakses adalah admin
requireAdmin();
// Mengambil nama aplikasi dari file .env
$appName   = env('APP_NAME', 'Arm Garage');
// Menentukan judul halaman
$pageTitle = $pageTitle ?? 'Admin Panel';
// Mengambil nama admin yang sedang login
$adminName = currentAdmin()['nama_lengkap'] ?? 'Admin';
// Mengambil BASE_URL project
$base      = BASE_URL;

// Membuat koneksi database
$pdo = getDB();
// Menghitung jumlah reservasi yang statusnya masih aktif
$statReservasi = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('menunggu','reserved','in_progress')")->fetchColumn();
// Menghitung jumlah pesan customer service yang belum dibaca
$statPesan     = $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='belum_dibaca'")->fetchColumn();
// Menghitung jumlah pembayaran yang menunggu konfirmasi
$statBayar     = $pdo->query("SELECT COUNT(*) FROM payments WHERE status_bayar='menunggu_konfirmasi'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Menentukan encoding karakter UTF-8 -->
    <meta charset="UTF-8">
    <!-- Agar tampilan responsive pada perangkat mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Judul halaman browser -->
    <title><?= e($pageTitle) ?> — Admin <?= e($appName) ?></title>
    <!-- Memanggil Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Memanggil Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Memanggil Google Font Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Memanggil CSS admin -->
    <link href="<?= $base ?>/public/css/admin.css" rel="stylesheet">
</head>
<!-- Body halaman admin -->
<body class="admin-body">
<!-- Wrapper utama layout admin -->
<div class="d-flex" id="adminWrapper">

<!-- SIDEBAR -->
<!-- Sidebar navigasi admin -->
<div class="admin-sidebar d-flex flex-column" id="adminSidebar">
    <!-- Bagian logo dan nama aplikasi -->
    <div class="sidebar-brand p-3 border-bottom">
        <!-- Link menuju dashboard admin -->
        <a href="<?= url('src/pages/admin/dashboard.php') ?>" class="text-decoration-none text-white d-flex align-items-center gap-2">
            <!-- Icon logo -->
            <i class="bi bi-wrench-adjustable-circle-fill text-warning fs-4"></i>
            <div>
                <!-- Nama aplikasi -->
                <div class="fw-bold small"><?= e($appName) ?></div>
                <!-- Keterangan panel admin -->
                <div class="text-secondary" style="font-size:11px">Admin Panel</div>
            </div>
        </a>
    </div>
    <!-- Menu navigasi sidebar -->
    <nav class="sidebar-nav flex-grow-1 p-2 overflow-auto">
        <?php
        // Mengambil nama file halaman yang sedang dibuka
        $current = basename($_SERVER['PHP_SELF']);
        // Fungsi untuk membuat item menu sidebar
        function navItem(string $path, string $icon, string $label, int $badge = 0, string $current = ''): void {
            // Mengambil nama file dari path
            $file   = basename($path);
            // Menentukan status aktif menu
            $active = ($file === $current) ? 'active' : '';
            // Membuat badge jika jumlah lebih dari 0
            $bdg    = $badge > 0 ? "<span class=\"badge bg-danger ms-auto\">$badge</span>" : '';
            // Membuat URL tujuan menu
            $href   = url($path);
            // Menampilkan item menu
            echo "<a href=\"{$href}\" class=\"nav-link {$active} d-flex align-items-center gap-2 px-3 py-2 rounded mb-1\">
                    <i class=\"bi bi-{$icon}\"></i><span>{$label}</span>{$bdg}
                  </a>";
        }
        // Menu Dashboard
        navItem('src/pages/admin/dashboard.php', 'speedometer2',  'Dashboard',  0,                  $current);
        // Menu Reservasi
        navItem('src/pages/admin/reservasi.php', 'calendar-check','Reservasi',  (int)$statReservasi,$current);
        // Menu Pembayaran
        navItem('src/pages/admin/pembayaran.php','credit-card',   'Pembayaran', (int)$statBayar,    $current);
        // Menu Layanan
        navItem('src/pages/admin/layanan.php',   'tools',         'Layanan',    0,                  $current);
        // Menu Sparepart
        navItem('src/pages/admin/sparepart.php', 'boxes',         'Sparepart',  0,                  $current);
        // Menu Customer
        navItem('src/pages/admin/customers.php', 'people',        'Customer',   0,                  $current);
        // Menu Pesan Customer Service
        navItem('src/pages/admin/pesan.php',     'chat-dots',     'Pesan CS',   (int)$statPesan,    $current);
        // Menu Riwayat
        navItem('src/pages/admin/history.php',   'clock-history', 'Riwayat',    0,                  $current);
        ?>
    </nav>
    <!-- Tombol logout -->
    <div class="p-3 border-top">
        <a href="<?= url('src/pages/auth/admin_logout.php') ?>" class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
    </div>
</div>

<!-- MAIN -->
<!-- Area utama konten admin -->
<div class="admin-main flex-grow-1 d-flex flex-column">
    <!-- Header bagian atas -->
    <header class="admin-topbar d-flex align-items-center px-4 gap-3">
        <!-- Tombol untuk membuka/menutup sidebar -->
        <button class="btn btn-sm btn-outline-secondary me-2" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <!-- Judul halaman aktif -->
        <div class="fw-semibold text-primary"><?= e($pageTitle) ?></div>
        <div class="ms-auto d-flex align-items-center gap-3">
            <!-- Menampilkan tanggal hari ini -->
            <span class="text-muted small d-none d-md-block"><?= date('l, d F Y') ?></span>
            <!-- Dropdown akun admin -->
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i><?= e($adminName) ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item text-danger" href="<?= url('src/pages/auth/admin_logout.php') ?>">
                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                    </a></li>
                </ul>
            </div>
        </div>
    </header>
    <!-- Area isi halaman admin -->
    <div class="admin-content p-4">
        <!-- Menampilkan pesan flash success atau error -->
        <?= renderFlash() ?>
        