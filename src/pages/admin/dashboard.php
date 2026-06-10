<?php
// Menentukan judul halaman dashboard admin
$pageTitle = 'Dashboard Admin';
// Memanggil file header admin
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';
// Membuat array statistik utama dashboard
$stats = [
    // Menghitung jumlah seluruh customer
    'total_customer'  => $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn(),
    // Menghitung jumlah reservasi yang dibuat hari ini
    'reservasi_hari'  => $pdo->query("SELECT COUNT(*) FROM reservations WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
    // Menghitung jumlah antrian servis yang masih aktif
    'antrian_aktif'   => $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('menunggu','reserved','in_progress')")->fetchColumn(),
    // Menghitung jumlah servis selesai bulan ini
    'selesai_bulan'   => $pdo->query("SELECT COUNT(*) FROM reservations WHERE status='selesai' AND MONTH(updated_at)=MONTH(CURDATE()) AND YEAR(updated_at)=YEAR(CURDATE())")->fetchColumn(),
    // Menghitung total pendapatan bulan ini
    'pendapatan_bulan'=> $pdo->query("SELECT COALESCE(SUM(total_bayar),0) FROM payments WHERE status_bayar='lunas' AND MONTH(paid_at)=MONTH(CURDATE()) AND YEAR(paid_at)=YEAR(CURDATE())")->fetchColumn(),
    // Menghitung jumlah pesan customer service yang belum dibaca
    'pesan_baru'      => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='belum_dibaca'")->fetchColumn(),
    // Menghitung jumlah pembayaran yang menunggu konfirmasi admin
    'bayar_konfirm'   => $pdo->query("SELECT COUNT(*) FROM payments WHERE status_bayar='menunggu_konfirmasi'")->fetchColumn(),
];
// Mengambil data reservasi aktif terbaru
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
// Mengambil data pembayaran yang menunggu konfirmasi
$bayarPending = $pdo->query("
    SELECT p.*, r.tanggal_servis, c.nama AS customer_nama
    FROM payments p
    JOIN reservations r ON r.id = p.reservation_id
    JOIN customers c ON c.id = r.customer_id
    WHERE p.status_bayar = 'menunggu_konfirmasi'
    ORDER BY p.created_at DESC
    LIMIT 5
")->fetchAll();
// Mengambil data pendapatan 7 hari terakhir
$chartData = $pdo->query("
    SELECT DATE(paid_at) AS tgl, SUM(total_bayar) AS total
    FROM payments
    WHERE status_bayar = 'lunas' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(paid_at)
    ORDER BY tgl ASC
")->fetchAll();
?>
<!-- Container kartu statistik -->
<div class="row g-3 mb-4">
    <?php
    // Daftar kartu statistik yang akan ditampilkan
    $cards = [
        ['Total Customer', $stats['total_customer'], false],
        ['Booking Hari Ini', $stats['reservasi_hari'], false],
        ['Antrian Aktif', $stats['antrian_aktif'], false],
        ['Selesai Bulan Ini', $stats['selesai_bulan'], false],
        ['Pendapatan Bulan Ini', rupiah($stats['pendapatan_bulan']), true],
        ['Pesan CS Baru', $stats['pesan_baru'], false],
    ];
    // Melakukan perulangan setiap kartu statistik
    foreach ($cards as [$lbl, $val, $isSmall]):
    ?>
    <!-- Kolom kartu statistik -->
    <div class="col-12">
        <!-- Card statistik -->
        <div class="stat-card stat-card-list">
            <div>
                <!-- Menampilkan nilai statistik -->
                <div class="num<?= $isSmall ? ' small' : '' ?>"><?= $val ?></div>
                <!-- Menampilkan label statistik -->
                <div class="label"><?= $lbl ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<!-- Container utama dashboard -->
<div class="row g-4">
<!-- Kolom antrian aktif -->
<div class="col-lg-7">
<!-- Card antrian aktif -->
<div class="admin-table">
<!-- Header card antrian -->
<div class="p-3 border-bottom d-flex align-items-center justify-content-between">
<!-- Judul card -->
<h6 class="mb-0 fw-bold"><i class="bi bi-activity me-2 text-warning"></i>Antrian Aktif</h6>
<!-- Tombol menuju halaman reservasi -->
<a href="<?= url('src/pages/admin/reservasi.php') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
</div>
<!-- Mengecek apakah data reservasi aktif kosong -->
<?php if (empty($resAktif)): ?>
<!-- Pesan jika tidak ada antrian -->
<div class="p-4 text-center text-muted small">Tidak ada antrian aktif</div>
<?php else: ?>
<!-- Membuat tabel responsive -->
<div class="table-responsive">
<!-- Tabel data antrian -->
<table class="table table-hover mb-0">
<!-- Header tabel -->
<thead><tr>
<th>#</th><th>Customer</th><th>Layanan</th><th>Jadwal</th><th>Status</th><th></th>
</tr></thead>
<!-- Isi tabel -->
<tbody>
<!-- Perulangan data reservasi -->
<?php foreach ($resAktif as $r): ?>
<tr>
<!-- Menampilkan ID reservasi -->
<td class="text-muted small"><?= $r['id'] ?></td>
<!-- Menampilkan data customer -->
<td>
<div class="fw-semibold small"><?= e($r['customer_nama']) ?></div>
<div class="text-muted" style="font-size:11px"><?= e($r['plat_nomor']) ?> · <?= e($r['merek_kendaraan'] ?? '-') ?></div>
</td>
<!-- Menampilkan layanan -->
<td class="small"><?= e(substr($r['layanan_list'] ?? '-', 0, 35)) ?></td>
<!-- Menampilkan jadwal servis -->
<td class="small">
<?= tglIndo($r['tanggal_servis']) ?><br>
<span class="text-muted"><?= substr($r['jam_servis'],0,5) ?></span>
</td>
<!-- Menampilkan badge status -->
<td><?= statusBadge($r['status']) ?></td>
<!-- Tombol edit reservasi -->
<td>
<a href="<?= url('src/pages/admin/reservasi.php?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-secondary">
<i class="bi bi-pencil"></i>
</a>
</td>
</tr>
<?php endforeach; ?>
<!-- PEMBAYARAN PENDING + QUICK ACTIONS --> <!-- Komentar: Bagian pembayaran pending dan aksi cepat -->
<div class="col-lg-5"> <!-- Komentar: Kolom kanan ukuran 5 grid Bootstrap -->
<?php if (!empty($bayarPending)): ?> <!-- Komentar: Cek apakah ada pembayaran menunggu konfirmasi -->
<div class="admin-table mb-4"> <!-- Komentar: Card tabel pembayaran pending -->
<div class="p-3 border-bottom d-flex align-items-center justify-content-between"> <!-- Komentar: Header card -->
<h6 class="mb-0 fw-bold"><i class="bi bi-credit-card me-2 text-success"></i>Konfirmasi Bayar</h6> <!-- Komentar: Judul card -->
<a href="<?= url('src/pages/admin/pembayaran.php') ?>" class="btn btn-sm btn-outline-success">Lihat Semua</a> <!-- Komentar: Tombol menuju halaman pembayaran -->
</div> <!-- Komentar: Akhir header card -->
<div class="p-0"> <!-- Komentar: Isi daftar pembayaran -->
<?php foreach ($bayarPending as $bp): ?> <!-- Komentar: Loop setiap pembayaran pending -->
<div class="d-flex align-items-center gap-2 p-3 border-bottom"> <!-- Komentar: Baris data pembayaran -->
<div class="flex-grow-1"> <!-- Komentar: Area informasi pembayaran -->
<div class="fw-semibold small"><?= e($bp['customer_nama']) ?></div> <!-- Komentar: Nama customer -->
<div class="text-muted" style="font-size:11px"> <!-- Komentar: Detail metode pembayaran -->
<?= e(ucfirst(str_replace('_',' ',$bp['metode']))) ?> · <?= e($bp['nama_provider'] ?? '') ?> <!-- Komentar: Menampilkan metode dan provider pembayaran -->
</div> <!-- Komentar: Akhir detail metode -->
<div class="price-tag small"><?= rupiah($bp['total_bayar']) ?></div> <!-- Komentar: Total pembayaran -->
</div> <!-- Komentar: Akhir area informasi -->
<a href="<?= url('src/pages/admin/pembayaran.php?id=' . $bp['id']) ?>" class="btn btn-sm btn-success"> <!-- Komentar: Tombol konfirmasi pembayaran -->
Konfirmasi <!-- Komentar: Teks tombol -->
</a> <!-- Komentar: Akhir tombol konfirmasi -->
</div> <!-- Komentar: Akhir baris pembayaran -->
<?php endforeach; ?> <!-- Komentar: Akhir loop pembayaran pending -->
</div> <!-- Komentar: Akhir isi pembayaran -->
</div> <!-- Komentar: Akhir card pembayaran -->
<?php endif; ?> <!-- Komentar: Akhir pengecekan pembayaran pending -->

<!-- QUICK ACTIONS --> <!-- Komentar: Bagian aksi cepat admin -->
<div class="form-card"> <!-- Komentar: Card aksi cepat -->
<h6 class="fw-bold mb-3"><i class="bi bi-lightning-charge me-2 text-warning"></i>Aksi Cepat</h6> <!-- Komentar: Judul aksi cepat -->
<div class="d-grid gap-2"> <!-- Komentar: Grid tombol aksi cepat -->
<a href="<?= url('src/pages/admin/reservasi.php') ?>" class="btn btn-outline-primary text-start btn-sm"> <!-- Komentar: Tombol kelola reservasi -->
<i class="bi bi-calendar-check me-2"></i>Kelola Semua Reservasi <!-- Komentar: Ikon dan teks tombol -->
</a> <!-- Komentar: Akhir tombol reservasi -->
<a href="<?= url('src/pages/admin/layanan.php?action=tambah') ?>" class="btn btn-outline-warning text-start btn-sm"> <!-- Komentar: Tombol tambah layanan -->
<i class="bi bi-plus-circle me-2"></i>Tambah Layanan Baru <!-- Komentar: Ikon dan teks tombol -->
</a> <!-- Komentar: Akhir tombol layanan -->
<a href="<?= url('src/pages/admin/sparepart.php?action=tambah') ?>" class="btn btn-outline-warning text-start btn-sm"> <!-- Komentar: Tombol tambah sparepart -->
<i class="bi bi-plus-circle me-2"></i>Tambah Spare Part <!-- Komentar: Ikon dan teks tombol -->
</a> <!-- Komentar: Akhir tombol sparepart -->
<a href="<?= url('src/pages/admin/pesan.php') ?>" class="btn btn-outline-danger text-start btn-sm"> <!-- Komentar: Tombol menuju pesan customer service -->
<i class="bi bi-chat-dots me-2"></i>Balas Pesan CS <!-- Komentar: Ikon dan teks tombol -->
<?php if ($stats['pesan_baru'] > 0): ?> <!-- Komentar: Jika ada pesan baru -->
<span class="badge bg-danger ms-1"><?= $stats['pesan_baru'] ?></span> <!-- Komentar: Badge jumlah pesan baru -->
<?php endif; ?> <!-- Komentar: Akhir pengecekan pesan baru -->
</a> <!-- Komentar: Akhir tombol pesan -->
</div> <!-- Komentar: Akhir grid aksi cepat -->
</div> <!-- Komentar: Akhir card aksi cepat -->
</div> <!-- Komentar: Akhir kolom kanan -->
</div> <!-- Komentar: Akhir row utama -->
<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?> <!-- Komentar: Memanggil footer admin -->
