<?php
// Memanggil konfigurasi database, helper, dan memastikan user sudah login
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
requireLogin();

// Mengambil koneksi database, ID customer login, dan ID reservasi dari URL
$pdo    = getDB();
$custId = currentCustomer()['id'];
$resId  = (int)($_GET['id'] ?? 0);

// Mengambil seluruh reservasi selesai milik customer beserta data pembayaran
$stmtRes = $pdo->prepare("
    SELECT r.*, GROUP_CONCAT(s.nama_layanan SEPARATOR ', ') AS layanan_list,
           p.id AS payment_id, p.status_bayar, p.metode, p.nama_provider, p.total_bayar, p.qr_code_path
    FROM reservations r
    LEFT JOIN reservation_services rs ON rs.reservation_id = r.id
    LEFT JOIN services s ON s.id = rs.service_id
    LEFT JOIN payments p ON p.reservation_id = r.id
    WHERE r.customer_id = ? AND r.status = 'selesai'
    GROUP BY r.id
    ORDER BY r.updated_at DESC
");
$stmtRes->execute([$custId]);
$reservasiSelesai = $stmtRes->fetchAll();

// Variabel detail reservasi dan pembayaran yang dipilih
$detail  = null;
$payment = null;

// Menentukan reservasi yang akan ditampilkan berdasarkan parameter id
if ($resId) {
    foreach ($reservasiSelesai as $r) {
        if ($r['id'] == $resId) { $detail = $r; break; }
    }
} elseif (!empty($reservasiSelesai)) {
    $detail = $reservasiSelesai[0];
    $resId  = $detail['id'];
}

// Memproses form pemilihan metode pembayaran dan upload bukti
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $detail) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    // Menyimpan metode pembayaran yang dipilih pelanggan
    if ($action === 'pilih_metode') {
        $metode    = $_POST['metode'] ?? '';
        $provider  = trim($_POST['provider'] ?? '');
        $noRek     = trim($_POST['no_rekening'] ?? '');

        if (!$metode) { setFlash('error', 'Pilih metode pembayaran.'); }
        else {

            // Mengecek apakah data pembayaran sudah pernah dibuat
            $cek = $pdo->prepare("SELECT id FROM payments WHERE reservation_id = ?");
            $cek->execute([$resId]);
            $existPay = $cek->fetchColumn();

            // Membuat data pembayaran baru jika belum ada
            if (!$existPay) {
                $total = $detail['total_estimasi'];

                // Membuat data QR untuk pembayaran
                $qrData = urlencode("Arm Garage|{$provider}|{$noRek}|" . number_format($total,0,'',''));
                $qrPath = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl={$qrData}&choe=UTF-8";

                // Menyimpan data pembayaran ke database
                $ins = $pdo->prepare("INSERT INTO payments (reservation_id, metode, nama_provider, no_rekening, total_bayar, status_bayar, qr_code_path) VALUES (?,?,?,?,?,?,?)");
                $ins->execute([$resId, $metode, $provider, $noRek, $total, 'menunggu', $qrPath]);

                setFlash('success', 'Metode pembayaran dipilih. Silakan scan QRIS atau transfer.');
            }

            redirect("/src/pages/user/pembayaran.php?id=$resId");
        }
    }

    // Mengunggah bukti pembayaran pelanggan
    if ($action === 'upload_bukti') {
        $payId = (int)($_POST['payment_id'] ?? 0);

        if (isset($_FILES['bukti_bayar']) && $_FILES['bukti_bayar']['error'] === 0) {

            // Upload file gambar bukti pembayaran
            $path = uploadGambar($_FILES['bukti_bayar'], 'bukti');

            if ($path) {

                // Mengubah status pembayaran menjadi menunggu konfirmasi admin
                $upd = $pdo->prepare("UPDATE payments SET bukti_bayar=?, status_bayar='menunggu_konfirmasi' WHERE id=? AND reservation_id=?");
                $upd->execute([$path, $payId, $resId]);

                setFlash('success', 'Bukti pembayaran berhasil dikirim! Menunggu konfirmasi admin.');
                redirect("/src/pages/user/status.php?id=$resId");
            } else {
                setFlash('error', 'Gagal upload. Pastikan file JPG/PNG, maksimal 2MB.');
            }
        } else {
            setFlash('error', 'Pilih file bukti pembayaran terlebih dahulu.');
        }

        redirect("/src/pages/user/pembayaran.php?id=$resId");
    }
}

// Mengambil ulang data pembayaran terbaru setelah proses submit
if ($detail) {
    $stmtPay = $pdo->prepare("SELECT * FROM payments WHERE reservation_id = ? ORDER BY id DESC LIMIT 1");
    $stmtPay->execute([$resId]);
    $payment = $stmtPay->fetch();
}

// Daftar bank dan e-wallet yang tersedia
$bankList    = ['BCA','BRI','BNI','Mandiri','BSI','Bank Jateng'];
$ewalletList = ['GoPay','OVO','DANA','ShopeePay','LinkAja'];

// Menentukan judul halaman dan memanggil header
$pageTitle = 'Pembayaran';
require_once dirname(__DIR__, 3) . '/src/includes/header.php';
?>
<!-- Container utama halaman pembayaran -->
<div class="container py-4" style="max-width:720px">

    <!-- Judul halaman pembayaran -->
    <div class="text-center mb-4">
        <span class="section-badge"><i class="bi bi-qr-code me-1"></i>Pembayaran</span>
        <h2 class="section-title">Pembayaran Servis</h2>
    </div>

    <!-- Menampilkan pesan jika belum ada reservasi yang dapat dibayar -->
    <?php if (empty($reservasiSelesai)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-receipt-cutoff fs-1 d-block mb-3"></i>
            <p>Belum ada servis yang menunggu pembayaran.</p>
            <a href="<?= url('src/pages/user/dashboard.php') ?>" class="btn btn-primary">Kembali ke Dashboard</a>
        </div>

    <!-- Menampilkan daftar reservasi selesai -->
    <?php else: ?>

    <!-- Tab pilihan reservasi jika jumlah reservasi lebih dari satu -->
    <?php if (count($reservasiSelesai) > 1): ?>
    <div class="d-flex gap-2 flex-wrap mb-4">
        <?php foreach ($reservasiSelesai as $r): ?>

        <!-- Tombol pilihan reservasi -->
        <a href="?id=<?= $r['id'] ?>" class="btn btn-sm <?= $r['id'] == $resId ? 'btn-primary' : 'btn-outline-secondary' ?>">
            #<?= $r['id'] ?> · <?= tglIndo($r['tanggal_servis']) ?>
        </a>

        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Menampilkan detail reservasi yang dipilih -->
    <?php if ($detail): ?>

    <!-- Ringkasan data servis -->
    <div class="dash-card mb-4">
        <h6 class="fw-bold mb-3">
            <i class="bi bi-receipt me-2"></i>Ringkasan Servis #<?= $detail['id'] ?>
        </h6>

        <div class="row g-2 small">
            <div class="col-sm-6">
                <span class="text-muted">Layanan:</span>
                <div class="fw-semibold"><?= e($detail['layanan_list']) ?></div>
            </div>

            <div class="col-sm-3">
                <span class="text-muted">Tanggal:</span>
                <div><?= tglIndo($detail['tanggal_servis']) ?></div>
            </div>

            <div class="col-sm-3">
                <span class="text-muted">Total:</span>
                <div class="price-tag"><?= rupiah($detail['total_estimasi']) ?></div>
            </div>
        </div>
    </div>

    <!-- Jika pembayaran belum dibuat -->
    <?php if (!$payment): ?>

    <!-- Form pemilihan metode pembayaran -->
    <div class="dash-card">
        <h6 class="fw-bold mb-4">
            <i class="bi bi-wallet2 me-2 text-warning"></i>
            Pilih Metode Pembayaran
        </h6>

        <form method="POST">

            <!-- Token keamanan CSRF -->
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

            <!-- Menentukan aksi form -->
            <input type="hidden" name="action" value="pilih_metode">

            <div class="row g-3">

                <!-- Pilihan metode pembayaran -->
                <div class="col-12">
                    <label class="form-label fw-semibold small">Metode Pembayaran</label>

                    <div class="d-flex gap-3 flex-wrap">

                        <!-- Pilihan transfer bank -->
                        <div>
                            <input type="radio" name="metode" id="mBank" value="bank_transfer" class="d-none" required>
                            <label for="mBank" class="btn btn-outline-primary px-4" id="labelBank">
                                <i class="bi bi-bank me-2"></i>Bank Transfer
                            </label>
                        </div>

                        <!-- Pilihan e-wallet -->
                        <div>
                            <input type="radio" name="metode" id="mEwallet" value="e_wallet" class="d-none">
                            <label for="mEwallet" class="btn btn-outline-success px-4" id="labelEwallet">
                                <i class="bi bi-phone me-2"></i>E-Wallet
                            </label>
                        </div>

                        <!-- Pilihan pembayaran tunai -->
                        <div>
                            <input type="radio" name="metode" id="mTunai" value="tunai" class="d-none">
                            <label for="mTunai" class="btn btn-outline-secondary px-4" id="labelTunai">
                                <i class="bi bi-cash me-2"></i>Tunai
                            </label>
                        </div>

                    </div>
                </div>

                <!-- Form pilihan bank -->
                <div id="sectionBank" class="col-12 d-none">
                    <label class="form-label fw-semibold small">Pilih Bank</label>

                    <select name="provider" id="provBank" class="form-select">
                        <option value="">-- Pilih Bank --</option>

                        <?php foreach ($bankList as $b): ?>
                        <option value="<?= $b ?>"><?= $b ?></option>
                        <?php endforeach; ?>

                    </select>

                    <div class="alert alert-info small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        Nomor rekening akan ditampilkan setelah konfirmasi.
                    </div>
                </div>

                <!-- Form pilihan e-wallet -->
                <div id="sectionEwallet" class="col-12 d-none">
                    <label class="form-label fw-semibold small">Pilih E-Wallet</label>

                    <select name="provider" id="provEwallet" class="form-select">
                        <option value="">-- Pilih E-Wallet --</option>

                        <?php foreach ($ewalletList as $e): ?>
                        <option value="<?= $e ?>"><?= $e ?></option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- Informasi pembayaran tunai -->
                <div id="sectionTunai" class="col-12 d-none">
                    <div class="alert alert-success small mb-0">
                        <i class="bi bi-check-circle me-1"></i>
                        Bayar langsung di kasir bengkel saat mengambil kendaraan.
                    </div>
                </div>

                <!-- Tombol submit -->
                <div class="col-12">
                    <button type="submit" class="btn btn-warning fw-bold px-4">
                        <i class="bi bi-arrow-right me-2"></i>
                        Lanjutkan Pembayaran
                    </button>
                </div>

            </div>
        </form>
    </div>
    <!-- Script untuk menampilkan form sesuai metode pembayaran yang dipilih -->
<script>
const radios = document.querySelectorAll('input[name="metode"]');

// Daftar section yang akan ditampilkan/disembunyikan
const sections = {
    bank_transfer: 'sectionBank',
    e_wallet: 'sectionEwallet',
    tunai: 'sectionTunai'
};

// Daftar label tombol metode pembayaran
const labels = {
    bank_transfer: 'labelBank',
    e_wallet: 'labelEwallet',
    tunai: 'labelTunai'
};

// Event saat tombol metode pembayaran dipilih
radios.forEach(r => {

    // Event klik pada label metode pembayaran
    document.getElementById(labels[r.value])?.addEventListener('click', () => {

        // Menyembunyikan seluruh section
        Object.values(sections).forEach(s =>
            document.getElementById(s)?.classList.add('d-none')
        );

        // Menampilkan section yang dipilih
        document.getElementById(sections[r.value])?.classList.remove('d-none');
    });
});
</script>

<!-- Jika data pembayaran sudah ada -->
<?php else: ?>

<!-- Detail pembayaran -->
<div class="dash-card">

    <!-- Header detail pembayaran -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-qr-code me-2 text-success"></i>
            Detail Pembayaran
        </h6>

        <!-- Badge status pembayaran -->
        <?= statusBadge($payment['status_bayar']) ?>
    </div>

    <div class="row g-4 align-items-center">

        <!-- QRIS pembayaran -->
        <div class="col-md-5 text-center">

            <!-- Gambar QRIS -->
            <img src="/Arm-Garage/public/img/image.png"
                 alt="QRIS"
                 class="img-fluid rounded shadow-sm"
                 style="max-width:220px;display:block;margin:auto;">

            <!-- Keterangan QRIS -->
            <p class="text-muted small mt-2">
                Scan dengan aplikasi dompet digital Anda
            </p>

        </div>

        <!-- Informasi pembayaran -->
        <div class="col-md-7">

            <!-- Tabel informasi pembayaran -->
            <table class="table table-sm table-borderless small mb-3">

                <tr>
                    <td class="text-muted">Metode</td>
                    <td class="fw-semibold">
                        <?= e(ucfirst(str_replace('_',' ',$payment['metode']))) ?>
                    </td>
                </tr>

                <tr>
                    <td class="text-muted">Provider</td>
                    <td><?= e($payment['nama_provider'] ?? '-') ?></td>
                </tr>

                <tr>
                    <td class="text-muted">Total Bayar</td>
                    <td class="price-tag">
                        <?= rupiah($payment['total_bayar']) ?>
                    </td>
                </tr>

                <tr>
                    <td class="text-muted">Status</td>
                    <td><?= statusBadge($payment['status_bayar']) ?></td>
                </tr>

            </table>

            <!-- Jika pembayaran masih menunggu -->
            <?php if ($payment['status_bayar'] === 'menunggu'): ?>

            <div class="alert alert-warning py-2 small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Setelah transfer/bayar, upload bukti pembayaran untuk konfirmasi.
            </div>

            <!-- Form upload bukti pembayaran -->
            <form method="POST" enctype="multipart/form-data">

                <!-- Token CSRF -->
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <!-- Aksi upload bukti -->
                <input type="hidden" name="action" value="upload_bukti">

                <!-- ID pembayaran -->
                <input type="hidden" name="payment_id" value="<?= $payment['id'] ?>">

                <!-- Upload file bukti -->
                <label class="form-label fw-semibold small">
                    Upload Bukti Bayar (JPG/PNG, max 2MB)
                </label>

                <input type="file"
                       name="bukti_bayar"
                       class="form-control form-control-sm mb-2"
                       accept="image/jpeg,image/png"
                       data-preview="prevBukti"
                       required>

                <!-- Preview gambar bukti -->
                <img id="prevBukti"
                     class="img-fluid rounded mb-2 d-none"
                     style="max-height:120px">

                <!-- Tombol kirim bukti -->
                <button type="submit" class="btn btn-success w-100">
                    <i class="bi bi-cloud-upload me-2"></i>
                    Kirim Bukti Pembayaran
                </button>

            </form>

            <!-- Jika bukti sudah dikirim dan menunggu konfirmasi -->
            <?php elseif ($payment['status_bayar'] === 'menunggu_konfirmasi'): ?>

            <div class="alert alert-info small mb-0">
                <i class="bi bi-hourglass-split me-2"></i>
                Bukti pembayaran telah dikirim. Menunggu konfirmasi admin (maks. 1×24 jam).
            </div>

            <!-- Menampilkan bukti pembayaran yang telah diupload -->
            <?php if ($payment['bukti_bayar']): ?>
            <div class="mt-2">
                <img src="<?= imgUrl($payment['bukti_bayar']) ?>"
                     class="img-fluid rounded shadow-sm"
                     style="max-height:150px"
                     alt="Bukti bayar">
            </div>
            <?php endif; ?>

            <!-- Jika pembayaran sudah lunas -->
            <?php elseif ($payment['status_bayar'] === 'lunas'): ?>

            <div class="alert alert-success small mb-0">
                <i class="bi bi-check-circle-fill me-2"></i>
                Pembayaran <strong>LUNAS</strong>. Terima kasih sudah menggunakan layanan kami!
            </div>

            <?php endif; ?>

        </div>
    </div>
</div>

<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

<!-- Penutup container utama -->
</div>

<!-- Memanggil footer website -->
<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?>
