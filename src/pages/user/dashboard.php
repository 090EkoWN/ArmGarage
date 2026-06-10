```php
<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php'; // Memanggil konfigurasi database
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php'; // Memanggil fungsi helper
requireLogin(); // Memastikan user sudah login

$pdo      = getDB(); // Membuat koneksi database
$custId   = currentCustomer()['id']; // Mengambil ID customer yang login
$customer = $pdo->prepare("SELECT * FROM customers WHERE id = ?"); // Query data customer
$customer->execute([$custId]); // Menjalankan query
$cust = $customer->fetch(); // Mengambil data customer

// Statistik dashboard
$totalReservasi = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id = ?"); // Menghitung total reservasi
$totalReservasi->execute([$custId]); // Menjalankan query
$totalRes = $totalReservasi->fetchColumn(); // Menyimpan total reservasi

$aktifRes = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id = ? AND status IN ('menunggu','reserved','in_progress')"); // Menghitung reservasi aktif
$aktifRes->execute([$custId]); // Menjalankan query
$aktif = $aktifRes->fetchColumn(); // Menyimpan jumlah reservasi aktif

$selesaiRes = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE customer_id = ? AND status = 'selesai'"); // Menghitung reservasi selesai
$selesaiRes->execute([$custId]); // Menjalankan query
$selesai = $selesaiRes->fetchColumn(); // Menyimpan jumlah reservasi selesai

// Mengambil reservasi aktif terbaru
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
$stmtAktif->execute([$custId]); // Menjalankan query reservasi aktif
$reservasiAktif = $stmtAktif->fetchAll(); // Menyimpan hasil ke array

// Mengambil riwayat reservasi terbaru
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
$stmtHistory->execute([$custId]); // Menjalankan query riwayat
$riwayat = $stmtHistory->fetchAll(); // Menyimpan data riwayat

$pageTitle = 'Dashboard'; // Judul halaman
require_once dirname(__DIR__, 3) . '/src/includes/header.php'; // Memanggil header
?>
```
```php
?>

<div class="container py-4"> <!-- Container utama dashboard -->

    <!-- WELCOME -->
    <div class="row mb-4"> <!-- Baris banner sambutan -->
        <div class="col">
            <div class="card border-0 shadow-sm p-4" style="background:linear-gradient(135deg,#1a1a2e,#0f3460);color:#fff;border-radius:14px"> <!-- Kartu welcome -->
                <div class="d-flex align-items-center gap-3">

                    <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center fw-bold text-dark"
                         style="width:52px;height:52px;font-size:1.3rem">
                        <?= strtoupper(substr($cust['nama'], 0, 1)) ?> <!-- Menampilkan huruf pertama nama customer -->
                    </div>

                    <div>
                        <h5 class="mb-0 fw-bold">Halo, <?= e($cust['nama']) ?>!</h5> <!-- Nama customer -->
                        <p class="mb-0 text-white-50 small">
                            <?= e('🏍️') ?> <?= e($cust['merek_kendaraan'] ?? '-') ?> · <?= e($cust['plat_nomor']) ?> <!-- Informasi motor -->
                        </p>
                    </div>

                    <div class="ms-auto">
                        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning fw-semibold">
                            <i class="bi bi-calendar-plus me-1"></i>Booking Servis <!-- Tombol booking -->
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-sm-4">
            <div class="dash-card2 text-center">
                <div class="metric text-primary"><?= $totalRes ?></div> <!-- Total reservasi -->
                <div class="label">Total Reservasi</div>
            </div>
        </div>

        <div class="col-sm-4">
            <div class="dash-card2 text-center">
                <div class="metric text-warning"><?= $aktif ?></div> <!-- Reservasi aktif -->
                <div class="label">Sedang Berjalan</div>
            </div>
        </div>

        <div class="col-sm-4">
            <div class="dash-card2 text-center">
                <div class="metric text-success"><?= $selesai ?></div> <!-- Reservasi selesai -->
                <div class="label">Selesai</div>
            </div>
        </div>

    </div>

    <div class="row g-4"> <!-- Area konten utama dashboard -->

        <!-- RESERVASI AKTIF -->
        <div class="col-lg-7">
            <div class="dash-card">

                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-activity text-warning me-2"></i>Reservasi Aktif
                    </h6>
                    <a href="<?= url('src/pages/user/status.php') ?>" class="small text-primary">
                        Lihat Status
                    </a>
                </div>

                <?php if (empty($reservasiAktif)): ?> <!-- Jika tidak ada reservasi aktif -->

                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-calendar2-x d-block fs-1 mb-2"></i>
                        <p class="small">Tidak ada reservasi aktif</p>

                        <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-sm">
                            <i class="bi bi-plus-circle me-1"></i>Booking Sekarang
                        </a>
                    </div>

                <?php else: ?> <!-- Jika ada reservasi aktif -->

                    <?php foreach ($reservasiAktif as $res): ?> <!-- Loop semua reservasi aktif -->

                    <div class="d-flex gap-3 align-items-start p-3 rounded-3 mb-2" style="background:#f8f9fa">

                        <div class="flex-grow-1">

                            <div class="d-flex align-items-center gap-2 mb-1">
                                <?= statusBadge($res['status']) ?> <!-- Badge status -->
                                <span class="text-muted small">#<?= $res['id'] ?></span> <!-- ID reservasi -->
                            </div>

                            <div class="fw-semibold small">
                                <?= e($res['layanan_list'] ?? 'Layanan belum dipilih') ?> <!-- Daftar layanan -->
                            </div>

                            <div class="text-muted small mt-1">
                                <i class="bi bi-calendar3 me-1"></i><?= tglIndo($res['tanggal_servis']) ?> <!-- Tanggal -->
                                &nbsp;·&nbsp;
                                <i class="bi bi-clock me-1"></i><?= substr($res['jam_servis'],0,5) ?> <!-- Jam -->
                            </div>

                        </div>

                        <a href="<?= url('src/pages/user/status.php?id=' . $res['id']) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i> <!-- Detail reservasi -->
                        </a>

                    </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
        </div>
```
```php
        <!-- INFO KENDARAAN + QUICK LINKS -->
        <div class="col-lg-5">

            <div class="dash-card mb-3"> <!-- Kartu informasi kendaraan -->
                <h6 class="fw-bold mb-3">
                    <i class="bi bi-car-front text-primary me-2"></i>Data Motor
                </h6>

                <table class="table table-sm table-borderless mb-0 small">
                    <tr>
                        <td class="text-muted">Plat Nomor</td>
                        <td class="fw-semibold"><?= e($cust['plat_nomor']) ?></td> <!-- Plat nomor kendaraan -->
                    </tr>
                    <tr>
                        <td class="text-muted">Jenis</td>
                        <td><?= ucfirst($cust['jenis_kendaraan'] ?? 'Motor') ?></td> <!-- Jenis kendaraan -->
                    </tr>
                    <tr>
                        <td class="text-muted">Merek/Tipe</td>
                        <td><?= e($cust['merek_kendaraan'] ?? '-') ?></td> <!-- Merek kendaraan -->
                    </tr>
                    <tr>
                        <td class="text-muted">Tahun</td>
                        <td><?= $cust['tahun_kendaraan'] ?? '-' ?></td> <!-- Tahun kendaraan -->
                    </tr>
                    <tr>
                        <td class="text-muted">No. Telp</td>
                        <td><?= e($cust['no_telp']) ?></td> <!-- Nomor telepon -->
                    </tr>
                </table>

                <a href="<?= url('src/pages/user/profil.php') ?>" class="btn btn-outline-secondary btn-sm mt-2 w-100">
                    <i class="bi bi-pencil me-1"></i>Edit Profil <!-- Tombol edit profil -->
                </a>
            </div>

            <div class="dash-card"> <!-- Kartu menu cepat -->

                <h6 class="fw-bold mb-3">
                    <i class="bi bi-lightning text-warning me-2"></i>Menu Cepat
                </h6>

                <div class="d-grid gap-2">

                    <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-sm text-start">
                        <i class="bi bi-calendar-plus me-2"></i>Booking Servis Baru <!-- Menu booking -->
                    </a>

                    <a href="<?= url('src/pages/user/status.php') ?>" class="btn btn-outline-primary btn-sm text-start">
                        <i class="bi bi-activity me-2"></i>Pantau Status Servis <!-- Menu status -->
                    </a>

                    <a href="<?= url('src/pages/user/pembayaran.php') ?>" class="btn btn-outline-success btn-sm text-start">
                        <i class="bi bi-qr-code me-2"></i>Pembayaran / QRIS <!-- Menu pembayaran -->
                    </a>

                    <a href="<?= url('src/pages/user/history.php') ?>" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="bi bi-clock-history me-2"></i>Riwayat Servis <!-- Menu riwayat -->
                    </a>

                    <a href="<?= url('public/kontak.php') ?>" class="btn btn-outline-secondary btn-sm text-start">
                        <i class="bi bi-chat-dots me-2"></i>Customer Service <!-- Menu kontak -->
                    </a>

                </div>

            </div>

        </div> <!-- End kolom kanan -->

    </div> <!-- End row utama -->

    <!-- RIWAYAT TERAKHIR -->
    <?php if (!empty($riwayat)): ?> <!-- Tampilkan jika ada riwayat -->

    <div class="dash-card mt-4">

        <div class="d-flex align-items-center justify-content-between mb-3">

            <h6 class="fw-bold mb-0">
                <i class="bi bi-clock-history text-secondary me-2"></i>Riwayat Terbaru
            </h6>

            <a href="<?= url('src/pages/user/history.php') ?>" class="small text-primary">
                Lihat Semua
            </a>

        </div>

        <div class="table-responsive"> <!-- Tabel responsif -->

            <table class="table table-sm align-middle mb-0">

                <thead>
                    <tr class="table-light">
                        <th>ID</th>
                        <th>Layanan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Bayar</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($riwayat as $r): ?> <!-- Loop data riwayat -->

                <tr>

                    <td class="text-muted small">
                        #<?= $r['id'] ?> <!-- Nomor reservasi -->
                    </td>

                    <td class="small">
                        <?= e(substr($r['layanan_list'] ?? '-', 0, 40)) ?> <!-- Nama layanan -->
                    </td>

                    <td class="small">
                        <?= tglIndo($r['tanggal_servis']) ?> <!-- Tanggal servis -->
                    </td>

                    <td>
                        <?= statusBadge($r['status']) ?> <!-- Status reservasi -->
                    </td>

                    <td>
                        <?= statusBadge($r['status_bayar'] ?? 'menunggu') ?> <!-- Status pembayaran -->
                    </td>

                </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

    <?php endif; ?> <!-- End riwayat -->

</div> <!-- End container -->

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; // Memanggil footer website ?>
```

