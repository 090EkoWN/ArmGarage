<?php
$pageTitle = 'Verifikasi Pembayaran'; // Judul halaman admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php'; // Memanggil header admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Proses saat form dikirim
    verifyCsrf(); // Validasi CSRF token
    $action  = $_POST['action'] ?? ''; // Ambil aksi konfirmasi/tolak
    $payId   = (int)$_POST['payment_id']; // Ambil ID pembayaran

    if ($action === 'konfirmasi') { // Jika pembayaran dikonfirmasi
        $pdo->prepare("UPDATE payments SET status_bayar='lunas', paid_at=NOW() WHERE id=?")
            ->execute([$payId]); // Ubah status menjadi lunas
    } elseif ($action === 'tolak') { // Jika pembayaran ditolak
        $pdo->prepare("UPDATE payments SET status_bayar='gagal' WHERE id=?")
            ->execute([$payId]); // Ubah status menjadi gagal
    }
    redirect('src/pages/admin/pembayaran.php'); // Reload halaman pembayaran
}

$filterStatus = $_GET['filter'] ?? ''; // Filter status pembayaran
$selectedId   = (int)($_GET['id'] ?? 0); // ID pembayaran yang dipilih

$where  = "WHERE 1=1"; // Kondisi awal query
$params = []; // Parameter query
if ($filterStatus) { $where .= " AND p.status_bayar = ?"; $params[] = $filterStatus; } // Tambahkan filter status

$stmt = $pdo->prepare("
    SELECT p.*, r.id AS res_id, r.tanggal_servis, c.nama AS customer_nama, c.no_telp, c.plat_nomor
    FROM payments p
    JOIN reservations r ON r.id = p.reservation_id
    JOIN customers c ON c.id = r.customer_id
    $where
    ORDER BY FIELD(p.status_bayar,'menunggu_konfirmasi','menunggu','gagal','lunas'), p.created_at DESC
"); // Mengambil daftar pembayaran beserta data reservasi dan customer
$stmt->execute($params); // Menjalankan query
$payments = $stmt->fetchAll(); // Mengambil seluruh data pembayaran

// Detail pembayaran yang dipilih
$detailPay = null;
if ($selectedId) { // Jika ada pembayaran yang dipilih
    $dp = $pdo->prepare("
        SELECT p.*, r.id AS res_id, r.tanggal_servis, r.total_estimasi,
               c.nama AS customer_nama, c.no_telp, c.plat_nomor, c.merek_kendaraan
        FROM payments p
        JOIN reservations r ON r.id = p.reservation_id
        JOIN customers c ON c.id = r.customer_id
        WHERE p.id = ?
    "); // Query detail pembayaran
    $dp->execute([$selectedId]); // Menjalankan query detail
    $detailPay = $dp->fetch(); // Mengambil data detail pembayaran
}
?>

<div class="page-header"> <!-- Header halaman -->
    <h4><i class="bi bi-credit-card me-2"></i>Verifikasi Pembayaran</h4>
</div>

<!-- Filter status pembayaran -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <?php $filt = ['' => 'Semua', 'menunggu_konfirmasi' => 'Perlu Konfirmasi', 'menunggu' => 'Menunggu', 'lunas' => 'Lunas', 'gagal' => 'Gagal']; ?>
    <?php foreach ($filt as $v => $l): ?> <!-- Menampilkan tombol filter -->
        <a href="?filter=<?= urlencode($v) ?>" class="btn btn-sm <?= $filterStatus===$v?'btn-dark':'btn-outline-secondary' ?>"><?= $l ?></a>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-<?= $detailPay ? '7' : '12' ?>"> <!-- Ukuran kolom berubah jika detail tampil -->
        <div class="admin-table">
            <div class="table-responsive"> <!-- Responsive table -->
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr>
                        <th>#</th><th>Customer</th><th>Reservasi</th><th>Metode</th>
                        <th>Total</th><th>Status</th><th>Tanggal</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php if (empty($payments)): ?> <!-- Jika tidak ada data -->
                        <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data</td></tr>
                    <?php endif; ?>

                    <?php foreach ($payments as $p): ?> <!-- Loop seluruh pembayaran -->
                    <tr class="<?= $p['id']==$selectedId?'table-primary':'' ?>"> <!-- Highlight data terpilih -->
                        <td class="small text-muted"><?= $p['id'] ?></td>

                        <td>
                            <div class="small fw-semibold"><?= e($p['customer_nama']) ?></div> <!-- Nama customer -->
                            <div class="text-muted" style="font-size:11px"><?= e($p['plat_nomor']) ?></div> <!-- Plat kendaraan -->
                        </td>

                        <td class="small">#<?= $p['res_id'] ?><br><span class="text-muted" style="font-size:11px"><?= tglIndo($p['tanggal_servis']) ?></span></td> <!-- Data reservasi -->

                        <td class="small"><?= e(ucfirst(str_replace('_',' ',$p['metode']))) ?><br><span class="text-muted" style="font-size:11px"><?= e($p['nama_provider']??'') ?></span></td> <!-- Metode pembayaran -->

                        <td class="small fw-semibold"><?= rupiah($p['total_bayar']) ?></td> <!-- Total pembayaran -->

                        <td><?= statusBadge($p['status_bayar']) ?></td> <!-- Status pembayaran -->

                        <td class="small text-muted"><?= $p['paid_at'] ? tglIndo($p['paid_at']) : tglIndo($p['created_at']) ?></td> <!-- Tanggal transaksi -->

                        <td>
                            <a href="?id=<?= $p['id'] ?>&filter=<?= urlencode($filterStatus) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> <!-- Tombol lihat detail -->
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Panel detail pembayaran -->
    <?php if ($detailPay): ?>
    <div class="col-lg-5">
        <div class="form-card sticky-top" style="top:80px"> <!-- Card detail tetap terlihat saat scroll -->
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0">Detail Pembayaran #<?= $detailPay['id'] ?></h6>
                <a href="<?= url('src/pages/admin/pembayaran.php?filter=' . urlencode($filterStatus)) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-x"></i></a> <!-- Tutup detail -->
            </div>

            <table class="table table-sm table-borderless small mb-3"> <!-- Informasi pembayaran -->
                <tr><td class="text-muted">Customer</td><td class="fw-semibold"><?= e($detailPay['customer_nama']) ?></td></tr>
                <tr><td class="text-muted">Kendaraan</td><td><?= e($detailPay['plat_nomor']) ?> · <?= e($detailPay['merek_kendaraan']??'-') ?></td></tr>
                <tr><td class="text-muted">Reservasi</td><td>#<?= $detailPay['res_id'] ?> · <?= tglIndo($detailPay['tanggal_servis']) ?></td></tr>
                <tr><td class="text-muted">Metode</td><td><?= e(ucfirst(str_replace('_',' ',$detailPay['metode']))) ?></td></tr>
                <tr><td class="text-muted">Provider</td><td><?= e($detailPay['nama_provider']??'-') ?></td></tr>
                <tr><td class="text-muted">Total</td><td class="price-tag fw-bold"><?= rupiah($detailPay['total_bayar']) ?></td></tr>
                <tr><td class="text-muted">Status</td><td><?= statusBadge($detailPay['status_bayar']) ?></td></tr>
            </table>

            <!-- Menampilkan QR Code pembayaran -->
            <?php if ($detailPay['qr_code_path']): ?>
            <div class="text-center mb-3">
                <img src="<?= e($detailPay['qr_code_path']) ?>" alt="QR" class="img-fluid rounded shadow-sm" style="max-width:160px">
                <div class="text-muted small mt-1">QR Code dikirim ke customer</div>
            </div>
            <?php endif; ?>

            <!-- Menampilkan bukti pembayaran -->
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

            <!-- Tombol aksi verifikasi -->
            <?php if ($detailPay['status_bayar'] === 'menunggu_konfirmasi'): ?>
            <div class="d-grid gap-2">

                <form method="POST"> <!-- Form konfirmasi -->
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="konfirmasi">
                    <input type="hidden" name="payment_id" value="<?= $detailPay['id'] ?>">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check-circle me-2"></i>Konfirmasi LUNAS
                    </button>
                </form>

                <form method="POST"> <!-- Form penolakan -->
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <input type="hidden" name="action" value="tolak">
                    <input type="hidden" name="payment_id" value="<?= $detailPay['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger w-100"
                        data-confirm="Yakin ingin menolak pembayaran ini?">
                        <i class="bi bi-x-circle me-2"></i>Tolak Pembayaran
                    </button>
                </form>

            </div>
            <?php elseif ($detailPay['status_bayar'] === 'lunas'): ?> <!-- Jika sudah lunas -->
            <div class="alert alert-success small mb-0">
                <i class="bi bi-check-circle-fill me-2"></i>Pembayaran ini sudah dikonfirmasi LUNAS.
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; // Memanggil footer admin ?>