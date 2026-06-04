<?php
// Load .env file manually
function loadEnv(string $path): void {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $val] = array_map('trim', explode('=', $line, 2));
        if (!empty($key)) $_ENV[$key] = $val;
    }
}

$envPath = dirname(__DIR__, 2) . '/.env';
loadEnv($envPath);

// ============================================================
// BASE_URL — deteksi otomatis subfolder XAMPP
// Jika project ada di htdocs/bengkel-ardians/, BASE_URL = /bengkel-ardians
// Jika di htdocs/ langsung, BASE_URL = (kosong)
// ============================================================
if (!defined('BASE_URL')) {
    $scriptDir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Cari posisi /public di path, ambil sebelumnya sebagai base
    $pubPos = strpos($scriptDir, '/public');
    if ($pubPos !== false) {
        $base = substr($scriptDir, 0, $pubPos);
    } else {
        $srcPos = strpos($scriptDir, '/src');
        $base   = $srcPos !== false ? substr($scriptDir, 0, $srcPos) : $scriptDir;
    }
    define('BASE_URL', rtrim($base, '/'));
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $port = $_ENV['DB_PORT'] ?? '3306';
    $name = $_ENV['DB_NAME'] ?? 'arm_garage';
    $user = $_ENV['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASS'] ?? '';

    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        die('<h3>Koneksi database gagal!</h3><p>' . htmlspecialchars($e->getMessage()) . '</p><p>Pastikan MySQL XAMPP sudah aktif dan database <strong>arm_garage</strong> sudah dibuat.</p>');
    }

    return $pdo;
}
