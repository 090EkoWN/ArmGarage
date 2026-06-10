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
// Membuat URL otomatis berdasarkan BASE_URL
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}
// Mengecek apakah customer sudah login
function isLoggedIn(): bool {
    return isset($_SESSION['customer_id']);
}
// Mengecek apakah admin sudah login
function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']);
}
// Memastikan user sudah login sebelum mengakses halaman tertentu
function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash'] = ['type' => 'warning', 'msg' => 'Silakan login terlebih dahulu.'];
        header('Location: ' . url('src/pages/auth/login.php'));
        exit;
    }
}
// Memastikan admin sudah login sebelum mengakses halaman admin
function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . url('src/pages/auth/admin_login.php'));
        exit;
    }
}
// Mengambil data customer yang sedang login
function currentCustomer(): array {
    return $_SESSION['customer'] ?? [];
}
// Mengambil data admin yang sedang login
function currentAdmin(): array {
    return $_SESSION['admin'] ?? [];
}
// Menyimpan flash message ke session
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
// Mengambil flash message lalu menghapusnya
function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}
// Menampilkan flash message dalam bentuk alert Bootstrap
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
    return "<div class=\"alert $cls alert-dismissible fade show\" role=\"alert\">$msg<button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button></div>";
}
// Mengubah angka menjadi format Rupiah
function rupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
// Mengubah tanggal database menjadi format Indonesia
function tglIndo(string $date): string {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $d = date_create($date);
    return date_format($d, 'd') . ' ' . $bulan[(int)date_format($d, 'n')] . ' ' . date_format($d, 'Y');
}
// Membuat badge status dengan warna berbeda sesuai kondisi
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
// Mengunggah file gambar ke folder uploads
function uploadGambar(array $file, string $subfolder = 'images'): string|false {
    // Daftar MIME type yang diperbolehkan
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
    // Mengambil MIME type file
    $ftype = $file['type'];
    // Jika MIME type tidak valid maka cek berdasarkan ekstensi
    if (!in_array($ftype, $allowed)) {
        $ext2 = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mimeMap = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp'
        ];
        $ftype = $mimeMap[$ext2] ?? $ftype;
    }
    // Validasi MIME type
    if (!in_array($ftype, $allowed)) return false;
    // Maksimal ukuran file 2 MB
    if ($file['size'] > 2 * 1024 * 1024) return false;
    // Memastikan upload berhasil
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    // Mengambil ekstensi file
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    // Jika ekstensi tidak valid maka gunakan jpg
    if (!in_array($ext, ['jpg','jpeg','png','webp'])) $ext = 'jpg';
    // Membuat nama file unik
    $name = 'img_' . time() . '_' . substr(md5(uniqid()), 0, 8) . '.' . $ext;
    // Menentukan folder root project
    $rootDir = dirname(__DIR__, 2);
    // Menentukan folder upload tujuan
    $dir = $rootDir . "/public/uploads/$subfolder/";
    // Membuat folder jika belum ada
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
        chmod($dir, 0777);
    }
    // Menentukan lokasi file tujuan
    $dest = $dir . $name;
    // Memindahkan file upload ke folder tujuan
    if (!move_uploaded_file($file['tmp_name'], $dest)) return false;
    // Mengembalikan path yang akan disimpan ke database
    return "uploads/$subfolder/$name";
}
// Menghapus file gambar dari server
function hapusGambar(string $path): void {
    // Jika path kosong maka hentikan fungsi
    if (empty($path)) return;
    // Menghapus slash di depan path
    $clean = ltrim($path, '/');
    // Mengambil root directory project
    $rootDir = dirname(__DIR__, 2);
    // Jika path sudah mengandung public
    if (str_starts_with($clean, 'public/')) {
        $full = $rootDir . '/' . $clean;
    }
    // Jika path diawali uploads
    elseif (str_starts_with($clean, 'uploads/')) {
        $full = $rootDir . '/public/' . $clean;
    }
    // Jika hanya nama file biasa
    else {
        $full = $rootDir . '/public/uploads/' . $clean;
    }
    // Menghapus file jika ditemukan
    if (file_exists($full)) unlink($full);
}
// Membuat URL QR Code pembayaran
function generateQRUrl(array $payment): string {
    // Mengambil nominal pembayaran
    $nominal = number_format($payment['total_bayar'], 0, '', '');
    // Mengambil nama provider pembayaran
    $provider = $payment['nama_provider'] ?? 'Transfer';
    // Mengambil nomor rekening tujuan
    $noRek = $payment['no_rekening'] ?? '';
    // Menggabungkan data QR
    $data = urlencode("Arm Garage|{$provider}|{$noRek}|{$nominal}");
    // Mengembalikan URL QR Google Chart
    return "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl={$data}&choe=UTF-8";
}
// ---- KEAMANAN ----
function e(string $str): string {
    // Mengubah karakter khusus menjadi HTML entity
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
function redirect(string $path): void {
    // Jika path berupa URL lengkap
    if (str_starts_with($path, 'http')) {
        // Redirect langsung ke URL tujuan
        header("Location: $path");
    } else {
        // Menambahkan BASE_URL secara otomatis
        header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    }
    // Menghentikan eksekusi script
    exit;
}
function csrfToken(): string {
    // Jika token belum ada
    if (empty($_SESSION['csrf_token'])) {
        // Membuat token acak 32 byte
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    // Mengembalikan token
    return $_SESSION['csrf_token'];
}
function verifyCsrf(): void {
    // Mengambil token dari form
    $token = $_POST['csrf_token'] ?? '';
    // Membandingkan token form dan session
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        // Mengirim status forbidden
        http_response_code(403);
        // Menghentikan proses
        die('CSRF token tidak valid. Silakan refresh halaman.');
    }
}
function env(string $key, string $default = ''): string {
    // Mengembalikan nilai ENV jika ada
    return $_ENV[$key] ?? $default;
}
// ---- GAMBAR URL ----
function imgUrl(?string $path): string {
    // Jika path kosong
    if (empty($path)) return '';
    // Jika sudah berupa URL lengkap
    if (str_starts_with($path, 'http')) return $path;
    // Menghapus slash di depan path
    $clean = ltrim($path, '/');
    // Jika path sudah mengandung folder public
    if (str_starts_with($clean, 'public/')) {
        // Langsung gabungkan dengan BASE_URL
        return BASE_URL . '/' . $clean;
    }
    // Tambahkan folder public secara otomatis
    return BASE_URL . '/public/' . $clean;
}
// ---- GAMBAR URL ----
function imgUrl(?string $path): string {
    // Jika path kosong maka kembalikan string kosong
    if (empty($path)) return '';
    // Jika path sudah berupa URL lengkap maka langsung dikembalikan
    if (str_starts_with($path, 'http')) return $path;
    // Menghapus slash di awal path
    $clean = ltrim($path, '/');
    // Jika path sudah mengandung folder public
    if (str_starts_with($clean, 'public/')) {
        // Gabungkan langsung dengan BASE_URL
        return BASE_URL . '/' . $clean;
    }
    // Menambahkan folder public ke path gambar
    return BASE_URL . '/public/' . $clean;
}
