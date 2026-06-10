<?php

// router.php digunakan saat menjalankan server bawaan PHP:
// php -S localhost:8000 router.php

// Mengambil URI (alamat lengkap setelah domain)
// Contoh: http://localhost:8000/kontak.php
// REQUEST_URI = /kontak.php
$uri = $_SERVER['REQUEST_URI'];

// Mengambil hanya bagian path dari URI
// Misalnya:
// /kontak.php?nama=budi
// menjadi:
// /kontak.php
$path = parse_url($uri, PHP_URL_PATH);


// =======================================================
// CEK FILE STATIS (CSS, JS, GAMBAR, FONT, DLL)
// =======================================================

// Membuat path file fisik di folder public
// Misalnya:
// $path = /css/style.css
// hasil:
// D:/project/public/css/style.css
$staticFile = __DIR__ . '/public' . $path;

// Jika:
// 1. Bukan halaman utama (/)
// 2. File tersebut ada
// 3. Bukan folder
if ($path !== '/' && file_exists($staticFile) && !is_dir($staticFile)) {

    // Mengambil ekstensi file
    // Contoh:
    // style.css -> css
    // logo.png  -> png
    $ext = strtolower(pathinfo($staticFile, PATHINFO_EXTENSION));

    // Daftar MIME Type
    // MIME Type digunakan browser untuk mengetahui jenis file
    $mime = [

        // File CSS
        'css' => 'text/css',

        // File JavaScript
        'js' => 'application/javascript',

        // Gambar PNG
        'png' => 'image/png',

        // Gambar JPG
        'jpg' => 'image/jpeg',

        // Gambar JPEG
        'jpeg' => 'image/jpeg',

        // Gambar GIF
        'gif' => 'image/gif',

        // Gambar WEBP
        'webp' => 'image/webp',

        // Gambar SVG
        'svg' => 'image/svg+xml',

        // Icon website
        'ico' => 'image/x-icon',

        // Font WOFF
        'woff' => 'font/woff',

        // Font WOFF2
        'woff2' => 'font/woff2',

        // Font TTF
        'ttf' => 'font/ttf',

        // Source map JSON
        'map' => 'application/json',

    // Jika ekstensi tidak ditemukan,
    // gunakan tipe default binary
    ][$ext] ?? 'application/octet-stream';

    // Mengirim header Content-Type ke browser
    // Contoh:
    // Content-Type: text/css
    header("Content-Type: $mime");

    // Membaca isi file lalu mengirimkannya ke browser
    readfile($staticFile);

    // Menghentikan program
    exit;
}


// =======================================================
// ROUTE HALAMAN UTAMA
// =======================================================

// Jika user membuka:
// /
// atau
// /index.php
if ($path === '/' || $path === '/index.php') {

    // Mengubah direktori kerja menjadi folder project
    chdir(__DIR__);

    // Menjalankan file public/index.php
    require __DIR__ . '/public/index.php';

    // Menghentikan program
    exit;
}


// =======================================================
// ROUTE HALAMAN PUBLIK
// =======================================================

// Daftar halaman publik yang boleh diakses
$publicPages = [

    '/layanan.php',
    '/sparepart.php',
    '/kontak.php'

];

// Mengecek apakah URL yang dibuka
// ada di dalam daftar halaman publik
if (in_array($path, $publicPages)) {

    // Pindah ke direktori project
    chdir(__DIR__);

    // Menjalankan file yang sesuai
    // Contoh:
    // /kontak.php
    // -> public/kontak.php
    require __DIR__ . '/public' . $path;

    // Menghentikan program
    exit;
}


// =======================================================
// ROUTE UNTUK FOLDER /src/
// =======================================================

// Jika URL diawali dengan /src/
// Contoh:
// /src/controllers/login.php
if (str_starts_with($path, '/src/')) {

    // Membuat path file fisik
    $file = __DIR__ . $path;

    // Jika file benar-benar ada
    if (file_exists($file)) {

        // Pindah ke direktori project
        chdir(__DIR__);

        // Jalankan file tersebut
        require $file;

        // Hentikan program
        exit;
    }
}


// =======================================================
// HALAMAN 404
// =======================================================

// Mengirim status HTTP 404
http_response_code(404);

// Menampilkan halaman error sederhana
echo "
<!DOCTYPE html>
<html>
<body>

<h2>404 - Halaman tidak ditemukan</h2>

<p>Path: $path</p>

<a href='/'>Kembali ke Beranda</a>

</body>
</html>
";