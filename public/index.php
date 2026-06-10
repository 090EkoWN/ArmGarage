<?php
// Memanggil file konfigurasi database
require_once dirname(__DIR__) . '/src/config/database.php';
// Memanggil file helper yang berisi fungsi bantuan
require_once dirname(__DIR__) . '/src/includes/helpers.php';
// Judul halaman yang akan ditampilkan pada tab browser
$pageTitle = 'Beranda';
// Membuat koneksi ke database menggunakan PDO
$pdo = getDB();
// ===============================
// AMBIL DATA LAYANAN UNGGULAN
// ===============================
// Mengambil maksimal 6 layanan aktif dari tabel services
$services = $pdo->query(
    "SELECT * FROM services
     WHERE is_active=1
     ORDER BY id
     LIMIT 6"
)->fetchAll();
// ===============================
// AMBIL DATA SPAREPART TERBARU
// ===============================
// Mengambil maksimal 4 sparepart aktif
$parts = $pdo->query(
    "SELECT * FROM spare_parts
     WHERE is_active=1
     ORDER BY id
     LIMIT 4"
)->fetchAll();
// ===============================
// STATISTIK WEBSITE
// ===============================
// Menghitung jumlah seluruh pelanggan
$totalCustomer = $pdo->query(
    "SELECT COUNT(*) FROM customers"
)->fetchColumn();
// Menghitung jumlah reservasi yang sudah selesai
$totalReservasi = $pdo->query(
    "SELECT COUNT(*) FROM reservations
     WHERE status='selesai'"
)->fetchColumn();
// Menghitung jumlah layanan aktif
$totalLayanan = $pdo->query(
    "SELECT COUNT(*) FROM services
     WHERE is_active=1"
)->fetchColumn();
// Menampilkan header website
require_once dirname(__DIR__) . '/src/includes/header.php';
?>
<!-- ===============================
     HERO SECTION
================================ -->
<section class="hero-section">
    <!-- Container Bootstrap -->
    <div class="container">
        <!-- Membuat baris dengan jarak antar kolom -->
        <div class="row align-items-center g-5">
            <!-- Kolom kiri -->
            <div class="col-lg-7">
                <!-- Badge informasi -->
                <span class="hero-badge">
                    <i class="bi bi-patch-check-fill me-1"></i>
                    Bengkel Terpercaya Klaten
                </span>
                <!-- Judul utama halaman -->
                <h1 class="hero-title mb-3">
                    Servis Motor
                    <!-- Highlight warna kuning -->
                    <span class="text-warning">Cepat</span>,
                    <br>
                    Tepat &
                    <span class="text-warning">Terjangkau</span>
                </h1>
                <!-- Deskripsi singkat -->
                <p class="text-secondary mb-4 fs-5"
                   style="color:rgba(255,255,255,.65)!important">
                    Bengkel
                    <!-- Mengambil nama aplikasi dari file .env -->
                    <?= e(env('APP_NAME','Arm Garage')) ?>
                    hadir untuk merawat motor Anda
                    dengan teknisi berpengalaman,
                    spare part berkualitas,
                    dan harga yang transparan.
                </p>
                <!-- Tombol aksi -->
                <div class="d-flex flex-wrap gap-3">
                    <?php if (isLoggedIn()): ?>
                        <!-- Jika user sudah login -->
                        <a href="<?= url('src/pages/user/booking.php') ?>"
                           class="btn btn-warning btn-lg px-4 fw-semibold">
                            <i class="bi bi-calendar-plus me-2"></i>
                            Booking Sekarang
                        </a>
                    <?php else: ?>
                        <!-- Jika user belum login -->
                        <a href="<?= url('src/pages/auth/register.php') ?>"
                           class="btn btn-warning btn-lg px-4 fw-semibold">
                            <i class="bi bi-person-plus me-2"></i>
                            Daftar & Booking
                        </a>
                        <a href="<?= url('src/pages/auth/login.php') ?>"
                           class="btn btn-outline-light btn-lg px-4">
                            <i class="bi bi-box-arrow-in-right me-2"></i>
                            Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
                        <!-- Kolom kanan berisi statistik -->
            <div class="col-lg-5">
                <!-- Grid statistik -->
                <div class="row g-3">
                    <!-- Jumlah pelanggan -->
                    <div class="col-4">
                        <div class="hero-stat">
                            <!-- Menampilkan total pelanggan -->
                            <div class="num">
                                <?= $totalCustomer ?>+
                            </div>
                            <div class="lbl">
                                Pelanggan
                            </div>
                        </div>
                    </div>
                    <!-- Jumlah servis selesai -->
                    <div class="col-4">
                        <div class="hero-stat">
                            <div class="num">
                                <?= $totalReservasi ?>+
                            </div>
                            <div class="lbl">
                                Servis Selesai
                            </div>
                        </div>
                    </div>
                    <!-- Jumlah layanan -->
                    <div class="col-4">
                        <div class="hero-stat">
                            <div class="num">
                                <?= $totalLayanan ?>+
                            </div>
                            <div class="lbl">
                                Layanan
                            </div>
                        </div>
                    </div>
                    <!-- Informasi jam operasional -->
                    <div class="col-12">
                        <div class="hero-stat text-start">
                            <div class="d-flex align-items-center gap-3">
                                <!-- Icon jam -->
                                <i class="bi bi-clock-fill text-warning fs-3"></i>
                                <div>
                                    <!-- Mengambil jam buka dari file .env -->
                                    <div class="fw-semibold">
                                        <?= e(env(
                                            'BENGKEL_JAM_BUKA',
                                            'Senin–Sabtu, 08.00–17.00 Wib'
                                        )) ?>
                                    </div>
                                    <!-- Mengambil alamat dari file .env -->
                                    <div class="lbl">
                                        <?= e(env(
                                            'BENGKEL_ALAMAT',
                                            'Klaten'
                                        )) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- ======================================
     SECTION LAYANAN UNGGULAN
====================================== -->
<section class="py-5">
    <div class="container">
        <!-- Judul section -->
        <div class="text-center mb-5">
            <span class="section-badge">
                <i class="bi bi-tools me-1"></i>
                Layanan Kami
            </span>
            <h2 class="section-title">
                Servis Profesional untuk Motor Anda
            </h2>
            <p class="text-muted">
                Didukung teknisi berpengalaman
                dengan peralatan modern
            </p>
        </div>
        <!-- Daftar layanan -->
        <div class="row g-4">
            <!-- Loop seluruh layanan -->
            <?php foreach ($services as $svc): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-service p-3">
                    <div class="d-flex align-items-start gap-3">
                        <!-- Icon layanan -->
                        <div class="card-icon">
                            <i class="bi bi-<?=
                                in_array($svc['kategori'], ['cleaning'])
                                    ? 'droplet'
                                    : (
                                        in_array($svc['kategori'], ['ban'])
                                        ? 'circle'
                                        : (
                                            in_array($svc['kategori'], ['rem'])
                                            ? 'stop-circle'
                                            : 'wrench'
                                        )
                                    )
                            ?>"></i>
                        </div>
                        <!-- Isi kartu layanan -->
                        <div class="flex-grow-1">
                            <!-- Nama layanan -->
                            <h6 class="fw-semibold mb-1">
                                <?= e($svc['nama_layanan']) ?>
                            </h6>
                            <!-- Potongan deskripsi -->
                            <p class="text-muted small mb-2"
                               style="line-height:1.5">
                                <?= e(
                                    substr(
                                        $svc['deskripsi'],
                                        0,
                                        80
                                    )
                                ) ?>
                                ...
                            </p>
                            <!-- Harga dan durasi -->
                            <div class="d-flex align-items-center justify-content-between">
                                <!-- Harga layanan -->
                                <span class="price-tag">
                                    <?= rupiah($svc['harga_estimasi']) ?>
                                </span>
                                <!-- Durasi estimasi -->
                                <span class="badge bg-light text-muted border">
                                    <i class="bi bi-clock me-1"></i>
                                    <?= $svc['durasi_estimasi'] ?>
                                    mnt
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <!-- Tombol lihat semua layanan -->
        <div class="text-center mt-4">
            <a href="<?= url('public/layanan.php') ?>"
               class="btn btn-outline-primary px-4">
                Lihat Semua Layanan
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</section>
<!-- ======================================
     SECTION HOW IT WORKS
====================================== -->
<section class="py-5 bg-white">
    <!-- Memuat library Font Awesome untuk icon -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <div class="container">
        <!-- Judul section -->
        <div class="text-center mb-5">
            <span class="section-badge">
                <i class="fa-solid fa-diagram-project me-1"></i>
                Cara Kerja
            </span>
            <h2 class="section-title">
                Booking Servis dalam 3 Langkah
            </h2>
        </div>
        <!-- Baris langkah-langkah -->
        <div class="row g-4 justify-content-center">
            <?php
            // Array yang berisi tahapan booking servis
            $steps = [
                [
                    // Icon FontAwesome
                    'fa-solid fa-user-plus',
                    // Warna Bootstrap
                    'warning',
                    // Nomor langkah
                    '01',
                    // Judul langkah
                    'Daftar / Login',
                    // Deskripsi langkah
                    'Buat akun pelanggan dan lengkapi data diri serta informasi motor Anda.'
                ],
                [
                    'fa-solid fa-calendar-check',
                    'primary',
                    '02',
                    'Pilih Layanan & Booking',
                    'Pilih jenis servis yang diinginkan, tentukan tanggal dan jam kedatangan.'
                ],
                [
                    'fa-solid fa-screwdriver-wrench',
                    'success',
                    '03',
                    'Servis & Bayar',
                    'Datang ke bengkel, kendaraan diproses, pantau status, lalu bayar via QRIS atau transfer.'
                ],
            ];
            // Melakukan perulangan setiap langkah
            foreach ($steps as $s):
            ?>
            <div class="col-md-4">
                <div class="text-center p-3">
                    <!-- Lingkaran icon -->
                    <div class="mx-auto mb-3
                                rounded-circle
                                d-flex
                                align-items-center
                                justify-content-center
                                bg-<?= $s[1] ?>
                                bg-opacity-10"
                         style="width:72px;height:72px">
                        <!-- Menampilkan icon sesuai data array -->
                        <i class="<?= $s[0] ?>
                                 text-<?= $s[1] ?>
                                 fa-xl"></i>
                    </div>
                    <!-- Badge nomor langkah -->
                    <span class="badge bg-<?= $s[1] ?> mb-2">
                        <?= $s[2] ?>
                    </span>
                    <!-- Judul langkah -->
                    <h5 class="fw-bold">
                        <?= $s[3] ?>
                    </h5>
                    <!-- Deskripsi langkah -->
                    <p class="text-muted small">
                        <?= $s[4] ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <!-- Jika user belum login -->
        <?php if (!isLoggedIn()): ?>
        <div class="text-center mt-3">
            <!-- Tombol registrasi -->
            <a href="<?= url('src/pages/auth/register.php') ?>"
               class="btn btn-warning px-5">
                <i class="fa-solid fa-rocket me-2"></i>
                Mulai Sekarang
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>
<!-- ======================================
     SECTION SPAREPART TERBARU
====================================== -->
<?php if (!empty($parts)): ?>
<!-- Jika data sparepart tidak kosong -->
<section class="py-5">
    <div class="container">
        <!-- Judul section -->
        <div class="text-center mb-4">
            <span class="section-badge">
                <i class="bi bi-boxes me-1"></i>
                Sparepart
            </span>
            <h2 class="section-title">
                Spare Part Tersedia
            </h2>
        </div>
        <!-- Daftar sparepart -->
        <div class="row g-3">
            <!-- Loop semua sparepart -->
            <?php foreach ($parts as $p): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-sparepart h-100">
                    <!-- Jika sparepart memiliki gambar -->
                    <?php if ($p['gambar']): ?>
                        <img
                            src="<?= imgUrl($p['gambar'] ?? '') ?>"
                            alt="<?= e($p['nama_part']) ?>"
                        >
                    <?php else: ?>
                        <!-- Jika tidak ada gambar -->
                        <div class="bg-light
                                    d-flex
                                    align-items-center
                                    justify-content-center"
                             style="height:160px">
                            <i class="bi bi-boxes text-secondary fs-1"></i>
                        </div>
                    <?php endif; ?>
                    <!-- Isi kartu sparepart -->
                    <div class="card-body p-3">
                        <!-- Nama sparepart -->
                        <h6 class="fw-semibold small mb-1">
                            <?= e($p['nama_part']) ?>
                        </h6>
                        <!-- Harga sparepart -->
                        <div class="price-tag small">
                            <?= rupiah($p['harga']) ?>
                        </div>
                        <!-- Status stok -->
                        <div class="mt-2">
                            <?php if ($p['stok'] > 5): ?>
                                <!-- Stok banyak -->
                                <span class="badge badge-stok-ok">
                                    Tersedia
                                    (<?= $p['stok'] ?>)
                                </span>
                            <?php elseif ($p['stok'] > 0): ?>
                                <!-- Stok sedikit -->
                                <span class="badge badge-stok-low">
                                    Stok Terbatas
                                    (<?= $p['stok'] ?>)
                                </span>
                            <?php else: ?>
                                <!-- Stok habis -->
                                <span class="badge badge-stok-out">
                                    Habis
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <!-- Tombol menuju halaman sparepart -->
        <div class="text-center mt-4">
            <a href="<?= url('public/sparepart.php') ?>"
               class="btn btn-outline-primary px-4">
                Lihat Semua Sparepart
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>
<!-- ======================================
     SECTION MAP & KONTAK
====================================== -->
<section class="py-5 bg-white">
    <div class="container">
        <!-- Membuat layout 2 kolom -->
        <div class="row g-5 align-items-center">
            <!-- ======================================
                 KOLOM KIRI (INFO KONTAK)
            ======================================= -->
            <div class="col-lg-5">
                <!-- Badge section -->
                <span class="section-badge">
                    <i class="bi bi-geo-alt me-1"></i>
                    Lokasi
                </span>
                <!-- Judul section -->
                <h2 class="section-title mb-3">
                    Temukan Kami
                </h2>
                <!-- Daftar informasi kontak -->
                <ul class="list-unstyled">
                    <!-- ==========================
                         ALAMAT
                    =========================== -->
                    <li class="d-flex gap-3 mb-3">
                        <!-- Icon alamat -->
                        <i class="bi bi-geo-alt-fill text-warning fs-5 mt-1"></i>
                        <div>
                            <div class="fw-semibold">
                                Alamat
                            </div>
                            <!-- Mengambil alamat dari file .env -->
                            <div class="text-muted">

                                <?= e(
                                    env(
                                        'BENGKEL_ALAMAT',
                                        'Jl. Pedan-Karangdowo'
                                    )
                                ) ?>
                            </div>
                        </div>
                    </li>
                    <!-- ==========================
                         JAM OPERASIONAL
                    =========================== -->
                    <li class="d-flex gap-3 mb-3">
                        <!-- Icon jam -->
                        <i class="bi bi-clock-fill text-warning fs-5 mt-1"></i>
                        <div>
                            <div class="fw-semibold">
                                Jam Operasional
                            </div>
                            <!-- Mengambil jam buka dari .env -->
                            <div class="text-muted">
                                <?= e(
                                    env(
                                        'BENGKEL_JAM_BUKA',
                                        'Senin–Sabtu, 08.00–17.00 Wib'
                                    )
                                ) ?>
                            </div>
                        </div>
                    </li>
                    <!-- ==========================
                         WHATSAPP
                    =========================== -->
                    <li class="d-flex gap-3 mb-3">
                        <!-- Icon WhatsApp -->
                        <i class="bi bi-whatsapp text-success fs-5 mt-1"></i>
                        <div>
                            <div class="fw-semibold">
                                WhatsApp
                            </div>
                            <!-- Link WhatsApp -->
                            <a
                                href="https://wa.me/<?= e(env('WA_NUMBER','89503344684')) ?>"
                                target="_blank"
                                class="text-success"
                            >
                                +<?= e(env('WA_NUMBER','89503344684')) ?>
                            </a>
                        </div>
                    </li>
                </ul>
                <!-- Tombol Chat WhatsApp -->
                <a
                    href="https://wa.me/<?= e(env('WA_NUMBER','89503344684')) ?>?text=Halo, saya ingin booking servis"
                    target="_blank"
                    class="btn btn-success px-4"
                >
                    <i class="bi bi-whatsapp me-2"></i>
                    Chat Sekarang
                </a>
            </div>
            <!-- ======================================
                 KOLOM KANAN (PETA)
            ======================================= -->
            <div class="col-lg-7">
                <!-- Container peta -->
                <div class="map-embed shadow-sm">
                    <!-- Menampilkan peta OpenStreetMap -->
                    <iframe
                        src="https://www.openstreetmap.org/export/embed.html?bbox=110.7050%2C-7.7050%2C110.7250%2C-7.6930&amp;layer=mapnik&amp;marker=-7.6994%2C110.7144"
                        width="100%"
                        height="350"
                        style="border:0"
                        loading="lazy"
                        title="Lokasi Arm Garage">
                    </iframe>
                </div>
                <!-- Link membuka peta penuh -->
                <p class="text-muted small mt-2 text-center">
                    <i class="bi bi-info-circle me-1"></i>
                    <a
                        href="https://www.openstreetmap.org/?mlat=-7.6994&amp;mlon=110.7144#map=16/-7.6994/110.7144"
                        target="_blank"
                        class="text-muted"
                    >
                        Buka di OpenStreetMap
                    </a>
                </p>
            </div>
        </div>
    </div>
</section>
<!-- ======================================
     FOOTER WEBSITE
====================================== -->
<?php
// Memanggil file footer.php
// Biasanya berisi:
//
// - Footer website
// - Copyright
// - Script Bootstrap
// - Script JavaScript tambahan
// - Penutup tag </body> dan </html>
//
require_once dirname(__DIR__) . '/src/includes/footer.php';

?>