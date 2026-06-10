<?php
// Memanggil file konfigurasi database.
require_once dirname(__DIR__, 3) . '/src/config/database.php';
// Memanggil file helper yang berisi fungsi-fungsi pendukung.
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
// Memastikan pengguna sudah login sebelum mengakses halaman.
requireLogin();

// Membuat koneksi ke database.
$pdo    = getDB();
// Mengambil ID customer yang sedang login.
$custId = currentCustomer()['id'];
// Mengambil ID reservasi dari parameter URL.
$resId  = (int)($_GET['id'] ?? 0);

// Mengambil seluruh reservasi milik customer beserta daftar layanan yang dipilih.
$stmtAll = $pdo->prepare("
    SELECT r.*, GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list
    FROM reservations r
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    WHERE r.customer_id = ?
    GROUP BY r.id
    ORDER BY r.created_at DESC
    LIMIT 20
");
// Menjalankan query dengan parameter ID customer.
$stmtAll->execute([$custId]);
// Mengambil seluruh hasil query ke dalam array.
$semuaRes = $stmtAll->fetchAll();

// Menyiapkan variabel detail reservasi.
$detail = null;
// Menyiapkan array detail layanan reservasi.
$detailLayanan = [];
// Menyiapkan variabel data pembayaran.
$payment = null;

// Jika terdapat ID reservasi pada URL.
if ($resId) {
    // Mengambil data reservasi berdasarkan ID dan customer.
    $stmtDet = $pdo->prepare("SELECT * FROM reservations WHERE id = ? AND customer_id = ?");
    // Menjalankan query detail reservasi.
    $stmtDet->execute([$resId, $custId]);
    // Mengambil satu data reservasi.
    $detail = $stmtDet->fetch();

    // Jika reservasi ditemukan.
    if ($detail) {
        // Mengambil seluruh layanan yang terkait dengan reservasi.
        $stmtSvc = $pdo->prepare("
            SELECT rs.*, s.nama_layanan, s.deskripsi, s.durasi_estimasi
            FROM reservation_services rs
            JOIN services s ON s.id = rs.service_id
            WHERE rs.reservation_id = ?
        ");
        // Menjalankan query layanan.
        $stmtSvc->execute([$resId]);
        // Menyimpan data layanan ke array.
        $detailLayanan = $stmtSvc->fetchAll();

        // Mengambil data pembayaran terakhir dari reservasi.
        $stmtPay = $pdo->prepare("SELECT * FROM payments WHERE reservation_id = ? ORDER BY id DESC LIMIT 1");
        // Menjalankan query pembayaran.
        $stmtPay->execute([$resId]);
        // Mengambil data pembayaran.
        $payment = $stmtPay->fetch();
    }
// Jika tidak ada ID tetapi masih ada reservasi.
} elseif (!empty($semuaRes)) {
    // Mengambil reservasi pertama sebagai default.
    $resId = $semuaRes[0]['id'];
    // Mengarahkan ke detail reservasi tersebut.
    redirect("/src/pages/user/status.php?id=$resId");
}

// Mendefinisikan informasi setiap status reservasi.
$statusFlow = [
    'menunggu'    => ['label' => 'Booking Masuk',        'icon' => 'calendar-plus',   'desc' => 'Booking Anda telah diterima dan menunggu konfirmasi admin.'],
    'reserved'    => ['label' => 'Dikonfirmasi',          'icon' => 'calendar-check',  'desc' => 'Admin telah mengkonfirmasi reservasi Anda. Datang sesuai jadwal.'],
    'in_progress' => ['label' => 'Sedang Diproses',       'icon' => 'wrench',          'desc' => 'Motor Anda sedang dalam proses servis oleh mekanik kami.'],
    'selesai'     => ['label' => 'Selesai',               'icon' => 'check-circle',    'desc' => 'Servis telah selesai. Silakan lakukan pembayaran.'],
    'dibatalkan'  => ['label' => 'Dibatalkan',            'icon' => 'x-circle',        'desc' => 'Reservasi ini telah dibatalkan.'],
];

// Menentukan urutan tahapan status servis.
$statusOrder = ['menunggu', 'reserved', 'in_progress', 'selesai'];
// Menyimpan status reservasi saat ini.
$currentStatus = $detail['status'] ?? '';

// Fungsi untuk menentukan kondisi status tracker.
function stepState(string $step, string $current, array $order): string {
    // Jika reservasi dibatalkan maka semua status dianggap pending.
    if ($current === 'dibatalkan') return 'pending';
    // Mencari indeks status saat ini.
    $cIdx = array_search($current, $order);
    // Mencari indeks status yang sedang dicek.
    $sIdx = array_search($step, $order);
    // Jika status tidak ditemukan.
    if ($cIdx === false || $sIdx === false) return 'pending';
    // Jika langkah sudah terlewati.
    if ($sIdx < $cIdx) return 'done';
    // Jika langkah sedang aktif.
    if ($sIdx === $cIdx) return 'active';
    // Jika langkah belum tercapai.
    return 'pending';
}

// Menentukan judul halaman.
$pageTitle = 'Status Servis';
// Memanggil file header.
require_once dirname(__DIR__, 3) . '/src/includes/header.php';
?>
<div class="container py-4"> <!-- Container utama halaman status servis -->
    <div class="row g-4"> <!-- Membuat layout Bootstrap dengan jarak antar kolom -->

        <!-- DAFTAR RESERVASI -->
        <div class="col-lg-3"> <!-- Kolom kiri untuk daftar reservasi -->
            <div class="dash-card"> <!-- Card daftar reservasi -->
                <h6 class="fw-bold mb-3"><i class="bi bi-list-ul me-2"></i>Reservasi Saya</h6> <!-- Judul daftar reservasi -->
                <?php if (empty($semuaRes)): ?> <!-- Jika tidak ada reservasi -->
                    <p class="text-muted small">Belum ada reservasi.</p> <!-- Pesan kosong -->
                    <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning btn-sm w-100">Booking Sekarang</a> <!-- Tombol booking -->
                <?php else: ?> <!-- Jika ada reservasi -->
                    <?php foreach ($semuaRes as $r): ?> <!-- Loop semua reservasi -->
                    <a href="?id=<?= $r['id'] ?>" class="d-block text-decoration-none mb-2"> <!-- Link menuju detail reservasi -->
                        <div class="p-2 rounded-3 <?= $r['id'] == $resId ? 'bg-primary bg-opacity-10 border border-primary' : 'bg-light' ?>"> <!-- Highlight reservasi aktif -->
                            <div class="d-flex justify-content-between align-items-center"> <!-- Layout nomor dan status -->
                                <span class="small fw-semibold text-dark">#<?= $r['id'] ?></span> <!-- Nomor reservasi -->
                                <?= statusBadge($r['status']) ?> <!-- Badge status reservasi -->
                            </div>
                            <div class="text-muted" style="font-size:11px"><?= tglIndo($r['tanggal_servis']) ?></div> <!-- Tanggal servis -->
                        </div>
                    </a>
                    <?php endforeach; ?> <!-- Akhir loop reservasi -->
                <?php endif; ?> <!-- Akhir pengecekan reservasi -->
            </div>
        </div>

        <!-- DETAIL STATUS -->
        <div class="col-lg-9"> <!-- Kolom kanan untuk detail reservasi -->
            <?php if (!$detail): ?> <!-- Jika detail reservasi tidak ditemukan -->
                <div class="text-center py-5 text-muted"> <!-- Tampilan kosong -->
                    <i class="bi bi-calendar-x fs-1 d-block mb-3"></i> <!-- Icon kosong -->
                    <p>Pilih reservasi atau buat booking baru.</p> <!-- Pesan -->
                    <a href="<?= url('src/pages/user/booking.php') ?>" class="btn btn-warning">Booking Sekarang</a> <!-- Tombol booking -->
                </div>
            <?php else: ?> <!-- Jika detail reservasi ditemukan -->

            <!-- AUTO REFRESH indicator -->
            <div id="statusAutoRefresh" class="d-none"></div> <!-- Penanda auto refresh -->
            <?php if (in_array($currentStatus, ['reserved','in_progress'])): ?> <!-- Jika status sedang aktif -->
            <div class="alert alert-info py-2 small d-flex align-items-center gap-2"> <!-- Notifikasi auto refresh -->
                <div class="spinner-border spinner-border-sm text-info" role="status"></div> <!-- Loading kecil -->
                Halaman akan diperbarui otomatis dalam <strong id="refreshCountdown">30</strong> detik <!-- Countdown -->
            </div>
            <script>document.getElementById('statusAutoRefresh').classList.remove('d-none');</script> <!-- Mengaktifkan refresh -->
            <?php endif; ?> <!-- Akhir pengecekan auto refresh -->

            <div class="row g-3"> <!-- Layout detail reservasi -->
                <!-- STATUS TRACKER -->
                <div class="col-md-5"> <!-- Kolom status tracker -->
                    <div class="dash-card h-100"> <!-- Card status -->
                        <h6 class="fw-bold mb-4">
                            <i class="bi bi-diagram-3 me-2 text-primary"></i>Status Servis <!-- Judul status -->
                            <span class="text-muted fw-normal small ms-1">#<?= $detail['id'] ?></span> <!-- Nomor reservasi -->
                        </h6>

                        <?php if ($currentStatus === 'dibatalkan'): ?> <!-- Jika reservasi dibatalkan -->
                            <div class="text-center text-danger py-3">
                                <i class="bi bi-x-circle-fill fs-1 d-block mb-2"></i> <!-- Icon batal -->
                                <strong>Reservasi Dibatalkan</strong> <!-- Pesan batal -->
                                <?php if ($detail['catatan_admin']): ?> <!-- Jika ada catatan admin -->
                                    <p class="text-muted small mt-2"><?= e($detail['catatan_admin']) ?></p> <!-- Catatan admin -->
                                <?php endif; ?>
                            </div>
                        <?php else: ?> <!-- Jika tidak dibatalkan -->
                            <?php foreach ($statusOrder as $idx => $st): ?> <!-- Loop tahapan status -->
                            <?php
                                $state = stepState($st, $currentStatus, $statusOrder); // Menentukan status langkah
                                $info  = $statusFlow[$st]; // Mengambil data status
                            ?>
                            <div class="tracker-step"> <!-- Satu langkah tracker -->
                                <div class="d-flex flex-column align-items-center">
                                    <div class="tracker-icon <?= $state ?>"> <!-- Icon status -->
                                        <i class="bi bi-<?= $info['icon'] ?>"></i> <!-- Icon bootstrap -->
                                    </div>
                                    <?php if ($idx < count($statusOrder) - 1): ?> <!-- Jika bukan langkah terakhir -->
                                        <div class="tracker-line <?= $state === 'done' ? 'done' : '' ?>"></div> <!-- Garis penghubung -->
                                    <?php endif; ?>
                                </div>
                                <div class="pb-3">
                                    <div class="fw-semibold small <?= $state === 'active' ? 'text-primary' : ($state === 'pending' ? 'text-muted' : '') ?>"> <!-- Judul status -->
                                        <?= $info['label'] ?> <!-- Nama status -->
                                        <?php if ($state === 'active'): ?><span class="badge bg-primary ms-1 small">Sekarang</span><?php endif; ?> <!-- Penanda status aktif -->
                                    </div>
                                    <?php if ($state === 'active'): ?> <!-- Jika status aktif -->
                                        <div class="text-muted" style="font-size:12px"><?= $info['desc'] ?></div> <!-- Deskripsi status -->
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?> <!-- Akhir loop tracker -->
                        <?php endif; ?> <!-- Akhir pengecekan status batal -->

                        <?php if ($detail['catatan_admin'] && $currentStatus !== 'dibatalkan'): ?> <!-- Jika ada catatan admin -->
                        <div class="alert alert-warning py-2 mt-3 small">
                            <i class="bi bi-chat-left-text me-1"></i>
                            <strong>Catatan Admin:</strong> <?= e($detail['catatan_admin']) ?> <!-- Isi catatan admin -->
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                                <!-- DETAIL INFO -->
                <div class="col-md-7"> <!-- Kolom kanan untuk detail informasi reservasi -->
                    <div class="dash-card mb-3"> <!-- Card detail reservasi -->
                        <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Detail Reservasi</h6> <!-- Judul detail -->

                        <table class="table table-sm table-borderless small mb-0"> <!-- Tabel ringkasan reservasi -->
                            <tr><td class="text-muted">Tanggal</td><td class="fw-semibold"><?= tglIndo($detail['tanggal_servis']) ?></td></tr> <!-- Tanggal servis -->
                            <tr><td class="text-muted">Jam</td><td><?= substr($detail['jam_servis'],0,5) ?> WIB</td></tr> <!-- Jam servis -->
                            <tr><td class="text-muted">Total Estimasi</td><td class="price-tag"><?= rupiah($detail['total_estimasi']) ?></td></tr> <!-- Total biaya -->
                            <?php if ($detail['keluhan']): ?> <!-- Jika ada keluhan -->
                            <tr><td class="text-muted">Keluhan</td><td><?= e($detail['keluhan']) ?></td></tr> <!-- Keluhan user -->
                            <?php endif; ?>
                        </table>

                        <h6 class="fw-bold mt-3 mb-2 small text-uppercase text-muted">Layanan Dipilih</h6> <!-- Judul layanan -->
                        <?php foreach ($detailLayanan as $dl): ?> <!-- Loop layanan -->
                        <div class="d-flex justify-content-between align-items-center small py-1 border-bottom"> <!-- Item layanan -->
                            <span><?= e($dl['nama_layanan']) ?></span> <!-- Nama layanan -->
                            <span class="text-muted"><?= rupiah($dl['harga_aktual']) ?></span> <!-- Harga layanan -->
                        </div>
                        <?php endforeach; ?> <!-- Akhir loop layanan -->
                    </div>

                    <!-- PEMBAYARAN -->
                    <div class="dash-card3"> <!-- Card pembayaran -->
                        <h6 class="fw-bold mb-3"><i class="bi bi-credit-card me-2 text-success"></i>Pembayaran</h6> <!-- Judul pembayaran -->

                        <?php if ($payment): ?> <!-- Jika data pembayaran ada -->
                            <div class="d-flex justify-content-between align-items-center mb-2"> <!-- Status pembayaran -->
                                <span class="small text-muted">Status</span>
                                <?= statusBadge($payment['status_bayar']) ?> <!-- Badge status bayar -->
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2"> <!-- Metode pembayaran -->
                                <span class="small text-muted">Metode</span>
                                <span class="small fw-semibold"><?= e(ucfirst(str_replace('_',' ',$payment['metode']))) ?> — <?= e($payment['nama_provider'] ?? '-') ?></span>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3"> <!-- Total bayar -->
                                <span class="small text-muted">Total Bayar</span>
                                <span class="price-tag"><?= rupiah($payment['total_bayar']) ?></span>
                            </div>

                            <?php if ($payment['status_bayar'] === 'menunggu'): ?> <!-- Jika menunggu pembayaran -->
                                <a href="<?= url('src/pages/user/pembayaran.php?id=' . $resId) ?>" class="btn btn-success w-100 btn-sm">
                                    <i class="bi bi-qr-code me-1"></i>Lihat QRIS & Bayar
                                </a>
                            <?php elseif ($payment['status_bayar'] === 'menunggu_konfirmasi'): ?> <!-- Jika menunggu konfirmasi -->
                                <div class="alert alert-info py-2 small mb-0">
                                    <i class="bi bi-hourglass-split me-1"></i>Bukti bayar dikirim, menunggu konfirmasi admin.
                                </div>
                            <?php endif; ?>

                        <?php elseif ($currentStatus === 'selesai'): ?> <!-- Jika servis selesai tapi belum bayar -->
                            <p class="text-muted small">Servis selesai. Silakan lakukan pembayaran.</p>
                            <a href="<?= url('src/pages/user/pembayaran.php?id=' . $resId) ?>" class="btn btn-warning w-100">
                                <i class="bi bi-qr-code me-2"></i>Lakukan Pembayaran
                            </a>

                        <?php else: ?> <!-- Jika belum bisa bayar -->
                            <p class="text-muted small mb-0">Pembayaran tersedia setelah servis selesai.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div> <!-- end row detail -->
            <?php endif; ?> <!-- end if detail -->
        </div> <!-- end col-lg-9 -->
    </div> <!-- end row -->
</div> <!-- end container -->

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?> <!-- Footer halaman -->