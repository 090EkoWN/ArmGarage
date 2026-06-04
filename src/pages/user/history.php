<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
requireLogin();

$pdo    = getDB();
$custId = currentCustomer()['id'];

$filter = $_GET['status'] ?? '';
$where  = "WHERE r.customer_id = ?";
$params = [$custId];
if ($filter) { $where .= " AND r.status = ?"; $params[] = $filter; }

$stmt = $pdo->prepare("
    SELECT r.*,
           GROUP_CONCAT(DISTINCT s.nama_layanan ORDER BY s.nama_layanan SEPARATOR ', ') AS layanan_list,
           p.status_bayar, p.metode, p.nama_provider, p.total_bayar
    FROM reservations r
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    LEFT JOIN payments p ON p.reservation_id = r.id
    $where
    GROUP BY r.id
    ORDER BY r.created_at DESC
");
$stmt->execute($params);
$history = $stmt->fetchAll();

$pageTitle = 'Riwayat Servis';
require_once dirname(__DIR__, 3) . '/src/includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Servis</h4>
            <p class="text-muted small mb-0">Semua riwayat reservasi Anda</p>
        </div>
        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning">
            <i class="bi bi-plus-circle me-1"></i>Booking Baru
        </a>
    </div>

    <!-- FILTER -->
    <div class="d-flex gap-2 flex-wrap mb-4">
        <?php
        $filters = ['' => 'Semua', 'menunggu' => 'Menunggu', 'reserved' => 'Dikonfirmasi',
                    'in_progress' => 'Diproses', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
        foreach ($filters as $val => $label):
        ?>
        <a href="?status=<?= urlencode($val) ?>" class="btn btn-sm <?= $filter === $val ? 'btn-dark' : 'btn-outline-secondary' ?>">
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($history)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
            <p>Belum ada riwayat servis<?= $filter ? ' dengan status ini.' : '.' ?></p>
        </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($history as $r): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm p-3">
                <div class="row align-items-center g-2">
                    <div class="col-md-1 text-center">
                        <div class="fw-bold text-muted small">#<?= $r['id'] ?></div>
                    </div>
                    <div class="col-md-4">
                        <div class="fw-semibold small"><?= e($r['layanan_list'] ?? 'Tidak ada layanan') ?></div>
                        <div class="text-muted" style="font-size:12px">
                            <i class="bi bi-calendar3 me-1"></i><?= tglIndo($r['tanggal_servis']) ?>
                            &nbsp;·&nbsp;<i class="bi bi-clock me-1"></i><?= substr($r['jam_servis'],0,5) ?> WIB
                        </div>
                        <?php if ($r['keluhan']): ?>
                            <div class="text-muted" style="font-size:11px;font-style:italic">
                                "<?= e(substr($r['keluhan'],0,60)) ?><?= strlen($r['keluhan'])>60?'...':'' ?>"
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-2 text-center">
                        <?= statusBadge($r['status']) ?>
                    </div>
                    <div class="col-md-2 text-center">
                        <div class="price-tag small"><?= rupiah($r['total_estimasi']) ?></div>
                        <?php if ($r['status_bayar']): ?>
                            <div class="mt-1"><?= statusBadge($r['status_bayar']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3 text-end d-flex gap-2 justify-content-end flex-wrap">
                        <a href="<?= url('src/pages/user/status.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>Detail
                        </a>
                        <?php if ($r['status'] === 'selesai' && (!$r['status_bayar'] || $r['status_bayar'] === 'menunggu')): ?>
                            <a href="<?= url('src/pages/user/pembayaran.php?id=' . $r['id']) ?>" class="btn btn-sm btn-success">
                                <i class="bi bi-qr-code me-1"></i>Bayar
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

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?>
