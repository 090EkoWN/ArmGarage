<?php
// Mengatur judul halaman
$pageTitle = 'Kelola Customer';
// Memanggil header admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';
// Jika form dikirim menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Memverifikasi CSRF Token
    verifyCsrf();
    // Mengambil aksi dari form
    $action = $_POST['action'] ?? '';
    // Mengambil ID customer
    $id = (int)$_POST['id'];
    // Jika aksi toggle status aktif
    if ($action === 'toggle_active') {
        // Mengambil status customer saat ini
        $cur = $pdo->prepare("SELECT is_active FROM customers WHERE id=?");
        // Menjalankan query
        $cur->execute([$id]);
        // Mengambil nilai status aktif
        $now = $cur->fetchColumn();
        // Mengubah status aktif customer
        $pdo->prepare("UPDATE customers SET is_active=? WHERE id=?")->execute([$now ? 0 : 1, $id]);
        // Menampilkan pesan sukses
        setFlash('success', 'Status customer berhasil diperbarui.');
    }
    // Kembali ke halaman customer
    redirect('src/pages/admin/customers.php');
}
// Mengambil keyword pencarian
$search = trim($_GET['q'] ?? '');
// Mengambil filter status
$filter = $_GET['filter'] ?? '';
// Query dasar
$where = "WHERE 1=1";
// Menampung parameter query
$params = [];
// Jika ada pencarian
if ($search) {
    // Filter berdasarkan nama, email, atau plat nomor
    $where .= " AND (c.nama LIKE ? OR c.email LIKE ? OR c.plat_nomor LIKE ?)";
    // Menambahkan parameter pencarian
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
// Jika filter aktif
if ($filter === 'aktif') {
    // Menampilkan customer aktif
    $where .= " AND c.is_active=1";
}
// Jika filter nonaktif
if ($filter === 'nonaktif') {
    // Menampilkan customer nonaktif
    $where .= " AND c.is_active=0";
}
// Menyiapkan query customer
$stmt = $pdo->prepare("
    SELECT c.*,
           COUNT(r.id) AS total_reservasi,
           SUM(CASE WHEN r.status='selesai' THEN 1 ELSE 0 END) AS total_selesai,
           MAX(r.created_at) AS last_booking
    FROM customers c
    LEFT JOIN reservations r ON r.customer_id = c.id
    $where
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
// Menjalankan query
$stmt->execute($params);
// Mengambil seluruh data customer
$customers = $stmt->fetchAll();
?>
<div class="page-header">
    <!-- Judul halaman -->
    <h4><i class="bi bi-people me-2"></i>Kelola Customer</h4>
    <!-- Menampilkan jumlah customer -->
    <span class="badge bg-primary fs-6"><?= count($customers) ?> customer</span>
</div>
<!-- FILTER & SEARCH -->
<div class="form-card mb-4">
    <!-- Form pencarian dan filter -->
    <form method="GET" class="row g-2 align-items-end">
        <!-- Input pencarian -->
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Cari</label>
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Nama, email, atau plat nomor...">
        </div>
        <!-- Filter status customer -->
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Status</label>
            <select name="filter" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="aktif" <?= $filter==='aktif'?'selected':'' ?>>Aktif</option>
                <option value="nonaktif" <?= $filter==='nonaktif'?'selected':'' ?>>Nonaktif</option>
            </select>
        </div>
        <!-- Tombol cari dan reset -->
        <div class="col-md-auto d-flex gap-2">
            <button class="btn btn-primary btn-sm px-3">
                <i class="bi bi-search me-1"></i>Cari
            </button>
            <a href="<?= url('src/pages/admin/customers.php') ?>" class="btn btn-outline-secondary btn-sm">
                Reset
            </a>
        </div>
    </form>
</div>
<!-- TABEL CUSTOMER -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <!-- Header tabel -->
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Kontak</th>
                    <th>Kendaraan</th>
                    <th>Booking</th>
                    <th>Selesai</th>
                    <th>Terakhir Booking</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <!-- Jika data customer kosong -->
            <?php if (empty($customers)): ?>
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        Tidak ada data
                    </td>
                </tr>
            <?php endif; ?>
            <!-- Perulangan seluruh customer -->
            <?php foreach ($customers as $c): ?>
            <tr>
                <!-- ID customer -->
                <td class="small text-muted"><?= $c['id'] ?></td>
                <!-- Informasi customer -->
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <!-- Avatar huruf pertama nama -->
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;font-size:13px;flex-shrink:0">
                            <?= strtoupper(substr($c['nama'],0,1)) ?>
                        </div>
                        <!-- Nama dan email customer -->
                        <div>
                            <div class="fw-semibold small"><?= e($c['nama']) ?></div>
                            <div class="text-muted" style="font-size:11px"><?= e($c['email']) ?></div>
                        </div>
                    </div>
                </td>
                <!-- Nomor telepon customer -->
                <td class="small"><?= e($c['no_telp']) ?></td>
                <!-- Data kendaraan -->
                <td class="small">
                    <div class="fw-semibold"><?= e($c['plat_nomor']) ?></div>
                    <div class="text-muted" style="font-size:11px">
                        <?= ucfirst($c['jenis_kendaraan']) ?> · <?= e($c['merek_kendaraan']??'-') ?>
                    </div>
                </td>
                <!-- Total reservasi -->
                <td class="text-center">
                    <span class="badge bg-primary bg-opacity-10 text-primary">
                        <?= $c['total_reservasi'] ?>
                    </span>
                </td>
                <!-- Total servis selesai -->
                <td class="text-center">
                    <span class="badge bg-success bg-opacity-10 text-success">
                        <?= $c['total_selesai'] ?>
                    </span>
                </td>
                <!-- Tanggal booking terakhir -->
                <td class="small text-muted">
                    <?= $c['last_booking'] ? tglIndo($c['last_booking']) : '-' ?>
                </td>
                <!-- Status customer -->
                <td>
                    <?= $c['is_active']
                        ? '<span class="badge bg-success">Aktif</span>'
                        : '<span class="badge bg-secondary">Nonaktif</span>' ?>
                </td>
                                <!-- Kolom aksi -->
                <td>
                    <div class="d-flex gap-1">
                        <!-- Tombol melihat reservasi customer -->
                        <a href="<?= url('src/pages/admin/reservasi.php?q=' . urlencode($c['plat_nomor'])) ?>"
                           class="btn btn-sm btn-outline-primary"
                           title="Lihat Reservasi">
                            <i class="bi bi-calendar-check"></i>
                        </a>
                        <!-- Form ubah status aktif/nonaktif -->
                        <form method="POST" class="d-inline">
                            <!-- CSRF Token -->
                            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                            <!-- Aksi yang akan dijalankan -->
                            <input type="hidden" name="action" value="toggle_active">
                            <!-- ID customer -->
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <!-- Tombol ubah status -->
                            <button type="submit"
                                class="btn btn-sm <?= $c['is_active']?'btn-outline-warning':'btn-outline-success' ?>"
                                title="<?= $c['is_active']?'Nonaktifkan':'Aktifkan' ?>"
                                data-confirm="<?= $c['is_active']?'Nonaktifkan customer ini?':'Aktifkan kembali customer ini?' ?>">
                                <!-- Icon sesuai status -->
                                <i class="bi bi-<?= $c['is_active']?'person-dash':'person-check' ?>"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <!-- Akhir perulangan customer -->
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<!-- Memanggil footer admin -->
<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
