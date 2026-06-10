<?php
$pageTitle = 'Kelola Reservasi'; // Judul halaman admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php'; // Memuat header admin

// Proses update status reservasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf(); // Validasi CSRF token
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $id     = (int)$_POST['reservation_id']; // ID reservasi
        $status = $_POST['status'] ?? ''; // Status baru
        $catatan= trim($_POST['catatan_admin'] ?? ''); // Catatan admin
        $valid  = ['menunggu','reserved','in_progress','selesai','dibatalkan']; // Status yang diperbolehkan

        if (in_array($status, $valid) && $id > 0) {
            $stmt = $pdo->prepare("UPDATE reservations SET status=?, catatan_admin=?, updated_at=NOW() WHERE id=?"); // Update data reservasi
            $stmt->execute([$status, $catatan ?: null, $id]);
        }
        redirect('src/pages/admin/reservasi.php'); // Kembali ke halaman reservasi
    }
}

// Mengambil filter dari URL
$filterStatus = $_GET['status'] ?? '';
$filterTgl    = $_GET['tgl'] ?? '';
$search       = trim($_GET['q'] ?? '');
$selectedId   = (int)($_GET['id'] ?? 0); // ID reservasi yang dipilih

// Menyusun query filter
$where  = "WHERE 1=1";
$params = [];
if ($filterStatus) { $where .= " AND r.status = ?"; $params[] = $filterStatus; } // Filter status
if ($filterTgl)    { $where .= " AND r.tanggal_servis = ?"; $params[] = $filterTgl; } // Filter tanggal
if ($search)       { $where .= " AND (c.nama LIKE ? OR c.plat_nomor LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; } // Pencarian customer atau plat

// Mengambil daftar reservasi
$stmt = $pdo->prepare("
    SELECT r.*, c.nama AS customer_nama, c.no_telp, c.plat_nomor, c.merek_kendaraan, c.jenis_kendaraan,
           GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list,
           p.status_bayar
    FROM reservations r
    JOIN customers c ON c.id = r.customer_id
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    LEFT JOIN payments p ON p.reservation_id = r.id
    $where
    GROUP BY r.id
    ORDER BY FIELD(r.status,'in_progress','reserved','menunggu','selesai','dibatalkan'), r.tanggal_servis ASC
");
$stmt->execute($params);
$reservasiList = $stmt->fetchAll(); // Menyimpan seluruh data reservasi

// Mengambil detail reservasi yang dipilih
$detailRes = null;
$detailSvc = [];
if ($selectedId) {
    $ds = $pdo->prepare("SELECT r.*, c.nama AS customer_nama, c.no_telp, c.plat_nomor, c.merek_kendaraan, c.jenis_kendaraan
        FROM reservations r JOIN customers c ON c.id=r.customer_id WHERE r.id=?");
    $ds->execute([$selectedId]);
    $detailRes = $ds->fetch();

    if ($detailRes) {
        $dsvc = $pdo->prepare("SELECT rs.*, s.nama_layanan FROM reservation_services rs JOIN services s ON s.id=rs.service_id WHERE rs.reservation_id=?");
        $dsvc->execute([$selectedId]);
        $detailSvc = $dsvc->fetchAll(); // Daftar layanan pada reservasi
    }
}
?>

<div class="page-header">
    <h4><i class="bi bi-calendar-check me-2"></i>Kelola Reservasi</h4>
</div>

<!-- Form filter reservasi -->
<div class="form-card mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Cari Customer / Plat</label>
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama atau plat nomor...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <?php 
                $statusOptions = [
                    'menunggu' => 'Menunggu',
                    'reserved' => 'Dikonfirmasi',
                    'in_progress' => 'Sedang Diproses',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan'
                ];
                foreach ($statusOptions as $val => $label): 
                ?>
                    <option value="<?= $val ?>" <?= $filterStatus===$val?'selected':'' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Tanggal</label>
            <input type="date" name="tgl" value="<?= e($filterTgl) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-primary btn-sm px-3">Cari</button> <!-- Tombol filter -->
            <a href="<?= url('src/pages/admin/reservasi.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a> <!-- Reset filter -->
        </div>
    </form>
</div>

<div class="row g-4">

    <!-- Tabel daftar reservasi -->
    <div class="col-lg-<?= $detailRes ? '7' : '12' ?>">
        <div class="admin-table">
            <div class="p-3 border-bottom">
                <span class="fw-semibold"><?= count($reservasiList) ?> reservasi ditemukan</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead><tr>
                        <th>#</th><th>Customer</th><th>Kendaraan</th><th>Layanan</th>
                        <th>Jadwal</th><th>Total</th><th>Status</th><th>Bayar</th><th></th>
                    </tr></thead>
                    <tbody>
                    <?php if (empty($reservasiList)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data</td></tr>
                    <?php endif; ?>

                    <?php foreach ($reservasiList as $r): ?>
                    <tr class="<?= $r['id']==$selectedId ? 'table-primary' : '' ?>"> <!-- Highlight data terpilih -->
                        <td class="text-muted small"><?= $r['id'] ?></td>
                        <td>
                            <div class="fw-semibold small"><?= e($r['customer_nama']) ?></div>
                            <div class="text-muted" style="font-size:11px"><?= e($r['no_telp']) ?></div>
                        </td>
                        <td class="small"><?= e($r['plat_nomor']) ?><br><span class="text-muted" style="font-size:11px"><?= e($r['merek_kendaraan']??'-') ?></span></td>
                        <td class="small"><?= e(substr($r['layanan_list']??'-',0,30)) ?></td>
                        <td class="small">
                            <?= tglIndo($r['tanggal_servis']) ?><br>
                            <span class="text-muted"><?= substr($r['jam_servis'],0,5) ?></span>
                        </td>
                        <td class="small"><?= rupiah($r['total_estimasi']) ?></td>
                        <td><?= statusBadge($r['status']) ?></td> <!-- Badge status reservasi -->
                        <td><?= $r['status_bayar'] ? statusBadge($r['status_bayar']) : '<span class="text-muted small">-</span>' ?></td> <!-- Badge status pembayaran -->
                        <td>
                            <a href="?id=<?= $r['id'] ?>&<?= http_build_query(['status'=>$filterStatus,'tgl'=>$filterTgl,'q'=>$search]) ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil-square"></i> <!-- Buka detail reservasi -->
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

       <!-- Panel detail dan edit reservasi -->
    <?php if ($detailRes): ?>
    <div class="col-lg-5">
        <div class="form-card sticky-top" style="top:80px">

            <!-- Header panel detail -->
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0">Edit Reservasi #<?= $detailRes['id'] ?></h6>
                <a href="<?= url('src/pages/admin/reservasi.php') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x"></i>
                </a>
            </div>

            <!-- Informasi reservasi -->
            <table class="table table-sm table-borderless small mb-3">
                <tr><td class="text-muted">Customer</td><td class="fw-semibold"><?= e($detailRes['customer_nama']) ?></td></tr>
                <tr><td class="text-muted">No. Telp</td><td><?= e($detailRes['no_telp']) ?></td></tr>
                <tr><td class="text-muted">Kendaraan</td><td><?= e($detailRes['plat_nomor']) ?> · <?= e($detailRes['merek_kendaraan']??'-') ?></td></tr>
                <tr><td class="text-muted">Jadwal</td><td><?= tglIndo($detailRes['tanggal_servis']) ?> <?= substr($detailRes['jam_servis'],0,5) ?></td></tr>

                <!-- Tampilkan keluhan jika ada -->
                <?php if ($detailRes['keluhan']): ?>
                <tr><td class="text-muted">Keluhan</td><td><?= e($detailRes['keluhan']) ?></td></tr>
                <?php endif; ?>
            </table>

            <!-- Daftar layanan yang dipilih customer -->
            <div class="mb-3">
                <div class="small fw-semibold text-muted mb-2">LAYANAN DIPILIH</div>

                <?php foreach ($detailSvc as $sv): ?>
                <div class="d-flex justify-content-between small border-bottom py-1">
                    <span><?= e($sv['nama_layanan']) ?></span>
                    <span class="text-muted"><?= rupiah($sv['harga_aktual']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Form update status reservasi -->
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="reservation_id" value="<?= $detailRes['id'] ?>">

                <!-- Pilihan status reservasi -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ubah Status</label>
                    <select name="status" class="form-select">
                        <?php 
                        $statusOptions = [
                            'menunggu' => 'Menunggu',
                            'reserved' => 'Dikonfirmasi',
                            'in_progress' => 'Sedang Diproses',
                            'selesai' => 'Selesai',
                            'dibatalkan' => 'Dibatalkan'
                        ];
                        foreach ($statusOptions as $val => $label): 
                        ?>
                        <option value="<?= $val ?>" <?= $detailRes['status']===$val?'selected':'' ?>>
                            <?= $label ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Catatan admin untuk customer -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Admin</label>
                    <textarea name="catatan_admin" rows="3" class="form-control" placeholder="Catatan untuk customer..."><?= e($detailRes['catatan_admin'] ?? '') ?></textarea>
                </div>

                <!-- Tombol simpan perubahan -->
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-save me-1"></i>Simpan Perubahan
                </button>
            </form>

            <?php
            // Mengambil data pembayaran terbaru untuk reservasi ini
            $pay = $pdo->prepare("SELECT * FROM payments WHERE reservation_id=? ORDER BY id DESC LIMIT 1");
            $pay->execute([$detailRes['id']]);
            $payData = $pay->fetch();

            // Menampilkan informasi pembayaran jika tersedia
            if ($payData): ?>
            <hr>

            <!-- Informasi pembayaran -->
            <div class="small">
                <div class="fw-semibold mb-2">Info Pembayaran</div>

                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Status</span>
                    <?= statusBadge($payData['status_bayar']) ?>
                </div>

                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Metode</span>
                    <span><?= e(ucfirst(str_replace('_',' ',$payData['metode']))) ?></span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Total</span>
                    <span class="fw-bold"><?= rupiah($payData['total_bayar']) ?></span>
                </div>

                <!-- Tombol melihat bukti pembayaran -->
                <?php if ($payData['bukti_bayar']): ?>
                    <a href="<?= e($payData['bukti_bayar']) ?>" target="_blank" class="btn btn-sm btn-outline-success w-100 mb-2">
                        <i class="bi bi-image me-1"></i>Lihat Bukti Bayar
                    </a>
                <?php endif; ?>

                <!-- Tombol menuju halaman verifikasi pembayaran -->
                <a href="<?= url('src/pages/admin/pembayaran.php?id=' . $payData['id']) ?>" class="btn btn-sm btn-success w-100">
                    <i class="bi bi-credit-card me-1"></i>Kelola Pembayaran
                </a>
            </div>
            <?php endif; ?>

        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; // Memuat footer admin ?>
