<?php
require_once dirname(__DIR__) . '/src/config/database.php';
require_once dirname(__DIR__) . '/src/includes/helpers.php';
$pageTitle = 'Beranda';
$pdo = getDB();

// Ambil layanan unggulan
$services = $pdo->query("SELECT * FROM services WHERE is_active=1 ORDER BY id LIMIT 6")->fetchAll();

// Ambil sparepart terbaru
$parts = $pdo->query("SELECT * FROM spare_parts WHERE is_active=1 ORDER BY id LIMIT 4")->fetchAll();

// Statistik
$totalCustomer   = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalReservasi  = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status='selesai'")->fetchColumn();
$totalLayanan    = $pdo->query("SELECT COUNT(*) FROM services WHERE is_active=1")->fetchColumn();

require_once dirname(__DIR__) . '/src/includes/header.php';
?>

<!-- HERO -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="hero-badge"><i class="bi bi-patch-check-fill me-1"></i>Bengkel Terpercaya Surakarta</span>
                <h1 class="hero-title mb-3">
                    Servis Kendaraan <span class="text-warning">Cepat</span>,<br>
                    Tepat & <span class="text-warning">Terjangkau</span>
                </h1>
                <p class="text-secondary mb-4 fs-5" style="color:rgba(255,255,255,.65)!important">
                    Bengkel <?= e(env('APP_NAME','Arm Garage')) ?> hadir untuk merawat kendaraan Anda dengan teknisi berpengalaman, spare part berkualitas, dan harga yang transparan.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if (isLoggedIn()): ?>
                        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-lg px-4 fw-semibold">
                            <i class="bi bi-calendar-plus me-2"></i>Booking Sekarang
                        </a>
                    <?php else: ?>
                        <a href="<?= url('src/pages/auth/register.php') ?>" class="btn btn-warning btn-lg px-4 fw-semibold">
                            <i class="bi bi-person-plus me-2"></i>Daftar & Booking
                        </a>
                        <a href="<?= url('src/pages/auth/login.php') ?>" class="btn btn-outline-light btn-lg px-4">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="row g-3">
                    <div class="col-4">
                        <div class="hero-stat">
                            <div class="num"><?= $totalCustomer ?>+</div>
                            <div class="lbl">Pelanggan</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="hero-stat">
                            <div class="num"><?= $totalReservasi ?>+</div>
                            <div class="lbl">Servis Selesai</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="hero-stat">
                            <div class="num"><?= $totalLayanan ?>+</div>
                            <div class="lbl">Layanan</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="hero-stat text-start">
                            <div class="d-flex align-items-center gap-3">
                                <i class="bi bi-clock-fill text-warning fs-3"></i>
                                <div>
                                    <div class="fw-semibold"><?= e(env('BENGKEL_JAM_BUKA','Senin–Sabtu, 08.00–17.00')) ?></div>
                                    <div class="lbl"><?= e(env('BENGKEL_ALAMAT','Surakarta')) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- LAYANAN UNGGULAN -->
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge"><i class="bi bi-tools me-1"></i>Layanan Kami</span>
            <h2 class="section-title">Servis Profesional untuk Kendaraan Anda</h2>
            <p class="text-muted">Didukung teknisi berpengalaman dengan peralatan modern</p>
        </div>
        <div class="row g-4">
            <?php foreach ($services as $svc): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-service p-3">
                    <div class="d-flex align-items-start gap-3">
                        <div class="card-icon">
                            <i class="bi bi-<?= in_array($svc['kategori'],['cleaning']) ? 'droplet' : (in_array($svc['kategori'],['ban']) ? 'circle' : (in_array($svc['kategori'],['rem']) ? 'stop-circle' : 'wrench')) ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="fw-semibold mb-1"><?= e($svc['nama_layanan']) ?></h6>
                            <p class="text-muted small mb-2" style="line-height:1.5"><?= e(substr($svc['deskripsi'], 0, 80)) ?>...</p>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="price-tag"><?= rupiah($svc['harga_estimasi']) ?></span>
                                <span class="badge bg-light text-muted border">
                                    <i class="bi bi-clock me-1"></i><?= $svc['durasi_estimasi'] ?> mnt
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= url('public/layanan.php') ?>" class="btn btn-outline-primary px-4">
                Lihat Semua Layanan <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge"><i class="bi bi-diagram-3 me-1"></i>Cara Kerja</span>
            <h2 class="section-title">Booking Servis dalam 3 Langkah</h2>
        </div>
        <div class="row g-4 justify-content-center">
            <?php
            $steps = [
                ['bi-person-plus',   'warning', '01', 'Daftar / Login',    'Buat akun pelanggan dan lengkapi data diri serta informasi kendaraan Anda.'],
                ['bi-calendar-check','primary', '02', 'Pilih Layanan & Booking', 'Pilih jenis servis yang diinginkan, tentukan tanggal dan jam kedatangan.'],
                ['bi-wrench',        'success', '03', 'Servis & Bayar',    'Datang ke bengkel, kendaraan diproses, pantau status, lalu bayar via QRIS atau transfer.'],
            ];
            foreach ($steps as $s): ?>
            <div class="col-md-4">
                <div class="text-center p-3">
                    <div class="mx-auto mb-3 rounded-circle d-flex align-items-center justify-content-center bg-<?= $s[1] ?> bg-opacity-10" style="width:72px;height:72px">
                        <i class="bi bi-<?= $s[0] ?> text-<?= $s[1] ?> fs-2"></i>
                    </div>
                    <span class="badge bg-<?= $s[1] ?> mb-2"><?= $s[2] ?></span>
                    <h5 class="fw-bold"><?= $s[3] ?></h5>
                    <p class="text-muted small"><?= $s[4] ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php if (!isLoggedIn()): ?>
        <div class="text-center mt-3">
            <a href="<?= url('src/pages/auth/register.php') ?>" class="btn btn-warning px-5">
                <i class="bi bi-rocket-takeoff me-2"></i>Mulai Sekarang
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- SPAREPART TERBARU -->
<?php if (!empty($parts)): ?>
<section class="py-5">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-badge"><i class="bi bi-boxes me-1"></i>Sparepart</span>
            <h2 class="section-title">Spare Part Tersedia</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($parts as $p): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card card-sparepart h-100">
                    <?php if ($p['gambar']): ?>
                        <img src=\"<?= imgUrl($p['gambar'] ?? '') ?>\" alt="<?= e($p['nama_part']) ?>">
                    <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center" style="height:160px">
                            <i class="bi bi-boxes text-secondary fs-1"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body p-3">
                        <h6 class="fw-semibold small mb-1"><?= e($p['nama_part']) ?></h6>
                        <div class="price-tag small"><?= rupiah($p['harga']) ?></div>
                        <div class="mt-2">
                            <?php if ($p['stok'] > 5): ?>
                                <span class="badge badge-stok-ok">Tersedia (<?= $p['stok'] ?>)</span>
                            <?php elseif ($p['stok'] > 0): ?>
                                <span class="badge badge-stok-low">Stok Terbatas (<?= $p['stok'] ?>)</span>
                            <?php else: ?>
                                <span class="badge badge-stok-out">Habis</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= url('public/sparepart.php') ?>" class="btn btn-outline-primary px-4">
                Lihat Semua Sparepart <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- MAP & KONTAK -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <span class="section-badge"><i class="bi bi-geo-alt me-1"></i>Lokasi</span>
                <h2 class="section-title mb-3">Temukan Kami</h2>
                <ul class="list-unstyled">
                    <li class="d-flex gap-3 mb-3">
                        <i class="bi bi-geo-alt-fill text-warning fs-5 mt-1"></i>
                        <div>
                            <div class="fw-semibold">Alamat</div>
                            <div class="text-muted"><?= e(env('BENGKEL_ALAMAT','Jl. Contoh No. 1, Surakarta')) ?></div>
                        </div>
                    </li>
                    <li class="d-flex gap-3 mb-3">
                        <i class="bi bi-clock-fill text-warning fs-5 mt-1"></i>
                        <div>
                            <div class="fw-semibold">Jam Operasional</div>
                            <div class="text-muted"><?= e(env('BENGKEL_JAM_BUKA','Senin–Sabtu, 08.00–17.00')) ?></div>
                        </div>
                    </li>
                    <li class="d-flex gap-3 mb-3">
                        <i class="bi bi-whatsapp text-success fs-5 mt-1"></i>
                        <div>
                            <div class="fw-semibold">WhatsApp</div>
                            <a href="https://wa.me/<?= e(env('WA_NUMBER','6281234567890')) ?>" target="_blank" class="text-success">
                                +<?= e(env('WA_NUMBER','6281234567890')) ?>
                            </a>
                        </div>
                    </li>
                </ul>
                <a href="https://wa.me/<?= e(env('WA_NUMBER','6281234567890')) ?>?text=Halo, saya ingin booking servis" target="_blank" class="btn btn-success px-4">
                    <i class="bi bi-whatsapp me-2"></i>Chat Sekarang
                </a>
            </div>
            <div class="col-lg-7">
                <div class="map-embed shadow-sm">
                    <iframe
                        src="https://www.openstreetmap.org/export/embed.html?bbox=110.7900%2C-7.5800%2C110.8500%2C-7.5400&layer=mapnik"
                        width="100%" height="320" style="border:0" loading="lazy"
                        title="Lokasi Arm Garage">
                    </iframe>
                </div>
                <p class="text-muted small mt-2 text-center">
                    <i class="bi bi-info-circle me-1"></i>
                    <a href="https://www.openstreetmap.org/#map=14/-7.56/110.82" target="_blank" class="text-muted">Buka di OpenStreetMap</a>
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__) . '/src/includes/footer.php'; ?>
