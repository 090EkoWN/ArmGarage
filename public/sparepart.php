<?php
require_once dirname(__DIR__) . '/src/config/database.php';
require_once dirname(__DIR__) . '/src/includes/helpers.php';
$pageTitle = 'Sparepart';
$pdo = getDB();

$kategori  = $_GET['kategori'] ?? '';
$search    = trim($_GET['q'] ?? '');
$minHarga  = $_GET['min'] ?? '';
$maxHarga  = $_GET['max'] ?? '';

$where  = "WHERE is_active = 1";
$params = [];
if ($kategori) { $where .= " AND kategori = ?"; $params[] = $kategori; }
if ($search)   { $where .= " AND nama_part LIKE ?"; $params[] = "%$search%"; }
if ($minHarga) { $where .= " AND harga >= ?"; $params[] = (int)$minHarga; }
if ($maxHarga) { $where .= " AND harga <= ?"; $params[] = (int)$maxHarga; }

$stmt = $pdo->prepare("SELECT * FROM spare_parts $where ORDER BY kategori, nama_part");
$stmt->execute($params);
$parts = $stmt->fetchAll();

$kategoriList = $pdo->query("SELECT DISTINCT kategori FROM spare_parts WHERE is_active=1 ORDER BY kategori")->fetchAll(PDO::FETCH_COLUMN);

require_once dirname(__DIR__) . '/src/includes/header.php';
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <span class="section-badge"><i class="bi bi-boxes me-1"></i>Spare Part</span>
        <h1 class="section-title">Katalog Spare Part</h1>
        <p class="text-muted">Komponen berkualitas untuk motor dan mobil Anda</p>
    </div>

    <!-- FILTER -->
    <div class="card border-0 shadow-sm mb-4 p-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Cari Part</label>
                <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama spare part...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kategori</label>
                <select name="kategori" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($kategoriList as $k): ?>
                        <option value="<?= e($k) ?>" <?= $kategori===$k?'selected':'' ?>><?= e(ucfirst($k)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Harga Min</label>
                <input type="number" name="min" value="<?= e($minHarga) ?>" class="form-control form-control-sm" placeholder="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Harga Maks</label>
                <input type="number" name="max" value="<?= e($maxHarga) ?>" class="form-control form-control-sm" placeholder="1000000">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= url('public/sparepart.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <!-- PART COUNT -->
    <p class="text-muted small mb-3">
        Menampilkan <strong><?= count($parts) ?></strong> spare part
        <?= $search ? "untuk \"<strong>".e($search)."</strong>\"" : '' ?>
    </p>

    <!-- GRID -->
    <?php if (empty($parts)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-box-seam fs-1 d-block mb-3"></i>
            <p>Tidak ada spare part ditemukan.</p>
        </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($parts as $p): ?>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <div class="card card-sparepart h-100 shadow-sm">
                <?php if ($p['gambar']): ?>
                    <img src=\"<?= imgUrl($p['gambar'] ?? '') ?>\" alt="<?= e($p['nama_part']) ?>">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height:160px">
                        <i class="bi bi-boxes text-secondary" style="font-size:2.5rem"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body p-3 d-flex flex-column">
                    <span class="badge bg-secondary bg-opacity-10 text-secondary mb-1 align-self-start small">
                        <?= e(ucfirst($p['kategori'])) ?>
                    </span>
                    <h6 class="fw-semibold small mb-1"><?= e($p['nama_part']) ?></h6>
                    <p class="text-muted" style="font-size:11px;line-height:1.4;flex-grow:1"><?= e(substr($p['deskripsi'],0,80)) ?>...</p>
                    <div class="d-flex align-items-center justify-content-between mt-2">
                        <span class="price-tag small"><?= rupiah($p['harga']) ?></span>
                        <?php if ($p['stok'] > 5): ?>
                            <span class="badge badge-stok-ok"><?= $p['stok'] ?> unit</span>
                        <?php elseif ($p['stok'] > 0): ?>
                            <span class="badge badge-stok-low">Sisa <?= $p['stok'] ?></span>
                        <?php else: ?>
                            <span class="badge badge-stok-out">Habis</span>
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
