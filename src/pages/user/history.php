```php
<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php'; // Memanggil konfigurasi database
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php'; // Memanggil helper
requireLogin(); // Memastikan user sudah login

$pdo    = getDB(); // Membuat koneksi database
$custId = currentCustomer()['id']; // Mengambil ID customer yang login

$filter = $_GET['status'] ?? ''; // Mengambil filter status dari URL
$where  = "WHERE r.customer_id = ?"; // Kondisi dasar query
$params = [$custId]; // Parameter query

if ($filter) { // Jika ada filter status
    $where .= " AND r.status = ?"; // Tambah kondisi status
    $params[] = $filter; // Tambah parameter status
}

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
"); // Query mengambil riwayat reservasi dan pembayaran

$stmt->execute($params); // Menjalankan query
$history = $stmt->fetchAll(); // Mengambil seluruh hasil query

$pageTitle = 'Riwayat Servis'; // Judul halaman
require_once dirname(__DIR__, 3) . '/src/includes/header.php'; // Memanggil header
?>

<div class="container py-4"> <!-- Container utama -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2"> <!-- Header halaman -->
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Servis</h4> <!-- Judul -->
            <p class="text-muted small mb-0">Semua riwayat reservasi Anda</p> <!-- Deskripsi -->
        </div>
        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning"> <!-- Tombol booking -->
            <i class="bi bi-plus-circle me-1"></i>Booking Baru
        </a>
    </div>

    <!-- FILTER -->
    <div class="d-flex gap-2 flex-wrap mb-4"> <!-- Tombol filter status -->
        <?php
        $filters = [
            '' => 'Semua',
            'menunggu' => 'Menunggu',
            'reserved' => 'Dikonfirmasi',
            'in_progress' => 'Diproses',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan'
        ]; // Daftar filter

        foreach ($filters as $val => $label):
        ?>
        <a href="?status=<?= urlencode($val) ?>" class="btn btn-sm <?= $filter === $val ? 'btn-dark' : 'btn-outline-secondary' ?>"> <!-- Tombol filter -->
            <?= $label ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($history)): ?> <!-- Jika tidak ada riwayat -->
        <div class="text-center py-5 text-muted">
            <i class="bi bi-inbox fs-1 d-block mb-3"></i> <!-- Icon inbox -->
            <p>Belum ada riwayat servis<?= $filter ? ' dengan status ini.' : '.' ?></p> <!-- Pesan kosong -->
        </div>
    <?php else: ?> <!-- Jika ada data riwayat -->

    <div class="row g-3"> <!-- Daftar riwayat -->

        <?php foreach ($history as $r): ?> <!-- Loop riwayat -->

        <div class="col-12">
            <div class="card border-0 shadow-sm p-3"> <!-- Card reservasi -->

                <div class="row align-items-center g-2">

                    <div class="col-md-1 text-center">
                        <div class="fw-bold text-muted small">#<?= $r['id'] ?></div> <!-- ID reservasi -->
                    </div>

                    <div class="col-md-4">
                        <div class="fw-semibold small"><?= e($r['layanan_list'] ?? 'Tidak ada layanan') ?></div> <!-- Nama layanan -->

                        <div class="text-muted" style="font-size:12px">
                            <i class="bi bi-calendar3 me-1"></i><?= tglIndo($r['tanggal_servis']) ?> <!-- Tanggal -->
                            &nbsp;·&nbsp;
                            <i class="bi bi-clock me-1"></i><?= substr($r['jam_servis'],0,5) ?> WIB <!-- Jam -->
                        </div>

                        <?php if ($r['keluhan']): ?> <!-- Jika ada keluhan -->
                            <div class="text-muted" style="font-size:11px;font-style:italic">
                                "<?= e(substr($r['keluhan'],0,60)) ?><?= strlen($r['keluhan'])>60?'...':'' ?>" <!-- Potongan keluhan -->
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-2 text-center">
                        <?= statusBadge($r['status']) ?> <!-- Status reservasi -->
                    </div>

                    <div class="col-md-2 text-center">
                        <div class="price-tag small"><?= rupiah($r['total_estimasi']) ?></div> <!-- Total estimasi biaya -->

                        <?php if ($r['status_bayar']): ?> <!-- Jika ada status pembayaran -->
                            <div class="mt-1">
                                <?= statusBadge($r['status_bayar']) ?> <!-- Status pembayaran -->
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-3 text-end d-flex gap-2 justify-content-end flex-wrap"> <!-- Tombol aksi -->

                        <a href="<?= url('src/pages/user/status.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>Detail <!-- Lihat detail -->
                        </a>

                        <?php if ($r['status'] === 'selesai' && (!$r['status_bayar'] || $r['status_bayar'] === 'menunggu')): ?> <!-- Jika belum dibayar -->
                            <a href="<?= url('src/pages/user/pembayaran.php?id=' . $r['id']) ?>" class="btn btn-sm btn-success">
                                <i class="bi bi-qr-code me-1"></i>Bayar <!-- Tombol pembayaran -->
                            </a>
                        <?php endif; ?>

                    </div>

                </div>

            </div>
        </div>

        <?php endforeach; ?>

    </div>

    <?php endif; ?>
</div> <!-- End container -->

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; // Memanggil footer ?>
```
