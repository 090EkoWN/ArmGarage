<?php
// router.php — php -S localhost:8000 router.php

$uri  = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);

// Cek file statis di public/ (css, js, images, uploads)
$staticFile = __DIR__ . '/public' . $path;
if ($path !== '/' && file_exists($staticFile) && !is_dir($staticFile)) {
    // Deteksi MIME type
    $ext  = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));
    $mime = [
        'css'  => 'text/css',
        'js'   => 'application/javascript',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2'=> 'font/woff2',
        'ttf'  => 'font/ttf',
        'map'  => 'application/json',
    ][$ext] ?? 'application/octet-stream';
    header("Content-Type: $mime");
    readfile($staticFile);
    exit;
}

// Route: / atau /index.php
if ($path === '/' || $path === '/index.php') {
    chdir(__DIR__);
    require __DIR__ . '/public/index.php';
    exit;
}

// Route: halaman publik
$publicPages = ['/layanan.php', '/sparepart.php', '/kontak.php'];
if (in_array($path, $publicPages)) {
    chdir(__DIR__);
    require __DIR__ . '/public' . $path;
    exit;
}

// Route: /src/** → file PHP langsung
if (str_starts_with($path, '/src/')) {
    $file = __DIR__ . $path;
    if (file_exists($file)) {
        chdir(__DIR__);
        require $file;
        exit;
    }
}

// 404
http_response_code(404);
echo "<!DOCTYPE html><html><body><h2>404 - Halaman tidak ditemukan</h2><p>Path: $path</p><a href='/'>Kembali ke Beranda</a></body></html>";
