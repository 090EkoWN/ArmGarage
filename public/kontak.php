<?php
require_once dirname(__DIR__) . '/src/config/database.php';
require_once dirname(__DIR__) . '/src/includes/helpers.php';
$pageTitle = 'Kontak & Customer Service';
$pdo = getDB();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if ($nama && $email && $pesan) {
        $custId = isLoggedIn() ? currentCustomer()['id'] : null;
        $stmt = $pdo->prepare("INSERT INTO cs_messages (customer_id, nama_pengirim, email_pengirim, pesan) VALUES (?,?,?,?)");
        $stmt->execute([$custId, $nama, $email, $pesan]);
        setFlash('success', 'Pesan Anda telah terkirim! Kami akan membalas segera.');
        redirect('public/kontak.php');
    } else {
        setFlash('error', 'Semua kolom wajib diisi.');
    }
}

require_once dirname(__DIR__) . '/src/includes/header.php';
$customer = currentCustomer();
?>

<div class="container py-5">
    <div class="text-center mb-5">
        <span class="section-badge"><i class="bi bi-telephone me-1"></i>Hubungi Kami</span>
        <h1 class="section-title">Kontak & Customer Service</h1>
        <p class="text-muted">Ada pertanyaan? Kami siap membantu Anda</p>
    </div>

    <div class="row g-5">
        <!-- INFO KONTAK -->
        <div class="col-lg-4">
            <h5 class="fw-bold mb-4">Informasi Bengkel</h5>

            <div class="d-flex gap-3 mb-4">
                <div class="flex-shrink-0 rounded-circle bg-warning bg-opacity-10 d-flex align-items-center justify-content-center" style="width:44px;height:44px">
                    <i class="bi bi-geo-alt-fill text-warning fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold">Alamat</div>
                    <div class="text-muted small"><?= e(env('BENGKEL_ALAMAT', 'Jl. Contoh No. 1, Surakarta')) ?></div>
                </div>
            </div>

            <div class="d-flex gap-3 mb-4">
                <div class="flex-shrink-0 rounded-circle bg-success bg-opacity-10 d-flex align-items-center justify-content-center" style="width:44px;height:44px">
                    <i class="bi bi-whatsapp text-success fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold">WhatsApp</div>
                    <a href="https://wa.me/<?= e(env('WA_NUMBER','6281234567890')) ?>" target="_blank" class="text-success small">
                        +<?= e(env('WA_NUMBER','6281234567890')) ?>
                    </a>
                </div>
            </div>

            <div class="d-flex gap-3 mb-4">
                <div class="flex-shrink-0 rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width:44px;height:44px">
                    <i class="bi bi-clock-fill text-primary fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold">Jam Operasional</div>
                    <div class="text-muted small"><?= e(env('BENGKEL_JAM_BUKA','Senin - Sabtu, 08.00 - 17.00 WIB')) ?></div>
                    <span class="badge bg-danger-subtle text-danger small">Minggu: Tutup</span>
                </div>
            </div>

            <a href="https://wa.me/<?= e(env('WA_NUMBER','6281234567890')) ?>?text=Halo, saya ingin bertanya tentang layanan bengkel" target="_blank" class="btn btn-success w-100 mb-3">
                <i class="bi bi-whatsapp me-2"></i>Chat via WhatsApp
            </a>

            <!-- MAP -->
            <div class="map-embed shadow-sm mt-4">
                <iframe
                    src="https://www.openstreetmap.org/export/embed.html?bbox=110.7900%2C-7.5800%2C110.8500%2C-7.5400&layer=mapnik"
                    width="100%" height="220" style="border:0" loading="lazy"
                    title="Peta Lokasi Bengkel">
                </iframe>
            </div>
        </div>

        <!-- FORM PESAN -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4">
                <h5 class="fw-bold mb-1">Kirim Pesan</h5>
                <p class="text-muted small mb-4">Kami akan membalas pesan Anda melalui email atau WhatsApp</p>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control"
                                value="<?= e($customer['nama'] ?? '') ?>"
                                placeholder="Nama Anda" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control"
                                value="<?= e($customer['email'] ?? '') ?>"
                                placeholder="email@contoh.com" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small">Pesan / Pertanyaan <span class="text-danger">*</span></label>
                            <textarea name="pesan" rows="5" class="form-control" placeholder="Tulis pesan atau pertanyaan Anda di sini..." required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-send me-2"></i>Kirim Pesan
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- FAQ -->
            <h5 class="fw-bold mt-5 mb-3">Pertanyaan Umum (FAQ)</h5>
            <div class="accordion" id="faqAccordion">
                <?php
                $faqs = [
                    ['Bagaimana cara booking servis?', 'Daftar akun terlebih dahulu, lalu masuk ke menu "Booking Servis". Pilih layanan yang diinginkan, tentukan tanggal dan jam kedatangan, kemudian konfirmasi booking Anda.'],
                    ['Apakah ada biaya tambahan selain estimasi?', 'Estimasi harga yang tertera adalah perkiraan. Biaya final bisa berbeda tergantung kondisi kendaraan dan komponen tambahan yang dibutuhkan. Admin akan menginformasikan sebelum proses dimulai.'],
                    ['Metode pembayaran apa yang diterima?', 'Kami menerima pembayaran via Bank Transfer (BCA, BRI, BNI, Mandiri), E-Wallet (GoPay, OVO, DANA, ShopeePay), dan tunai langsung di bengkel.'],
                    ['Berapa lama waktu servis?', 'Waktu servis tergantung jenis layanan. Estimasi waktu tercantum di setiap layanan. Cuci motor sekitar 30 menit, tune up motor 60-90 menit, tune up mobil 2 jam.'],
                    ['Apakah bisa membatalkan booking?', 'Ya, booking bisa dibatalkan selama status masih "Menunggu" atau "Dikonfirmasi". Hubungi kami via WhatsApp jika sudah terlanjur diproses.'],
                ];
                foreach ($faqs as $i => [$q, $a]):
                ?>
                <div class="accordion-item border mb-2 rounded overflow-hidden">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $i > 0 ? 'collapsed' : '' ?> fw-semibold" type="button"
                            data-bs-toggle="collapse" data-bs-target="#faq<?= $i ?>">
                            <?= e($q) ?>
                        </button>
                    </h2>
                    <div id="faq<?= $i ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
                        <div class="accordion-body text-muted"><?= e($a) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/src/includes/footer.php'; ?>
