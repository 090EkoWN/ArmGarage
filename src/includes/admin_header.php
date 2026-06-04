<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__, 2) . '/src/config/database.php';
require_once dirname(__DIR__, 2) . '/src/includes/helpers.php';
requireAdmin();
$appName   = env('APP_NAME', 'Arm Garage');
$pageTitle = $pageTitle ?? 'Admin Panel';
$adminName = currentAdmin()['nama_lengkap'] ?? 'Admin';
$base      = BASE_URL;

$pdo = getDB();
$statReservasi = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('menunggu','reserved','in_progress')")->fetchColumn();
$statPesan     = $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='belum_dibaca'")->fetchColumn();
$statBayar     = $pdo->query("SELECT COUNT(*) FROM payments WHERE status_bayar='menunggu_konfirmasi'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Admin <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= $base ?>/public/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">
<div class="d-flex" id="adminWrapper">

<!-- SIDEBAR -->
<div class="admin-sidebar d-flex flex-column" id="adminSidebar">
    <div class="sidebar-brand p-3 border-bottom">
        <a href="<?= url('src/pages/admin/dashboard.php') ?>" class="text-decoration-none text-white d-flex align-items-center gap-2">
            <i class="bi bi-wrench-adjustable-circle-fill text-warning fs-4"></i>
            <div>
                <div class="fw-bold small"><?= e($appName) ?></div>
                <div class="text-secondary" style="font-size:11px">Admin Panel</div>
            </div>
        </a>
    </div>
    <nav class="sidebar-nav flex-grow-1 p-2 overflow-auto">
        <?php
        $current = basename($_SERVER['PHP_SELF']);
        function navItem(string $path, string $icon, string $label, int $badge = 0, string $current = ''): void {
            $file   = basename($path);
            $active = ($file === $current) ? 'active' : '';
            $bdg    = $badge > 0 ? "<span class=\"badge bg-danger ms-auto\">$badge</span>" : '';
            $href   = url($path);
            echo "<a href=\"{$href}\" class=\"nav-link {$active} d-flex align-items-center gap-2 px-3 py-2 rounded mb-1\">
                    <i class=\"bi bi-{$icon}\"></i><span>{$label}</span>{$bdg}
                  </a>";
        }
        navItem('src/pages/admin/dashboard.php', 'speedometer2',  'Dashboard',  0,                  $current);
        navItem('src/pages/admin/reservasi.php', 'calendar-check','Reservasi',  (int)$statReservasi,$current);
        navItem('src/pages/admin/pembayaran.php','credit-card',   'Pembayaran', (int)$statBayar,    $current);
        navItem('src/pages/admin/layanan.php',   'tools',         'Layanan',    0,                  $current);
        navItem('src/pages/admin/sparepart.php', 'boxes',         'Sparepart',  0,                  $current);
        navItem('src/pages/admin/customers.php', 'people',        'Customer',   0,                  $current);
        navItem('src/pages/admin/pesan.php',     'chat-dots',     'Pesan CS',   (int)$statPesan,    $current);
        navItem('src/pages/admin/history.php',   'clock-history', 'Riwayat',    0,                  $current);
        ?>
    </nav>
    <div class="p-3 border-top">
        <a href="<?= url('src/pages/auth/admin_logout.php') ?>" class="btn btn-outline-danger btn-sm w-100">
            <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
    </div>
</div>

<!-- MAIN -->
<div class="admin-main flex-grow-1 d-flex flex-column">
    <header class="admin-topbar d-flex align-items-center px-4 gap-3">
        <button class="btn btn-sm btn-outline-secondary me-2" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="fw-semibold text-primary"><?= e($pageTitle) ?></div>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="text-muted small d-none d-md-block"><?= date('l, d F Y') ?></span>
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
    <div class="admin-content p-4">
        <?= renderFlash() ?>
