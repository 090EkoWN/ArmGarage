<?php
// Menentukan judul halaman
$pageTitle = 'Riwayat Transaksi';

// Memanggil file header admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

// Mengambil tanggal awal filter, default awal bulan berjalan
$dari = $_GET['dari'] ?? date('Y-m-01');

// Mengambil tanggal akhir filter, default akhir bulan berjalan
$sampai = $_GET['sampai'] ?? date('Y-m-t');

// Mengambil status servis dari parameter URL
$status = $_GET['status'] ?? '';

// Mengambil kata kunci pencarian customer atau plat nomor
$search = trim($_GET['q'] ?? '');

// Membuat kondisi awal query berdasarkan rentang tanggal
$where = "WHERE r.tanggal_servis BETWEEN ? AND ?";

// Menyimpan parameter query
$params = [$dari, $sampai];

// Menambahkan filter status jika dipilih
if ($status) {
    $where .= " AND r.status=?";
    $params[] = $status;
}

// Menambahkan filter pencarian customer atau plat nomor
if ($search) {
    $where .= " AND (c.nama LIKE ? OR c.plat_nomor LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Menyiapkan query untuk mengambil data riwayat transaksi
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

// Menjalankan query ke database
$stmt->execute($params);

// Mengambil seluruh hasil query
$history = $stmt->fetchAll();

// Menghitung total pendapatan yang telah lunas
$totalPendapatan = array_sum(
    array_map(
        fn($r) => (float)($r['total_bayar'] ?? 0),
        array_filter($history, fn($r) => $r['status_bayar'] === 'lunas')
    )
);

// Menghitung jumlah servis yang selesai
$totalSelesai = count(
    array_filter($history, fn($r) => $r['status'] === 'selesai')
);
?>

<!-- Header halaman riwayat transaksi -->
<div class="page-header">
    <h4><i class="bi bi-clock-history me-2"></i>Riwayat Transaksi</h4>
</div>

<!-- Form filter data transaksi -->
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">

        <!-- Input tanggal mulai -->
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Dari Tanggal</label>
            <input type="date" name="dari" value="<?= e($dari) ?>" class="form-control form-control-sm">
        </div>

        <!-- Input tanggal akhir -->
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Sampai Tanggal</label>
            <input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control form-control-sm">
        </div>

        <!-- Pilihan status servis -->
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status Servis</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>

                <?php
                // Daftar pilihan status servis
                $statusOptions = [
                    'menunggu' => 'Menunggu',
                    'reserved' => 'Dikonfirmasi',
                    'in_progress' => 'Sedang Diproses',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan'
                ];

                // Menampilkan seluruh pilihan status
                foreach ($statusOptions as $val => $label):
                ?>
                    <option value="<?= $val ?>" <?= $status === $val ? 'selected' : '' ?>>
                        <?= $label ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Input pencarian customer atau plat nomor -->
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Cari Customer / Plat</label>
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama atau plat nomor...">
        </div>

        <!-- Tombol pencarian dan reset -->
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-primary btn-sm px-3">Cari</button>
            <a href="<?= url('src/pages/admin/history.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>

    </form>
</div>

<!-- Kartu ringkasan statistik -->
<div class="row g-3 mb-4">

    <!-- Total transaksi -->
    <div class="col-sm-4">
        <div class="stat-card bg-primary bg-opacity-10">
            <div>
                <div class="num"><?= count($history) ?></div>
                <div class="label">Total Transaksi</div>
            </div>
        </div>
    </div>

    <!-- Total servis selesai -->
    <div class="col-sm-4">
        <div class="stat-card bg-success bg-opacity-10">
            <div>
                <div class="num"><?= $totalSelesai ?></div>
                <div class="label">Servis Selesai</div>
            </div>
        </div>
    </div>

    <!-- Total pendapatan lunas -->
    <div class="col-sm-4">
        <div class="stat-card bg-warning bg-opacity-10">
            <div>
                <div class="num small fw-bold"><?= rupiah($totalPendapatan) ?></div>
                <div class="label">Pendapatan Lunas</div>
            </div>
        </div>
    </div>

</div>

<!-- Tabel riwayat transaksi -->
<div class="admin-table">

    <!-- Informasi jumlah data -->
    <div class="p-3 border-bottom">
        <span class="small fw-semibold">
            <?= count($history) ?> record · <?= tglIndo($dari) ?> s/d <?= tglIndo($sampai) ?>
        </span>
    </div>

    <!-- Tabel data transaksi -->
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">

            <!-- Header tabel -->
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Kendaraan</th>
                    <th>Layanan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status Servis</th>
                    <th>Status Bayar</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <!-- Pesan jika data kosong -->
            <?php if (empty($history)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        Tidak ada data pada rentang tanggal ini
                    </td>
                </tr>
            <?php endif; ?>

            <!-- Menampilkan seluruh data transaksi -->
            <?php foreach ($history as $r): ?>
            <tr>

                <!-- ID reservasi -->
                <td class="small text-muted"><?= $r['id'] ?></td>

                <!-- Data customer -->
                <td>
                    <div class="small fw-semibold"><?= e($r['customer_nama']) ?></div>
                    <div class="text-muted" style="font-size:11px"><?= e($r['no_telp']) ?></div>
                </td>

                <!-- Data kendaraan -->
                <td class="small"><?= e($r['plat_nomor']) ?><br><span class="text-muted" style="font-size:11px"><?= e($r['merek_kendaraan']??'-') ?></span></td>

                <!-- Daftar layanan -->
                <td class="small"><?= e(substr($r['layanan_list']??'-',0,35)) ?></td>

                <!-- Tanggal dan jam servis -->
                <td class="small">
                    <?= tglIndo($r['tanggal_servis']) ?><br>
                    <span class="text-muted"><?= substr($r['jam_servis'],0,5) ?></span>
                </td>

                <!-- Total estimasi biaya -->
                <td class="small fw-semibold"><?= rupiah($r['total_estimasi']) ?></td>

                <!-- Status servis -->
                <td><?= statusBadge($r['status']) ?></td>

                <!-- Status pembayaran -->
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

                <!-- Tombol melihat detail reservasi -->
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

<?php
// Memanggil footer admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php';
?>