<?php
// Mengambil nama aplikasi dari file .env
$appName  = env('APP_NAME', 'Bengkel Arm Garage');
// Mengambil nomor WhatsApp dari file .env
$waNumber = env('WA_NUMBER', '089503344684');
// Mengambil alamat bengkel dari file .env
$alamat   = env('BENGKEL_ALAMAT','Jl. Pedan-Karangdowo');
// Mengambil jam operasional bengkel dari file .env
$jamBuka  = env('BENGKEL_JAM_BUKA', 'Senin - Sabtu, 08.00 - 17.00 WIB');
?>
<!-- Footer website -->
<footer class="footer bg-dark text-light mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row g-4">
            <!-- Kolom informasi utama bengkel -->
            <div class="col-md-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <!-- Icon logo bengkel -->
                    <i class="bi bi-wrench-adjustable-circle-fill text-warning fs-3"></i>
                    <!-- Nama aplikasi/bengkel -->
                    <h5 class="mb-0 fw-bold"><?= e($appName) ?></h5>
                </div>
                <!-- Deskripsi singkat bengkel -->
                <p class="text-secondary small">Bengkel terpercaya di Surakarta. Melayani servis motor dengan teknisi berpengalaman.</p>
                <!-- Tombol menuju WhatsApp -->
                <a href="https://wa.me/<?= e($waNumber) ?>" target="_blank" class="btn btn-success btn-sm mt-1">
                    <i class="bi bi-whatsapp me-1"></i>Chat di WhatsApp
                </a>
            </div>
            <!-- Kolom menu navigasi -->
            <div class="col-md-3">
                <h6 class="fw-semibold text-warning mb-3">Menu</h6>
                <ul class="list-unstyled footer-links">
                    <!-- Link menuju halaman beranda -->
                    <li><a href="<?= url('public/index.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Beranda</a></li>
                    <!-- Link menuju halaman layanan -->
                    <li><a href="<?= url('public/layanan.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Layanan Servis</a></li>
                    <!-- Link menuju halaman sparepart -->
                    <li><a href="<?= url('public/sparepart.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Sparepart</a></li>
                    <!-- Link menuju halaman kontak -->
                    <li><a href="<?= url('public/kontak.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Kontak</a></li>
                    <!-- Link menuju halaman login dan registrasi -->
                    <li><a href="<?= url('src/pages/auth/login.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Login / Daftar</a></li>
                </ul>
            </div>
            <!-- Kolom informasi kontak bengkel -->
            <div class="col-md-5">
                <h6 class="fw-semibold text-warning mb-3">Informasi Bengkel</h6>
                <ul class="list-unstyled text-secondary small">
                    <!-- Menampilkan alamat bengkel -->
                    <li class="mb-2 d-flex gap-2">
                        <i class="bi bi-geo-alt-fill text-warning mt-1 flex-shrink-0"></i>
                        <span><?= e($alamat) ?></span>
                    </li>
                    <!-- Menampilkan jam operasional -->
                    <li class="mb-2 d-flex gap-2">
                        <i class="bi bi-clock-fill text-warning mt-1 flex-shrink-0"></i>
                        <span><?= e($jamBuka) ?></span>
                    </li>
                    <!-- Menampilkan nomor WhatsApp -->
                    <li class="mb-2 d-flex gap-2">
                        <i class="bi bi-whatsapp text-warning mt-1 flex-shrink-0"></i>
                        <span>+<?= e($waNumber) ?></span>
                    </li>
                </ul>
            </div>
        </div>
        <!-- Garis pemisah footer -->
        <hr class="border-secondary my-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <!-- Copyright website -->
            <p class="text-secondary small mb-0">&copy; <?= date('Y') ?> <?= e($appName) ?>. All rights reserved.</p>
            <div class="d-flex align-items-center gap-3">
                <!-- Keterangan tugas -->
                <p class="text-secondary small mb-0">Dibuat untuk Tugas Pemrograman Web</p>
                <!-- Link login admin tersembunyi -->
                <a href="<?= url('src/pages/auth/admin_login.php') ?>"
                   class="text-secondary mb-0"
                   style="font-size:11px;opacity:.4;text-decoration:none"
                   title="Admin">
                    <i class="bi bi-shield-lock me-1"></i>Admin
                </a>
            </div>
        </div>
    </div>
</footer>

<!-- Memanggil Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Memanggil file JavaScript utama website -->
<script src="<?= BASE_URL ?>/public/js/main.js"></script>

<!-- Menutup tag body -->
</body>

<!-- Menutup dokumen HTML -->
</html>
