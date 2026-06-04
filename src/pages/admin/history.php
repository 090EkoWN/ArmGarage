<?php
$pageTitle = 'Riwayat Transaksi';
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

// Handle CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $dari  = $_GET['dari'] ?? date('Y-m-01');
    $sampai= $_GET['sampai'] ?? date('Y-m-t');

    $exp = $pdo->prepare("
        SELECT r.id AS no_reservasi,
               c.nama AS customer, c.no_telp, c.plat_nomor, c.merek_kendaraan,
               GROUP_CONCAT(s.nama_layanan SEPARATOR ' | ') AS layanan,
               r.tanggal_servis, r.jam_servis, r.status AS status_servis,
               r.total_estimasi,
               p.metode, p.nama_provider, p.total_bayar, p.status_bayar,
               p.paid_at
        FROM reservations r
        JOIN customers c ON c.id = r.customer_id
        LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
        LEFT JOIN services s ON s.id = rs.service_id
        LEFT JOIN payments p ON p.reservation_id = r.id
        WHERE r.tanggal_servis BETWEEN ? AND ?
        GROUP BY r.id
        ORDER BY r.tanggal_servis ASC
    ");
    $exp->execute([$dari, $sampai]);
    $rows = $exp->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="riwayat_bengkel_' . $dari . '_' . $sampai . '.csv"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF"; // BOM UTF-8 untuk Excel

    $out = fopen('php://output', 'w');
    fputcsv($out, ['No Reservasi','Customer','No Telp','Plat Nomor','Kendaraan',
                   'Layanan','Tanggal Servis','Jam','Status Servis',
                   'Total Estimasi','Metode Bayar','Provider','Total Bayar','Status Bayar','Tgl Bayar']);

    foreach ($rows as $r) {
        fputcsv($out, [
            '#'.$r['no_reservasi'], $r['customer'], $r['no_telp'], $r['plat_nomor'],
            $r['merek_kendaraan'], $r['layanan'], $r['tanggal_servis'], $r['jam_servis'],
            $r['status_servis'], $r['total_estimasi'],
            $r['metode']??'-', $r['nama_provider']??'-', $r['total_bayar']??0,
            $r['status_bayar']??'-', $r['paid_at']??'-'
        ]);
    }
    fclose($out);
    exit;
}

// Filter
$dari    = $_GET['dari']   ?? date('Y-m-01');
$sampai  = $_GET['sampai'] ?? date('Y-m-t');
$status  = $_GET['status'] ?? '';
$search  = trim($_GET['q'] ?? '');

$where  = "WHERE r.tanggal_servis BETWEEN ? AND ?";
$params = [$dari, $sampai];
if ($status) { $where .= " AND r.status=?"; $params[] = $status; }
if ($search) { $where .= " AND (c.nama LIKE ? OR c.plat_nomor LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("
    SELECT r.*, c.nama AS customer_nama, c.plat_nomor, c.merek_kendaraan, c.no_telp,
           GROUP_CONCAT(DISTINCT s.nama_layanan SEPARATOR ', ') AS layanan_list,
           p.status_bayar, p.total_bayar, p.metode, p.nama_provider
    FROM reservations r
    JOIN customers c ON c.id = r.customer_id
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    LEFT JOIN payments p ON p.reservation_id = r.id
    $where
    GROUP BY r.id
    ORDER BY r.tanggal_servis DESC, r.jam_servis DESC
");
$stmt->execute($params);
$history = $stmt->fetchAll();

// Ringkasan
$totalPendapatan = array_sum(array_map(fn($r) => (float)($r['total_bayar'] ?? 0),
    array_filter($history, fn($r) => $r['status_bayar'] === 'lunas')));
$totalSelesai = count(array_filter($history, fn($r) => $r['status'] === 'selesai'));
?>

<div class="page-header">
    <h4><i class="bi bi-clock-history me-2"></i>Riwayat Transaksi</h4>
    <a href="?export=csv&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&status=<?= urlencode($status) ?>&q=<?= urlencode($search) ?>"
       class="btn btn-success">
        <i class="bi bi-download me-1"></i>Export CSV
    </a>
</div>

<!-- FILTER -->
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Dari Tanggal</label>
            <input type="date" name="dari" value="<?= e($dari) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sampai Tanggal</label>
            <input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status Servis</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <?php foreach (['menunggu','reserved','in_progress','selesai','dibatalkan'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Cari Customer / Plat</label>
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama atau plat nomor...">
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-primary btn-sm px-3"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="<?= url('src/pages/admin/history.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<!-- SUMMARY CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-calendar-check"></i></div>
            <div><div class="num"><?= count($history) ?></div><div class="label">Total Transaksi</div></div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle"></i></div>
            <div><div class="num"><?= $totalSelesai ?></div><div class="label">Servis Selesai</div></div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-cash-stack"></i></div>
            <div><div class="num small fw-bold"><?= rupiah($totalPendapatan) ?></div><div class="label">Pendapatan Lunas</div></div>
        </div>
    </div>
</div>

<!-- TABEL RIWAYAT -->
<div class="admin-table">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="small fw-semibold"><?= count($history) ?> record &nbsp;·&nbsp; <?= tglIndo($dari) ?> s/d <?= tglIndo($sampai) ?></span>
        <a href="?export=csv&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>&status=<?= urlencode($status) ?>&q=<?= urlencode($search) ?>"
           class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead><tr>
                <th>#</th><th>Customer</th><th>Kendaraan</th><th>Layanan</th>
                <th>Tanggal</th><th>Total</th><th>Status Servis</th><th>Status Bayar</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php if (empty($history)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data pada rentang tanggal ini</td></tr>
            <?php endif; ?>
            <?php foreach ($history as $r): ?>
            <tr>
                <td class="small text-muted"><?= $r['id'] ?></td>
                <td>
                    <div class="small fw-semibold"><?= e($r['customer_nama']) ?></div>
                    <div class="text-muted" style="font-size:11px"><?= e($r['no_telp']) ?></div>
                </td>
                <td class="small"><?= e($r['plat_nomor']) ?><br><span class="text-muted" style="font-size:11px"><?= e($r['merek_kendaraan']??'-') ?></span></td>
                <td class="small"><?= e(substr($r['layanan_list']??'-',0,35)) ?></td>
                <td class="small">
                    <?= tglIndo($r['tanggal_servis']) ?><br>
                    <span class="text-muted"><?= substr($r['jam_servis'],0,5) ?></span>
                </td>
                <td class="small fw-semibold"><?= rupiah($r['total_estimasi']) ?></td>
                <td><?= statusBadge($r['status']) ?></td>
                <td>
                    <?php if ($r['status_bayar']): ?>
                        <?= statusBadge($r['status_bayar']) ?>
                        <?php if ($r['total_bayar']): ?>
                            <div class="text-muted" style="font-size:11px"><?= rupiah($r['total_bayar']) ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="text-muted small">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="<?= url('src/pages/admin/reservasi.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
