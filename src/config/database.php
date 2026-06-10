<?php
// Fungsi untuk membaca file .env secara manual
function loadEnv(string $path): void {
    // Jika file .env tidak ditemukan maka hentikan fungsi
    if (!file_exists($path)) return;
    // Membaca seluruh isi file menjadi array per baris
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    // Perulangan setiap baris pada file .env
    foreach ($lines as $line) {
        // Abaikan baris komentar yang diawali #
        if (str_starts_with(trim($line), '#')) continue;
        // Abaikan baris yang tidak mengandung tanda =
        if (!str_contains($line, '=')) continue;
        // Pisahkan key dan value berdasarkan tanda =
        [$key, $val] = array_map('trim', explode('=', $line, 2));
        // Simpan key dan value ke variabel environment
        if (!empty($key)) $_ENV[$key] = $val;
    }
}
// Menentukan lokasi file .env
$envPath = dirname(__DIR__, 2) . '/.env';
// Memanggil fungsi loadEnv()
loadEnv($envPath);

// ============================================================
// BASE_URL — deteksi otomatis subfolder XAMPP
// Jika project ada di htdocs/bengkel-ardians/, BASE_URL = /bengkel-ardians
// Jika di htdocs/ langsung, BASE_URL = (kosong)
// ============================================================

// Mengecek apakah BASE_URL belum pernah dibuat
if (!defined('BASE_URL')) {
    // Mengambil folder script yang sedang dijalankan
    $scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Cari posisi /public di path, ambil sebelumnya sebagai base
    $pubPos = strpos($scriptDir, '/public');
    // Jika ditemukan folder /public
    if ($pubPos !== false) {
        // Ambil path sebelum folder /public
        $base = substr($scriptDir, 0, $pubPos);
    } else {
        // Cari posisi folder /src
        $srcPos = strpos($scriptDir, '/src');
        // Ambil path sebelum /src, jika tidak ada gunakan path asli
        $base   = $srcPos !== false ? substr($scriptDir, 0, $srcPos) : $scriptDir;
    }
    // Membuat konstanta BASE_URL
    define('BASE_URL', rtrim($base, '/'));
}

// Fungsi untuk membuat koneksi database
function getDB(): PDO {
    // Menyimpan koneksi agar tidak dibuat berulang kali
    static $pdo = null;
    // Jika koneksi sudah ada langsung kembalikan
    if ($pdo !== null) return $pdo;

    // Mengambil host database dari .env
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    // Mengambil port database dari .env
    $port = $_ENV['DB_PORT'] ?? '3306';
    // Mengambil nama database dari .env
    $name = $_ENV['DB_NAME'] ?? 'arm_garage';
    // Mengambil username database dari .env
    $user = $_ENV['DB_USER'] ?? 'root';
    // Mengambil password database dari .env
    $pass = $_ENV['DB_PASS'] ?? '';

    // Membuat DSN koneksi MySQL
    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
    // Konfigurasi PDO
    $options = [
        // Menampilkan error dalam bentuk exception
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Hasil query berbentuk array associative
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Menonaktifkan emulate prepare agar lebih aman
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        // Membuat koneksi database
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Mengirim status error 500
        http_response_code(500);
        // Menampilkan pesan error dan menghentikan program
        die('<h3>Koneksi database gagal!</h3><p>' . htmlspecialchars($e->getMessage()) . '</p><p>Pastikan MySQL XAMPP sudah aktif dan database <strong>arm_garage</strong> sudah dibuat.</p>');
    }

    // Mengembalikan objek koneksi database
    return $pdo;
}