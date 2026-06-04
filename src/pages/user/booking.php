<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php';
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php';
requireLogin();

$pdo     = getDB();
$custId  = currentCustomer()['id'];
$cust    = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$cust->execute([$custId]);
$customer = $cust->fetch();

$services = $pdo->query("SELECT * FROM services WHERE is_active=1 ORDER BY kategori, nama_layanan")->fetchAll();

// Pre-select service dari URL
$preSelect = (int)($_GET['service_id'] ?? 0);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $serviceIds     = $_POST['service_ids'] ?? [];
    $tanggal        = $_POST['tanggal_servis'] ?? '';
    $jam            = $_POST['jam_servis'] ?? '';
    $keluhan        = trim($_POST['keluhan'] ?? '');

    if (empty($serviceIds))    $errors[] = 'Pilih minimal satu layanan.';
    if (!$tanggal)             $errors[] = 'Tanggal servis wajib dipilih.';
    if (!$jam)                 $errors[] = 'Jam servis wajib dipilih.';
    if (strtotime($tanggal) < strtotime('today')) $errors[] = 'Tanggal tidak boleh di masa lalu.';

    if (empty($errors)) {
        // Hitung total estimasi
        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
        $svcStmt = $pdo->prepare("SELECT * FROM services WHERE id IN ($placeholders) AND is_active=1");
        $svcStmt->execute($serviceIds);
        $selectedServices = $svcStmt->fetchAll();

        if (empty($selectedServices)) { $errors[] = 'Layanan tidak valid.'; }
        else {
            $total = array_sum(array_column($selectedServices, 'harga_estimasi'));

            // Insert reservasi
            $insRes = $pdo->prepare("INSERT INTO reservations (customer_id, tanggal_servis, jam_servis, keluhan, total_estimasi) VALUES (?,?,?,?,?)");
            $insRes->execute([$custId, $tanggal, $jam, $keluhan, $total]);
            $resId = $pdo->lastInsertId();

            // Insert pivot
            $insSvc = $pdo->prepare("INSERT INTO reservation_services (reservation_id, service_id, harga_aktual) VALUES (?,?,?)");
            foreach ($selectedServices as $sv) {
                $insSvc->execute([$resId, $sv['id'], $sv['harga_estimasi']]);
            }

            setFlash('success', 'Booking berhasil! Nomor reservasi Anda: #' . $resId . '. Tunggu konfirmasi dari admin.');
            redirect('src/pages/user/status.php?id=' . $resId);
        }
    }
}

$pageTitle = 'Booking Servis';
require_once dirname(__DIR__, 3) . '/src/includes/header.php';

// Group services by kategori
$grouped = [];
foreach ($services as $s) {
    $grouped[$s['kategori']][] = $s;
}
?>

<div class="container py-4" style="max-width:700px">
    <div class="text-center mb-4">
        <span class="section-badge"><i class="bi bi-calendar-plus me-1"></i>Booking</span>
        <h2 class="section-title">Reservasi Servis</h2>
        <p class="text-muted small">Data kendaraan diambil otomatis dari akun Anda</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 small"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <!-- INFO KENDARAAN -->
    <div class="booking-step mb-4" style="background:#f0f4ff;border-color:#c7d7f5">
        <h6 class="fw-bold mb-3"><i class="bi bi-car-front me-2 text-primary"></i>Data Kendaraan Anda</h6>
        <div class="row g-2 small">
            <div class="col-sm-3"><span class="text-muted">Nama</span><br><strong><?= e($customer['nama']) ?></strong></div>
            <div class="col-sm-3"><span class="text-muted">Kendaraan</span><br><strong><?= e($customer['merek_kendaraan'] ?? '-') ?></strong></div>
            <div class="col-sm-3"><span class="text-muted">Plat</span><br><strong><?= e($customer['plat_nomor']) ?></strong></div>
            <div class="col-sm-3"><span class="text-muted">Jenis</span><br><strong><?= ucfirst($customer['jenis_kendaraan']) ?></strong></div>
        </div>
        <a href="<?= url('src/pages/user/profil.php') ?>" class="small text-primary mt-2 d-inline-block">
            <i class="bi bi-pencil me-1"></i>Ubah data kendaraan
        </a>
    </div>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- PILIH LAYANAN -->
        <div class="booking-step mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-tools me-2 text-warning"></i>Pilih Layanan <span class="text-danger">*</span></h6>
            <?php foreach ($grouped as $kat => $svcs): ?>
                <p class="text-muted small fw-semibold text-uppercase mb-2"><?= e(str_replace('_',' ',$kat)) ?></p>
                <div class="row g-2 mb-3">
                    <?php foreach ($svcs as $sv): ?>
                    <div class="col-md-6">
                        <input type="checkbox" name="service_ids[]" value="<?= $sv['id'] ?>"
                               id="sv<?= $sv['id'] ?>" class="service-checkbox"
                               data-price="<?= $sv['harga_estimasi'] ?>"
                               <?= ($preSelect === $sv['id'] || in_array($sv['id'], $_POST['service_ids'] ?? [])) ? 'checked' : '' ?>>
                        <label for="sv<?= $sv['id'] ?>" class="service-label w-100">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold small"><?= e($sv['nama_layanan']) ?></div>
                                    <div class="text-muted" style="font-size:11px">
                                        <i class="bi bi-clock me-1"></i><?= $sv['durasi_estimasi'] ?> mnt
                                    </div>
                                </div>
                                <span class="price-tag small"><?= rupiah($sv['harga_estimasi']) ?></span>
                            </div>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <!-- TOTAL -->
            <div id="bookingTotalWrap" class="d-none mt-2 p-3 rounded-3 bg-warning bg-opacity-10 border border-warning">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Total Estimasi:</span>
                    <span class="price-tag fs-5" id="bookingTotal">Rp 0</span>
                </div>
            </div>
        </div>

        <!-- JADWAL -->
        <div class="booking-step mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event me-2 text-success"></i>Jadwal Kedatangan</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Tanggal Servis <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_servis" id="tanggal_servis" class="form-control"
                        value="<?= e($_POST['tanggal_servis'] ?? '') ?>" required>
                    <div class="form-text">Minimal H+1 dari hari ini</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Jam Kedatangan <span class="text-danger">*</span></label>
                    <select name="jam_servis" class="form-select" required>
                        <option value="">-- Pilih Jam --</option>
                        <?php
                        $jamList = ['08:00','08:30','09:00','09:30','10:00','10:30','11:00','11:30',
                                    '13:00','13:30','14:00','14:30','15:00','15:30','16:00'];
                        foreach ($jamList as $j):
                        ?>
                        <option value="<?= $j ?>" <?= ($_POST['jam_servis'] ?? '') === $j ? 'selected' : '' ?>><?= $j ?> WIB</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <!-- KELUHAN -->
        <div class="booking-step mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-chat-text me-2 text-secondary"></i>Keluhan / Catatan</h6>
            <textarea name="keluhan" rows="3" class="form-control"
                placeholder="Ceritakan keluhan atau hal yang perlu diperhatikan oleh mekanik..."><?= e($_POST['keluhan'] ?? '') ?></textarea>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-warning btn-lg fw-bold">
                <i class="bi bi-calendar-check me-2"></i>Konfirmasi Booking
            </button>
        </div>
        <p class="text-muted text-center small mt-2">
            Booking akan dikonfirmasi oleh admin dalam 1×24 jam
        </p>
    </form>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; ?>
