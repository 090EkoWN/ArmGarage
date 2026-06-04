<?php
// =============================================
// src/includes/helpers.php
// =============================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan BASE_URL sudah didefinisikan
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/database.php';
}

// ---- SHORTCUT URL ----
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

// ---- AUTH ----
function isLoggedIn(): bool {
    return isset($_SESSION['customer_id']);
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Silakan login terlebih dahulu.'];
        header('Location: ' . url('src/pages/auth/login.php'));
        exit;
    }
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . url('src/pages/auth/admin_login.php'));
        exit;
    }
}

function currentCustomer(): array {
    return $_SESSION['customer'] ?? [];
}

function currentAdmin(): array {
    return $_SESSION['admin'] ?? [];
}

// ---- FLASH MESSAGES ----
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function renderFlash(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $colors = [
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        'info'    => 'alert-info',
    ];
    $cls = $colors[$flash['type']] ?? 'alert-info';
    $msg = htmlspecialchars($flash['msg']);
    return "<div class=\"alert $cls alert-dismissible fade show\" role=\"alert\">
                $msg
                <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
            </div>";
}

// ---- FORMAT ----
function rupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function tglIndo(string $date): string {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $d = date_create($date);
    return date_format($d, 'd') . ' ' . $bulan[(int)date_format($d, 'n')] . ' ' . date_format($d, 'Y');
}

function statusBadge(string $status): string {
    $map = [
        'menunggu'           => ['bg-secondary',          'Menunggu'],
        'reserved'           => ['bg-primary',            'Dikonfirmasi'],
        'in_progress'        => ['bg-warning text-dark',  'Sedang Diproses'],
        'selesai'            => ['bg-success',            'Selesai'],
        'dibatalkan'         => ['bg-danger',             'Dibatalkan'],
        'menunggu_konfirmasi'=> ['bg-info text-dark',     'Menunggu Konfirmasi'],
        'lunas'              => ['bg-success',            'Lunas'],
        'gagal'              => ['bg-danger',             'Gagal'],
        'belum_dibaca'       => ['bg-danger',             'Belum Dibaca'],
        'dibaca'             => ['bg-warning text-dark',  'Dibaca'],
        'dibalas'            => ['bg-success',            'Dibalas'],
    ];
    [$cls, $label] = $map[$status] ?? ['bg-secondary', ucfirst($status)];
    return "<span class=\"badge $cls\">$label</span>";
}

// ---- UPLOAD GAMBAR ----
function uploadGambar(array $file, string $subfolder = 'images'): string|false {
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > 2 * 1024 * 1024) return false;

    $ext  = pathinfo($file['name'], PATHINFO_EXTENSION);
    $name = uniqid('img_') . '.' . strtolower($ext);
    $dir  = dirname(__DIR__, 2) . "/public/uploads/$subfolder/";

    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $dest = $dir . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;

    // Return URL path (pakai BASE_URL saat tampil)
    return "uploads/$subfolder/$name";
}

function hapusGambar(string $path): void {
    // path bisa berupa "uploads/layanan/img_xxx.jpg" atau path lama "/public/uploads/..."
    $clean = ltrim($path, '/');
    if (str_starts_with($clean, 'public/')) {
        $full = dirname(__DIR__, 2) . '/' . $clean;
    } elseif (str_starts_with($clean, 'uploads/')) {
        $full = dirname(__DIR__, 2) . '/public/' . $clean;
    } else {
        $full = dirname(__DIR__, 2) . '/public/uploads/' . $clean;
    }
    if (file_exists($full)) unlink($full);
}

// ---- QRIS ----
function generateQRUrl(array $payment): string {
    $nominal  = number_format($payment['total_bayar'], 0, '', '');
    $provider = $payment['nama_provider'] ?? 'Transfer';
    $noRek    = $payment['no_rekening'] ?? '';
    $data     = urlencode("Arm Garage|{$provider}|{$noRek}|{$nominal}");
    return "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl={$data}&choe=UTF-8";
}

// ---- KEAMANAN ----
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    // Kalau sudah URL penuh (http/https), redirect langsung
    if (str_starts_with($path, 'http')) {
        header("Location: $path");
    } else {
        // Tambah BASE_URL otomatis
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    }
    exit;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('CSRF token tidak valid. Silakan refresh halaman.');
    }
}

function env(string $key, string $default = ''): string {
    return $_ENV[$key] ?? $default;
}

// ---- GAMBAR URL ----
// Konversi path DB ke URL lengkap dengan BASE_URL
function imgUrl(string $path): string {
    if (empty($path)) return '';
    if (str_starts_with($path, 'http')) return $path;
    // Path dari DB: "uploads/layanan/img_xxx.jpg"
    return BASE_URL . '/public/' . ltrim($path, '/');
}
