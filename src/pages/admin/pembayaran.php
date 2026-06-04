<?php
$pageTitle = 'Verifikasi Pembayaran';
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action  = $_POST['action'] ?? '';
    $payId   = (int)$_POST['payment_id'];

    if ($action === 'konfirmasi') {
        $pdo->prepare("UPDATE payments SET status_bayar='lunas', paid_at=NOW() WHERE id=?")
            ->execute([$payId]);
        setFlash('success', "Pembayaran #$payId dikonfirmasi LUNAS.");
    } elseif ($action === 'tolak') {
        $pdo->prepare("UPDATE payments SET status_bayar='gagal' WHERE id=?")
            ->execute([$payId]);
        setFlash('error', "Pembayaran #$payId ditolak.");
    }
    redirect('src/pages/admin/pembayaran.php');
}

$filterStatus = $_GET['filter'] ?? '';
$selectedId   = (int)($_GET['id'] ?? 0);

$where  = "WHERE 1=1";
$params = [];
if ($filterStatus) { $where .= " AND p.status_bayar = ?"; $params[] = $filterStatus; }

$stmt = $pdo->prepare("
    SELECT p.*, r.id AS res_id, r.tanggal_servis, c.nama AS customer_nama, c.no_telp, c.plat_nomor
    FROM payments p
    JOIN reservations r ON r.id = p.reservation_id
    JOIN customers c ON c.id = r.customer_id
    $where
    ORDER BY FIELD(p.status_bayar,'menunggu_konfirmasi','menunggu','gagal','lunas'), p.created_at DESC
");
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Detail
$detailPay = null;
if ($selectedId) {
    $dp = $pdo->prepare("
        SELECT p.*, r.id AS res_id, r.tanggal_servis, r.total_estimasi,
               c.nama AS customer_nama, c.no_telp, c.plat_nomor, c.merek_kendaraan
        FROM payments p
        JOIN reservations r ON r.id = p.reservation_id
        JOIN customers c ON c.id = r.customer_id
        WHERE p.id = ?
    ");
    $dp->execute([$selectedId]);
    $detailPay = $dp->fetch();
}
?>

<div class="page-header">
    <h4><i class="bi bi-credit-card me-2"></i>Verifikasi Pembayaran</h4>
</div>

<!-- FILTER -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <?php $filt = ['' => 'Semua', 'menunggu_konfirmasi' => 'Perlu Konfirmasi', 'menunggu' => 'Menunggu', 'lunas' => 'Lunas', 'gagal' => 'Gagal']; ?>
    <?php foreach ($filt as $v => $l): ?>
        <a href="?filter=<?= urlencode($v) ?>" class="btn btn-sm <?= $filterStatus===$v?'btn-dark':'btn-outline-secondary' ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-<?= $detailPay ? '7' : '12' ?>">
        <div class="admin-table">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr>
                        <th>#</th><th>Customer</th><th>Reservasi</th><th>Metode</th>
                        <th>Total</th><th>Status</th><th>Tanggal</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data</td></tr>
                    <?php endif; ?>
                    <?php foreach ($payments as $p): ?>
                    <tr class="<?= $p['id']==$selectedId?'table-primary':'' ?>">
                        <td class="small text-muted"><?= $p['id'] ?></td>
                        <td>
                            <div class="small fw-semibold"><?= e($p['customer_nama']) ?></div>
                            <div class="text-muted" style="font-size:11px"><?= e($p['plat_nomor']) ?></div>
                        </td>
                        <td class="small">#<?= $p['res_id'] ?><br><span class="text-muted" style="font-size:11px"><?= tglIndo($p['tanggal_servis']) ?></span></td>
                        <td class="small"><?= e(ucfirst(str_replace('_',' ',$p['metode']))) ?><br><span class="text-muted" style="font-size:11px"><?= e($p['nama_provider']??'') ?></span></td>
                        <td class="small fw-semibold"><?= rupiah($p['total_bayar']) ?></td>
                        <td><?= statusBadge($p['status_bayar']) ?></td>
                        <td class="small text-muted"><?= $p['paid_at'] ? tglIndo($p['paid_at']) : tglIndo($p['created_at']) ?></td>
                        <td>
                            <a href="?id=<?= $p['id'] ?>&filter=<?= urlencode($filterStatus) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- DETAIL KONFIRMASI -->
    <?php if ($detailPay): ?>
    <div class="col-lg-5">
        <div class="form-card sticky-top" style="top:80px">
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0">Detail Pembayaran #<?= $detailPay['id'] ?></h6>
                <a href="<?= url('src/pages/admin/pembayaran.php?filter=' . urlencode($filterStatus)) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a>
            </div>

            <table class="table table-sm table-borderless small mb-3">
                <tr><td class="text-muted">Customer</td><td class="fw-semibold"><?= e($detailPay['customer_nama']) ?></td></tr>
                <tr><td class="text-muted">Kendaraan</td><td><?= e($detailPay['plat_nomor']) ?> · <?= e($detailPay['merek_kendaraan']??'-') ?></td></tr>
                <tr><td class="text-muted">Reservasi</td><td>#<?= $detailPay['res_id'] ?> · <?= tglIndo($detailPay['tanggal_servis']) ?></td></tr>
                <tr><td class="text-muted">Metode</td><td><?= e(ucfirst(str_replace('_',' ',$detailPay['metode']))) ?></td></tr>
                <tr><td class="text-muted">Provider</td><td><?= e($detailPay['nama_provider']??'-') ?></td></tr>
                <tr><td class="text-muted">Total</td><td class="price-tag fw-bold"><?= rupiah($detailPay['total_bayar']) ?></td></tr>
                <tr><td class="text-muted">Status</td><td><?= statusBadge($detailPay['status_bayar']) ?></td></tr>
            </table>

            <!-- QR CODE -->
            <?php if ($detailPay['qr_code_path']): ?>
            <div class="text-center mb-3">
                <img src="<?= e($detailPay['qr_code_path']) ?>" alt="QR" class="img-fluid rounded shadow-sm" style="max-width:160px">
                <div class="text-muted small mt-1">QR Code dikirim ke customer</div>
            </div>
            <?php endif; ?>

            <!-- BUKTI BAYAR -->
            <?php if ($detailPay['bukti_bayar']): ?>
            <div class="mb-3">
                <div class="fw-semibold small mb-2">Bukti Pembayaran dari Customer:</div>
                <a href="<?= e($detailPay['bukti_bayar']) ?>" target="_blank">
                    <img src="<?= imgUrl($detailPay['bukti_bayar']) ?>" class="img-fluid rounded shadow-sm w-100" alt="Bukti bayar" style="max-height:200px;object-fit:contain">
                </a>
            </div>
            <?php else: ?>
            <div class="alert alert-warning small py-2 mb-3">
                <i class="bi bi-image me-1"></i>Belum ada bukti pembayaran yang diupload customer.
            </div>
            <?php endif; ?>

            <!-- ACTION BUTTONS -->
            <?php if ($detailPay['status_bayar'] === 'menunggu_konfirmasi'): ?>
            <div class="d-grid gap-2">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="konfirmasi">
                    <input type="hidden" name="payment_id" value="<?= $detailPay['id'] ?>">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check-circle me-2"></i>Konfirmasi LUNAS
                    </button>
                </form>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="tolak">
                    <input type="hidden" name="payment_id" value="<?= $detailPay['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger w-100"
                        data-confirm="Yakin ingin menolak pembayaran ini?">
                        <i class="bi bi-x-circle me-2"></i>Tolak Pembayaran
                    </button>
                </form>
            </div>
            <?php elseif ($detailPay['status_bayar'] === 'lunas'): ?>
            <div class="alert alert-success small mb-0">
                <i class="bi bi-check-circle-fill me-2"></i>Pembayaran ini sudah dikonfirmasi LUNAS.
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
