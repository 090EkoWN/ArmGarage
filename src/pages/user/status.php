<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
requireLogin();

$pdo    = getDB();
$custId = currentCustomer()['id'];
$resId  = (int)($_GET['id'] ?? 0);

// Semua reservasi aktif milik user
$stmtAll = $pdo->prepare("
    SELECT r.*, GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list
    FROM reservations r
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    WHERE r.customer_id = ?
    GROUP BY r.id
    ORDER BY r.created_at DESC
    LIMIT 20
");
$stmtAll->execute([$custId]);
$semuaRes = $stmtAll->fetchAll();

// Detail reservasi yang dipilih
$detail = null;
$detailLayanan = [];
$payment = null;

if ($resId) {
    $stmtDet = $pdo->prepare("SELECT * FROM reservations WHERE id = ? AND customer_id = ?");
    $stmtDet->execute([$resId, $custId]);
    $detail = $stmtDet->fetch();

    if ($detail) {
        $stmtSvc = $pdo->prepare("
            SELECT rs.*, s.nama_layanan, s.deskripsi, s.durasi_estimasi
            FROM reservation_services rs
            JOIN services s ON s.id = rs.service_id
            WHERE rs.reservation_id = ?
        ");
        $stmtSvc->execute([$resId]);
        $detailLayanan = $stmtSvc->fetchAll();

        $stmtPay = $pdo->prepare("SELECT * FROM payments WHERE reservation_id = ? ORDER BY id DESC LIMIT 1");
        $stmtPay->execute([$resId]);
        $payment = $stmtPay->fetch();
    }
} elseif (!empty($semuaRes)) {
    // Default: reservasi pertama
    $resId = $semuaRes[0]['id'];
    redirect("/src/pages/user/status.php?id=$resId");
}

// Status flow
$statusFlow = [
    'menunggu'    => ['label' => 'Booking Masuk',        'icon' => 'calendar-plus',   'desc' => 'Booking Anda telah diterima dan menunggu konfirmasi admin.'],
    'reserved'    => ['label' => 'Dikonfirmasi',          'icon' => 'calendar-check',  'desc' => 'Admin telah mengkonfirmasi reservasi Anda. Datang sesuai jadwal.'],
    'in_progress' => ['label' => 'Sedang Diproses',       'icon' => 'wrench',          'desc' => 'Kendaraan Anda sedang dalam proses servis oleh mekanik kami.'],
    'selesai'     => ['label' => 'Selesai',               'icon' => 'check-circle',    'desc' => 'Servis telah selesai. Silakan lakukan pembayaran.'],
    'dibatalkan'  => ['label' => 'Dibatalkan',            'icon' => 'x-circle',        'desc' => 'Reservasi ini telah dibatalkan.'],
];
$statusOrder = ['menunggu', 'reserved', 'in_progress', 'selesai'];
$currentStatus = $detail['status'] ?? '';

function stepState(string $step, string $current, array $order): string {
    if ($current === 'dibatalkan') return 'pending';
    $cIdx = array_search($current, $order);
    $sIdx = array_search($step, $order);
    if ($cIdx === false || $sIdx === false) return 'pending';
    if ($sIdx < $cIdx) return 'done';
    if ($sIdx === $cIdx) return 'active';
    return 'pending';
}

$pageTitle = 'Status Servis';
require_once dirname(__DIR__, 3) . '/src/includes/header.php';
?>

<div class="container py-4">
    <div class="row g-4">

        <!-- DAFTAR RESERVASI -->
        <div class="col-lg-3">
            <div class="dash-card">
                <h6 class="fw-bold mb-3"><i class="bi bi-list-ul me-2"></i>Reservasi Saya</h6>
                <?php if (empty($semuaRes)): ?>
                    <p class="text-muted small">Belum ada reservasi.</p>
                    <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-sm w-100">Booking Sekarang</a>
                <?php else: ?>
                    <?php foreach ($semuaRes as $r): ?>
                    <a href="?id=<?= $r['id'] ?>" class="d-block text-decoration-none mb-2">
                        <div class="p-2 rounded-3 <?= $r['id'] == $resId ? 'bg-primary bg-opacity-10 border border-primary' : 'bg-light' ?>">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="small fw-semibold text-dark">#<?= $r['id'] ?></span>
                                <?= statusBadge($r['status']) ?>
                            </div>
                            <div class="text-muted" style="font-size:11px"><?= tglIndo($r['tanggal_servis']) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- DETAIL STATUS -->
        <div class="col-lg-9">
            <?php if (!$detail): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-calendar-x fs-1 d-block mb-3"></i>
                    <p>Pilih reservasi atau buat booking baru.</p>
                    <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning">Booking Sekarang</a>
                </div>
            <?php else: ?>

            <!-- AUTO REFRESH indicator -->
            <div id="statusAutoRefresh" class="d-none"></div>
            <?php if (in_array($currentStatus, ['reserved','in_progress'])): ?>
            <div class="alert alert-info py-2 small d-flex align-items-center gap-2">
                <div class="spinner-border spinner-border-sm text-info" role="status"></div>
                Halaman akan diperbarui otomatis dalam <strong id="refreshCountdown">30</strong> detik
            </div>
            <script>document.getElementById('statusAutoRefresh').classList.remove('d-none');</script>
            <?php endif; ?>

            <div class="row g-3">
                <!-- STATUS TRACKER -->
                <div class="col-md-5">
                    <div class="dash-card h-100">
                        <h6 class="fw-bold mb-4">
                            <i class="bi bi-diagram-3 me-2 text-primary"></i>Status Servis
                            <span class="text-muted fw-normal small ms-1">#<?= $detail['id'] ?></span>
                        </h6>

                        <?php if ($currentStatus === 'dibatalkan'): ?>
                            <div class="text-center text-danger py-3">
                                <i class="bi bi-x-circle-fill fs-1 d-block mb-2"></i>
                                <strong>Reservasi Dibatalkan</strong>
                                <?php if ($detail['catatan_admin']): ?>
                                    <p class="text-muted small mt-2"><?= e($detail['catatan_admin']) ?></p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <?php foreach ($statusOrder as $idx => $st):
                                $state = stepState($st, $currentStatus, $statusOrder);
                                $info  = $statusFlow[$st];
                            ?>
                            <div class="tracker-step">
                                <div class="d-flex flex-column align-items-center">
                                    <div class="tracker-icon <?= $state ?>">
                                        <i class="bi bi-<?= $info['icon'] ?>"></i>
                                    </div>
                                    <?php if ($idx < count($statusOrder) - 1): ?>
                                        <div class="tracker-line <?= $state === 'done' ? 'done' : '' ?>"></div>
                                    <?php endif; ?>
                                </div>
                                <div class="pb-3">
                                    <div class="fw-semibold small <?= $state === 'active' ? 'text-primary' : ($state === 'pending' ? 'text-muted' : '') ?>">
                                        <?= $info['label'] ?>
                                        <?php if ($state === 'active'): ?><span class="badge bg-primary ms-1 small">Sekarang</span><?php endif; ?>
                                    </div>
                                    <?php if ($state === 'active'): ?>
                                        <div class="text-muted" style="font-size:12px"><?= $info['desc'] ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if ($detail['catatan_admin'] && $currentStatus !== 'dibatalkan'): ?>
                        <div class="alert alert-warning py-2 mt-3 small">
                            <i class="bi bi-chat-left-text me-1"></i>
                            <strong>Catatan Admin:</strong> <?= e($detail['catatan_admin']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DETAIL INFO -->
                <div class="col-md-7">
                    <div class="dash-card mb-3">
                        <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Detail Reservasi</h6>
                        <table class="table table-sm table-borderless small mb-0">
                            <tr><td class="text-muted">Tanggal</td><td class="fw-semibold"><?= tglIndo($detail['tanggal_servis']) ?></td></tr>
                            <tr><td class="text-muted">Jam</td><td><?= substr($detail['jam_servis'],0,5) ?> WIB</td></tr>
                            <tr><td class="text-muted">Total Estimasi</td><td class="price-tag"><?= rupiah($detail['total_estimasi']) ?></td></tr>
                            <?php if ($detail['keluhan']): ?>
                            <tr><td class="text-muted">Keluhan</td><td><?= e($detail['keluhan']) ?></td></tr>
                            <?php endif; ?>
                        </table>

                        <h6 class="fw-bold mt-3 mb-2 small text-uppercase text-muted">Layanan Dipilih</h6>
                        <?php foreach ($detailLayanan as $dl): ?>
                        <div class="d-flex justify-content-between align-items-center small py-1 border-bottom">
                            <span><?= e($dl['nama_layanan']) ?></span>
                            <span class="text-muted"><?= rupiah($dl['harga_aktual']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- PEMBAYARAN -->
                    <div class="dash-card">
                        <h6 class="fw-bold mb-3"><i class="bi bi-credit-card me-2 text-success"></i>Pembayaran</h6>
                        <?php if ($payment): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">Status</span>
                                <?= statusBadge($payment['status_bayar']) ?>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small text-muted">Metode</span>
                                <span class="small fw-semibold"><?= e(ucfirst(str_replace('_',' ',$payment['metode']))) ?> — <?= e($payment['nama_provider'] ?? '-') ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="small text-muted">Total Bayar</span>
                                <span class="price-tag"><?= rupiah($payment['total_bayar']) ?></span>
                            </div>
                            <?php if ($payment['status_bayar'] === 'menunggu'): ?>
                                <a href="<?= url('src/pages/user/pembayaran.php?id=' . $resId) ?>" class="btn btn-success w-100 btn-sm">
                                    <i class="bi bi-qr-code me-1"></i>Lihat QRIS & Bayar
                                </a>
                            <?php elseif ($payment['status_bayar'] === 'menunggu_konfirmasi'): ?>
                                <div class="alert alert-info py-2 small mb-0">
                                    <i class="bi bi-hourglass-split me-1"></i>Bukti bayar dikirim, menunggu konfirmasi admin.
                                </div>
                            <?php endif; ?>
                        <?php elseif ($currentStatus === 'selesai'): ?>
                            <p class="text-muted small">Servis selesai. Silakan lakukan pembayaran.</p>
                            <a href="<?= url('src/pages/user/pembayaran.php?id=' . $resId) ?>" class="btn btn-warning w-100">
                                <i class="bi bi-qr-code me-2"></i>Lakukan Pembayaran
                            </a>
                        <?php else: ?>
                            <p class="text-muted small mb-0">Pembayaran tersedia setelah servis selesai.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?>
