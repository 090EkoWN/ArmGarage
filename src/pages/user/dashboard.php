<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
requireLogin();

$pdo      = getDB();
$custId   = currentCustomer()['id'];
$customer = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$customer->execute([$custId]);
$cust = $customer->fetch();

// Statistik
$totalReservasi = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id = ?");
$totalReservasi->execute([$custId]);
$totalRes = $totalReservasi->fetchColumn();

$aktifRes = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id = ? AND status IN ('menunggu','reserved','in_progress')");
$aktifRes->execute([$custId]);
$aktif = $aktifRes->fetchColumn();

$selesaiRes = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id = ? AND status = 'selesai'");
$selesaiRes->execute([$custId]);
$selesai = $selesaiRes->fetchColumn();

// Reservasi aktif terbaru
$stmtAktif = $pdo->prepare("
    SELECT r.*, 
           GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list
    FROM reservations r
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    WHERE r.customer_id = ? AND r.status IN ('menunggu','reserved','in_progress')
    GROUP BY r.id
    ORDER BY r.tanggal_servis ASC
    LIMIT 3
");
$stmtAktif->execute([$custId]);
$reservasiAktif = $stmtAktif->fetchAll();

// Riwayat terbaru
$stmtHistory = $pdo->prepare("
    SELECT r.*, 
           GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list,
           p.status_bayar, p.metode
    FROM reservations r
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    LEFT JOIN payments p ON p.reservation_id = r.id
    WHERE r.customer_id = ? AND r.status IN ('selesai','dibatalkan')
    GROUP BY r.id
    ORDER BY r.updated_at DESC
    LIMIT 3
");
$stmtHistory->execute([$custId]);
$riwayat = $stmtHistory->fetchAll();

$pageTitle = 'Dashboard';
require_once dirname(__DIR__, 3) . '/src/includes/header.php';
?>

<div class="container py-4">
    <!-- WELCOME -->
    <div class="row mb-4">
        <div class="col">
            <div class="card border-0 shadow-sm p-4" style="background:linear-gradient(135deg,#1a1a2e,#0f3460);color:#fff;border-radius:14px">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center fw-bold text-dark"
                         style="width:52px;height:52px;font-size:1.3rem">
                        <?= strtoupper(substr($cust['nama'], 0, 1)) ?>
                    </div>
                    <div>
                        <h5 class="mb-0 fw-bold">Halo, <?= e($cust['nama']) ?>!</h5>
                        <p class="mb-0 text-white-50 small"><?= e($cust['jenis_kendaraan'] === 'mobil' ? '🚗' : '🏍️') ?> <?= e($cust['merek_kendaraan'] ?? '-') ?> · <?= e($cust['plat_nomor']) ?></p>
                    </div>
                    <div class="ms-auto">
                        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning fw-semibold">
                            <i class="bi bi-calendar-plus me-1"></i>Booking Servis
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">
        <div class="col-sm-4">
            <div class="dash-card text-center">
                <div class="metric text-primary"><?= $totalRes ?></div>
                <div class="label">Total Reservasi</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="dash-card text-center">
                <div class="metric text-warning"><?= $aktif ?></div>
                <div class="label">Sedang Berjalan</div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="dash-card text-center">
                <div class="metric text-success"><?= $selesai ?></div>
                <div class="label">Selesai</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- RESERVASI AKTIF -->
        <div class="col-lg-7">
            <div class="dash-card">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-activity text-warning me-2"></i>Reservasi Aktif</h6>
                    <a href="<?= url('src/pages/user/status.php') ?>" class="small text-primary">Lihat Status</a>
                </div>
                <?php if (empty($reservasiAktif)): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-calendar2-x d-block fs-1 mb-2"></i>
                        <p class="small">Tidak ada reservasi aktif</p>
                        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-sm">
                            <i class="bi bi-plus-circle me-1"></i>Booking Sekarang
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($reservasiAktif as $res): ?>
                    <div class="d-flex gap-3 align-items-start p-3 rounded-3 mb-2" style="background:#f8f9fa">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <?= statusBadge($res['status']) ?>
                                <span class="text-muted small">#<?= $res['id'] ?></span>
                            </div>
                            <div class="fw-semibold small"><?= e($res['layanan_list'] ?? 'Layanan belum dipilih') ?></div>
                            <div class="text-muted small mt-1">
                                <i class="bi bi-calendar3 me-1"></i><?= tglIndo($res['tanggal_servis']) ?>
                                &nbsp;·&nbsp;
                                <i class="bi bi-clock me-1"></i><?= substr($res['jam_servis'], 0, 5) ?>
                            </div>
                        </div>
                        <a href="<?= url('src/pages/user/status.php?id=' . $res['id']) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- INFO KENDARAAN + QUICK LINKS -->
        <div class="col-lg-5">
            <div class="dash-card mb-3">
                <h6 class="fw-bold mb-3"><i class="bi bi-car-front text-primary me-2"></i>Data Kendaraan</h6>
                <table class="table table-sm table-borderless mb-0 small">
                    <tr><td class="text-muted">Plat Nomor</td><td class="fw-semibold"><?= e($cust['plat_nomor']) ?></td></tr>
                    <tr><td class="text-muted">Jenis</td><td><?= ucfirst($cust['jenis_kendaraan']) ?></td></tr>
                    <tr><td class="text-muted">Merek/Tipe</td><td><?= e($cust['merek_kendaraan'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Tahun</td><td><?= $cust['tahun_kendaraan'] ?? '-' ?></td></tr>
                    <tr><td class="text-muted">No. Telp</td><td><?= e($cust['no_telp']) ?></td></tr>
                </table>
                <a href="<?= url('src/pages/user/profil.php') ?>" class="btn btn-outline-secondary btn-sm mt-2 w-100">
                    <i class="bi bi-pencil me-1"></i>Edit Profil
                </a>
            </div>

            <div class="dash-card">
                <h6 class="fw-bold mb-3"><i class="bi bi-lightning text-warning me-2"></i>Menu Cepat</h6>
                <div class="d-grid gap-2">
                    <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-sm text-start">
                        <i class="bi bi-calendar-plus me-2"></i>Booking Servis Baru
                    </a>
                    <a href="<?= url('src/pages/user/status.php') ?>" class="btn btn-outline-primary btn-sm text-start">
                        <i class="bi bi-activity me-2"></i>Pantau Status Servis
                    </a>
                    <a href="<?= url('src/pages/user/pembayaran.php') ?>" class="btn btn-outline-success btn-sm text-start">
                        <i class="bi bi-qr-code me-2"></i>Pembayaran / QRIS
                    </a>
                    <a href="<?= url('src/pages/user/history.php') ?>" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="bi bi-clock-history me-2"></i>Riwayat Servis
                    </a>
                    <a href="<?= url('public/kontak.php') ?>" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="bi bi-chat-dots me-2"></i>Customer Service
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- RIWAYAT TERAKHIR -->
    <?php if (!empty($riwayat)): ?>
    <div class="dash-card mt-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-secondary me-2"></i>Riwayat Terbaru</h6>
            <a href="<?= url('src/pages/user/history.php') ?>" class="small text-primary">Lihat Semua</a>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr class="table-light">
                    <th>ID</th><th>Layanan</th><th>Tanggal</th><th>Status</th><th>Bayar</th>
                </tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td class="text-muted small">#<?= $r['id'] ?></td>
                    <td class="small"><?= e(substr($r['layanan_list'] ?? '-', 0, 40)) ?></td>
                    <td class="small"><?= tglIndo($r['tanggal_servis']) ?></td>
                    <td><?= statusBadge($r['status']) ?></td>
                    <td><?= statusBadge($r['status_bayar'] ?? 'menunggu') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?>
