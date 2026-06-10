<?php
// Memanggil file konfigurasi database
require_once dirname(__DIR__) . '/src/config/database.php';
// Memanggil file helper yang berisi fungsi bantuan
require_once dirname(__DIR__) . '/src/includes/helpers.php';
// Judul halaman yang ditampilkan pada tab browser
$pageTitle = 'Kontak & Customer Service';
// Membuat koneksi ke database
$pdo = getDB();
// ======================================
// PROSES FORM SAAT TOMBOL SUBMIT DIKLIK
// ======================================
// Mengecek apakah halaman diakses menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Memverifikasi CSRF Token untuk keamanan form
    verifyCsrf();
    // Mengambil data nama dari form
    $nama = trim($_POST['nama'] ?? '');
    // Mengambil data email dari form
    $email = trim($_POST['email'] ?? '');
    // Mengambil isi pesan dari form
    $pesan = trim($_POST['pesan'] ?? '');
    // Memastikan semua field terisi
    if ($nama && $email && $pesan) {
        // Jika user login, ambil id customer
        // Jika belum login maka null
        $custId = isLoggedIn()
            ? currentCustomer()['id']
            : null;
        // Menyiapkan query insert pesan customer service
        $stmt = $pdo->prepare(
            "INSERT INTO cs_messages
            (
                customer_id,
                nama_pengirim,
                email_pengirim,
                pesan
            )
            VALUES (?,?,?,?)"
        );
        // Menjalankan query insert
        $stmt->execute([
            $custId,
            $nama,
            $email,
            $pesan
        ]);
        // Menampilkan notifikasi sukses
        setFlash(
            'success',
            'Pesan Anda telah terkirim! Kami akan membalas segera.'
        );
        // Redirect kembali ke halaman kontak
        redirect('public/kontak.php');
    } else {
        // Jika ada field kosong
        setFlash(
            'error',
            'Semua kolom wajib diisi.'
        );
    }
}
// Memanggil header website
require_once dirname(__DIR__) . '/src/includes/header.php';
// Mengambil data customer yang sedang login
$customer = currentCustomer();
?>
<!-- ======================================
     HEADER HALAMAN
====================================== -->
<div class="container py-5">
    <!-- Judul halaman -->
    <div class="text-center mb-5">
        <span class="section-badge">
            <i class="bi bi-telephone me-1"></i>
            Hubungi Kami
        </span>
        <h1 class="section-title">
            Kontak & Customer Service
        </h1>
        <p class="text-muted">
            Ada pertanyaan?
            Kami siap membantu Anda
        </p>
    </div>
    <!-- Layout 2 kolom -->
    <div class="row g-5">
        <!-- ======================================
             KOLOM KIRI : INFORMASI BENGKEL
        ======================================= -->
        <div class="col-lg-4">
            <h5 class="fw-bold mb-4">
                Informasi Bengkel
            </h5>
            <!-- ======================
                 ALAMAT
            ======================= -->
            <div class="d-flex gap-3 mb-4">
                <div class="flex-shrink-0
                            rounded-circle
                            bg-warning
                            bg-opacity-10
                            d-flex
                            align-items-center
                            justify-content-center"
                     style="width:44px;height:44px">
                    <i class="bi bi-geo-alt-fill text-warning fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold">
                        Alamat
                    </div>
                    <!-- Mengambil alamat dari file .env -->
                    <div class="text-muted small">
                        <?= e(
                            env(
                                'BENGKEL_ALAMAT',
                                'Jl. Contoh No. 1, Surakarta'
                            )
                        ) ?>
                    </div>
                </div>
            </div>
            <!-- ======================
                 WHATSAPP
            ======================= -->
            <div class="d-flex gap-3 mb-4">
                <div class="flex-shrink-0
                            rounded-circle
                            bg-success
                            bg-opacity-10
                            d-flex
                            align-items-center
                            justify-content-center"
                     style="width:44px;height:44px">
                    <i class="bi bi-whatsapp text-success fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold">
                        WhatsApp
                    </div>
                    <!-- Link menuju WhatsApp -->
                    <a
                        href="https://wa.me/<?= e(env('WA_NUMBER','89503344684')) ?>"
                        target="_blank"
                        class="text-success small"
                    >
                        +<?= e(env('WA_NUMBER','89503344684')) ?>
                    </a>
                </div>
            </div>
            <!-- ======================
                 JAM OPERASIONAL
            ======================= -->
            <div class="d-flex gap-3 mb-4">
                <div class="flex-shrink-0
                            rounded-circle
                            bg-primary
                            bg-opacity-10
                            d-flex
                            align-items-center
                            justify-content-center"
                     style="width:44px;height:44px">
                    <i class="bi bi-clock-fill text-primary fs-5"></i>
                </div>
                <div>
                    <div class="fw-semibold">
                        Jam Operasional
                    </div>
                    <div class="text-muted small">
                        <?= e(
                            env(
                                'BENGKEL_JAM_BUKA',
                                'Senin - Sabtu, 08.00 - 17.00 WIB'
                            )
                        ) ?>
                    </div>
                    <!-- Informasi hari libur -->
                    <span class="badge bg-danger-subtle text-danger small">
                        Minggu: Tutup
                    </span>
                </div>
            </div>
            <!-- Tombol WhatsApp -->
            <a
                href="https://wa.me/<?= e(env('WA_NUMBER','89503344684')) ?>?text=Halo, saya ingin bertanya tentang layanan bengkel"
                target="_blank"
                class="btn btn-success w-100 mb-3"
            >
                <i class="bi bi-whatsapp me-2"></i>
                Chat via WhatsApp
            </a>
            <!-- ======================================
                 OPENSTREETMAP
            ======================================= -->
            <!-- Container peta -->
            <div class="map-embed shadow-sm mt-4">
                <!-- Menampilkan lokasi bengkel menggunakan OpenStreetMap -->
                <iframe
                    src="https://www.openstreetmap.org/export/embed.html?bbox=110.7050%2C-7.7050%2C110.7250%2C-7.6930&amp;layer=mapnik&amp;marker=-7.6994%2C110.7144"
                    width="100%"
                    height="350"
                    style="border:0"
                    loading="lazy"
                    title="Lokasi Arm Garage">
                </iframe>
            </div>
        </div>
        <!-- ======================================
             KOLOM KANAN : FORM PESAN
        ======================================= -->
        <div class="col-lg-8">
            <!-- Card form -->
            <div class="card border-0 shadow-sm p-4">
                <!-- Judul form -->
                <h5 class="fw-bold mb-1">
                    Kirim Pesan
                </h5>
                <!-- Deskripsi form -->
                <p class="text-muted small mb-4">
                    Kami akan membalas pesan Anda
                    melalui email atau WhatsApp
                </p>
                <!-- Form kirim pesan -->
                <form method="POST">
                    <!-- Token keamanan CSRF -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= csrfToken() ?>"
                    >
                    <div class="row g-3">
                        <!-- ======================
                             NAMA
                        ======================= -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">
                                Nama Lengkap
                                <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                name="nama"
                                class="form-control"
                                <!-- Jika user login,
                                     nama otomatis terisi -->
                                value="<?= e($customer['nama'] ?? '') ?>"
                                placeholder="Nama Anda"
                                required
                            >
                        </div>
                        <!-- ======================
                             EMAIL
                        ======================= -->
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">
                                Email
                                <span class="text-danger">*</span>
                            </label>
                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                <!-- Email otomatis terisi
                                     jika user login -->
                                value="<?= e($customer['email'] ?? '') ?>"
                                placeholder="email@contoh.com"
                                required
                            >
                        </div>
                        <!-- ======================
                             PESAN
                        ======================= -->
                        <div class="col-12">
                            <label class="form-label fw-semibold small">
                                Pesan / Pertanyaan
                                <span class="text-danger">*</span>
                            </label>
                            <textarea
                                name="pesan"
                                rows="5"
                                class="form-control"
                                placeholder="Tulis pesan atau pertanyaan Anda di sini..."
                                required>
                            </textarea>
                        </div>
                        <!-- ======================
                             TOMBOL SUBMIT
                        ======================= -->
                        <div class="col-12">
                            <button
                                type="submit"
                                class="btn btn-primary px-4"
                            >
                                <i class="bi bi-send me-2"></i>
                                Kirim Pesan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <!-- ======================================
                 FAQ (PERTANYAAN UMUM)
            ======================================= -->
            <h5 class="fw-bold mt-5 mb-3">
                Pertanyaan Umum (FAQ)
            </h5>
            <!-- Accordion Bootstrap -->
            <div class="accordion" id="faqAccordion">
                <?php
                // Array daftar FAQ
                $faqs = [
                    [
                        'Bagaimana cara booking servis?',
                        'Daftar akun terlebih dahulu, lalu masuk ke menu Booking Servis.'
                    ],
                    [
                        'Apakah ada biaya tambahan selain estimasi?',
                        'Estimasi harga hanya perkiraan dan dapat berubah sesuai kondisi kendaraan.'
                    ],
                    [
                        'Metode pembayaran apa yang diterima?',
                        'Transfer Bank, E-Wallet, dan pembayaran tunai.'
                    ],
                    [
                        'Berapa lama waktu servis?',
                        'Tergantung jenis layanan yang dipilih.'
                    ],
                    [
                        'Apakah bisa membatalkan booking?',
                        'Bisa selama status booking belum diproses.'
                    ],
                ];
                // Perulangan seluruh FAQ
                foreach ($faqs as $i => [$q, $a]):
                ?>
                <div class="accordion-item border mb-2 rounded overflow-hidden">
                    <!-- Header FAQ -->
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button <?= $i > 0 ? 'collapsed' : '' ?> fw-semibold"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#faq<?= $i ?>"
                        >
                            <!-- Pertanyaan -->
                            <?= e($q) ?>
                        </button>
                    </h2>
                    <!-- Isi jawaban -->
                    <div
                        id="faq<?= $i ?>"
                        class="accordion-collapse collapse <?= $i === 0 ? 'show' : '' ?>"
                        data-bs-parent="#faqAccordion"
                    >
                        <div class="accordion-body text-muted">
                            <!-- Jawaban -->
                            <?= e($a) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<!-- ======================================
     FOOTER WEBSITE
====================================== -->
<?php
// Memanggil footer website
// Biasanya berisi:
//
// - Footer halaman
// - Script Bootstrap
// - JavaScript tambahan
// - Penutup tag body dan html
//
require_once dirname(__DIR__) . '/src/includes/footer.php';

?>