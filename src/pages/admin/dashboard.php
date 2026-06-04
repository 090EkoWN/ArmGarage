<?php
$pageTitle = 'Dashboard Admin';
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

// Statistik utama
$stats = [
    'total_customer'  => $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn(),
    'reservasi_hari'  => $pdo->query("SELECT COUNT(*) FROM reservations WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    'antrian_aktif'   => $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('menunggu','reserved','in_progress')")->fetchColumn(),
    'selesai_bulan'   => $pdo->query("SELECT COUNT(*) FROM reservations WHERE status='selesai' AND MONTH(updated_at)=MONTH(CURDATE()) AND YEAR(updated_at)=YEAR(CURDATE())")->fetchColumn(),
    'pendapatan_bulan'=> $pdo->query("SELECT COALESCE(SUM(total_bayar),0) FROM payments WHERE status_bayar='lunas' AND MONTH(paid_at)=MONTH(CURDATE()) AND YEAR(paid_at)=YEAR(CURDATE())")->fetchColumn(),
    'pesan_baru'      => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='belum_dibaca'")->fetchColumn(),
    'bayar_konfirm'   => $pdo->query("SELECT COUNT(*) FROM payments WHERE status_bayar='menunggu_konfirmasi'")->fetchColumn(),
];

// Reservasi terbaru
$resAktif = $pdo->query("
    SELECT r.*, c.nama AS customer_nama, c.plat_nomor, c.merek_kendaraan,
           GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list
    FROM reservations r
    JOIN customers c ON c.id = r.customer_id
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    WHERE r.status IN ('menunggu','reserved','in_progress')
    GROUP BY r.id
    ORDER BY r.tanggal_servis ASC, r.jam_servis ASC
    LIMIT 8
")->fetchAll();

// Pembayaran menunggu konfirmasi
$bayarPending = $pdo->query("
    SELECT p.*, r.tanggal_servis, c.nama AS customer_nama
    FROM payments p
    JOIN reservations r ON r.id = p.reservation_id
    JOIN customers c ON c.id = r.customer_id
    WHERE p.status_bayar = 'menunggu_konfirmasi'
    ORDER BY p.created_at DESC
    LIMIT 5
")->fetchAll();

// Pendapatan 7 hari terakhir untuk mini chart data
$chartData = $pdo->query("
    SELECT DATE(paid_at) AS tgl, SUM(total_bayar) AS total
    FROM payments
    WHERE status_bayar = 'lunas' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(paid_at)
    ORDER BY tgl ASC
")->fetchAll();
?>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['bi-people',          'bg-primary bg-opacity-10 text-primary',  $stats['total_customer'],   'Total Customer'],
        ['bi-calendar-plus',   'bg-warning bg-opacity-10 text-warning',  $stats['reservasi_hari'],   'Booking Hari Ini'],
        ['bi-wrench',          'bg-info bg-opacity-10 text-info',        $stats['antrian_aktif'],    'Antrian Aktif'],
        ['bi-check-circle',    'bg-success bg-opacity-10 text-success',  $stats['selesai_bulan'],    'Selesai Bulan Ini'],
        ['bi-cash-stack',      'bg-success bg-opacity-10 text-success',  rupiah($stats['pendapatan_bulan']), 'Pendapatan Bulan Ini'],
        ['bi-chat-dots',       'bg-danger bg-opacity-10 text-danger',    $stats['pesan_baru'],       'Pesan CS Baru'],
    ];
    foreach ($cards as [$icon, $cls, $val, $lbl]):
    ?>
    <div class="col-sm-6 col-lg-4 col-xl-2">
        <div class="stat-card">
            <div class="stat-icon <?= $cls ?>"><i class="bi bi-<?= $icon ?>"></i></div>
            <div>
                <div class="num"><?= $val ?></div>
                <div class="label"><?= $lbl ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- NOTIF URGENT -->
<?php if ($stats['bayar_konfirm'] > 0 || $stats['pesan_baru'] > 0): ?>
<div class="row g-3 mb-4">
    <?php if ($stats['bayar_konfirm'] > 0): ?>
    <div class="col-md-6">
        <div class="alert alert-warning d-flex align-items-center gap-3 mb-0">
            <i class="bi bi-credit-card-fill fs-4"></i>
            <div>
                <strong><?= $stats['bayar_konfirm'] ?> pembayaran</strong> menunggu konfirmasi.
                <a href="<?= url('src/pages/admin/pembayaran.php') ?>" class="alert-link ms-1">Konfirmasi sekarang →</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($stats['pesan_baru'] > 0): ?>
    <div class="col-md-6">
        <div class="alert alert-danger d-flex align-items-center gap-3 mb-0">
            <i class="bi bi-chat-dots-fill fs-4"></i>
            <div>
                <strong><?= $stats['pesan_baru'] ?> pesan baru</strong> dari customer belum dibaca.
                <a href="<?= url('src/pages/admin/pesan.php') ?>" class="alert-link ms-1">Baca sekarang →</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- ANTRIAN AKTIF -->
    <div class="col-lg-7">
        <div class="admin-table">
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold"><i class="bi bi-activity me-2 text-warning"></i>Antrian Aktif</h6>
                <a href="<?= url('src/pages/admin/reservasi.php') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <?php if (empty($resAktif)): ?>
                <div class="p-4 text-center text-muted small">Tidak ada antrian aktif</div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr>
                        <th>#</th><th>Customer</th><th>Layanan</th><th>Jadwal</th><th>Status</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($resAktif as $r): ?>
                    <tr>
                        <td class="text-muted small"><?= $r['id'] ?></td>
                        <td>
                            <div class="fw-semibold small"><?= e($r['customer_nama']) ?></div>
                            <div class="text-muted" style="font-size:11px"><?= e($r['plat_nomor']) ?> · <?= e($r['merek_kendaraan'] ?? '-') ?></div>
                        </td>
                        <td class="small"><?= e(substr($r['layanan_list'] ?? '-', 0, 35)) ?></td>
                        <td class="small">
                            <?= tglIndo($r['tanggal_servis']) ?><br>
                            <span class="text-muted"><?= substr($r['jam_servis'],0,5) ?></span>
                        </td>
                        <td><?= statusBadge($r['status']) ?></td>
                        <td>
                            <a href="<?= url('src/pages/admin/reservasi.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-pencil"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- PEMBAYARAN PENDING + QUICK ACTIONS -->
    <div class="col-lg-5">
        <?php if (!empty($bayarPending)): ?>
        <div class="admin-table mb-4">
            <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                <h6 class="mb-0 fw-bold"><i class="bi bi-credit-card me-2 text-success"></i>Konfirmasi Bayar</h6>
                <a href="<?= url('src/pages/admin/pembayaran.php') ?>" class="btn btn-sm btn-outline-success">Lihat Semua</a>
            </div>
            <div class="p-0">
                <?php foreach ($bayarPending as $bp): ?>
                <div class="d-flex align-items-center gap-2 p-3 border-bottom">
                    <div class="flex-grow-1">
                        <div class="fw-semibold small"><?= e($bp['customer_nama']) ?></div>
                        <div class="text-muted" style="font-size:11px">
                            <?= e(ucfirst(str_replace('_',' ',$bp['metode']))) ?> · <?= e($bp['nama_provider'] ?? '') ?>
                        </div>
                        <div class="price-tag small"><?= rupiah($bp['total_bayar']) ?></div>
                    </div>
                    <a href="<?= url('src/pages/admin/pembayaran.php?id=' . $bp['id']) ?>" class="btn btn-sm btn-success">
                        Konfirmasi
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- QUICK ACTIONS -->
        <div class="form-card">
            <h6 class="fw-bold mb-3"><i class="bi bi-lightning-charge me-2 text-warning"></i>Aksi Cepat</h6>
            <div class="d-grid gap-2">
                <a href="<?= url('src/pages/admin/reservasi.php') ?>" class="btn btn-outline-primary text-start btn-sm">
                    <i class="bi bi-calendar-check me-2"></i>Kelola Semua Reservasi
                </a>
                <a href="<?= url('src/pages/admin/layanan.php?action=tambah') ?>" class="btn btn-outline-warning text-start btn-sm">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Layanan Baru
                </a>
                <a href="<?= url('src/pages/admin/sparepart.php?action=tambah') ?>" class="btn btn-outline-warning text-start btn-sm">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Spare Part
                </a>
                <a href="<?= url('src/pages/admin/pesan.php') ?>" class="btn btn-outline-danger text-start btn-sm">
                    <i class="bi bi-chat-dots me-2"></i>Balas Pesan CS
                    <?php if ($stats['pesan_baru'] > 0): ?>
                        <span class="badge bg-danger ms-1"><?= $stats['pesan_baru'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= url('src/pages/admin/history.php') ?>" class="btn btn-outline-secondary text-start btn-sm">
                    <i class="bi bi-download me-2"></i>Export Riwayat CSV
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
