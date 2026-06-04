<?php
require_once dirname(__DIR__) . '/src/config/database.php';
require_once dirname(__DIR__) . '/src/includes/helpers.php';
$pageTitle = 'Layanan Servis';
$pdo = getDB();

$kategori = $_GET['kategori'] ?? '';
$search   = trim($_GET['q'] ?? '');

$where  = "WHERE is_active = 1";
$params = [];
if ($kategori) { $where .= " AND kategori = ?"; $params[] = $kategori; }
if ($search)   { $where .= " AND nama_layanan LIKE ?"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("SELECT * FROM services $where ORDER BY kategori, nama_layanan");
$stmt->execute($params);
$services = $stmt->fetchAll();

$kategoriList = $pdo->query("SELECT DISTINCT kategori FROM services WHERE is_active=1 ORDER BY kategori")->fetchAll(PDO::FETCH_COLUMN);

require_once dirname(__DIR__) . '/src/includes/header.php';
?>

<div class="container py-5">
    <!-- PAGE HEADER -->
    <div class="text-center mb-5">
        <span class="section-badge"><i class="bi bi-tools me-1"></i>Layanan Bengkel</span>
        <h1 class="section-title">Semua Layanan Servis</h1>
        <p class="text-muted">Pilih layanan yang Anda butuhkan, lalu booking langsung</p>
    </div>

    <!-- FILTER & SEARCH -->
    <div class="row g-2 mb-4 justify-content-center">
        <div class="col-md-5">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Cari layanan...">
                <?php if ($kategori): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><?php endif; ?>
                <button class="btn btn-primary px-3"><i class="bi bi-search"></i></button>
            </form>
        </div>
        <div class="col-md-auto">
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= url('public/layanan.php') ?>" class="btn btn-sm <?= !$kategori ? 'btn-dark' : 'btn-outline-secondary' ?>">Semua</a>
                <?php foreach ($kategoriList as $k): ?>
                    <a href="?kategori=<?= urlencode($k) ?>" class="btn btn-sm <?= $kategori===$k ? 'btn-dark' : 'btn-outline-secondary' ?>">
                        <?= e(ucfirst(str_replace('_',' ',$k))) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- SERVICES GRID -->
    <?php if (empty($services)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-search fs-1 d-block mb-3"></i>
            <p>Tidak ada layanan ditemukan.</p>
        </div>
    <?php else: ?>
    <div class="row g-4">
        <?php foreach ($services as $svc): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card card-service h-100 p-0">
                <?php if ($svc['gambar']): ?>
                    <img src=\"<?= imgUrl($svc['gambar'] ?? '') ?>\" alt="<?= e($svc['nama_layanan']) ?>" style="height:160px;object-fit:cover">
                <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center bg-light" style="height:120px">
                        <i class="bi bi-wrench text-secondary" style="font-size:2.5rem"></i>
                    </div>
                <?php endif; ?>
                <div class="p-4 d-flex flex-column flex-grow-1">
                    <span class="badge bg-secondary bg-opacity-10 text-secondary mb-2 align-self-start">
                        <?= e(ucfirst(str_replace('_',' ',$svc['kategori']))) ?>
                    </span>
                    <h5 class="fw-bold mb-2"><?= e($svc['nama_layanan']) ?></h5>
                    <p class="text-muted small flex-grow-1"><?= e($svc['deskripsi']) ?></p>
                    <div class="d-flex align-items-center justify-content-between mt-3">
                        <div>
                            <div class="text-muted small">Estimasi harga</div>
                            <div class="price-tag"><?= rupiah($svc['harga_estimasi']) ?></div>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small">Estimasi waktu</div>
                            <div class="fw-semibold"><i class="bi bi-clock me-1"></i><?= $svc['durasi_estimasi'] ?> menit</div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <?php if (isLoggedIn()): ?>
                            <a href="<?= url('src/pages/user/booking.php?service_id=' . $svc['id']) ?>" class="btn btn-warning w-100">
                                <i class="bi bi-calendar-plus me-1"></i>Booking Layanan Ini
                            </a>
                        <?php else: ?>
                            <a href="<?= url('src/pages/auth/login.php') ?>" class="btn btn-outline-warning w-100">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Login untuk Booking
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/src/includes/footer.php'; ?>
