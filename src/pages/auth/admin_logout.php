<?php
// Memuat konfigurasi database
require_once dirname(__DIR__, 3) . '/src/config/database.php';
// Memuat helper dan fungsi umum aplikasi
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
// Mengosongkan seluruh data session
$_SESSION = [];
// Menghapus session yang sedang aktif
session_destroy();
// Mengarahkan admin ke halaman login setelah logout
header('Location: ' . BASE_URL . '/src/pages/auth/admin_login.php');
// Menghentikan eksekusi script
exit;
