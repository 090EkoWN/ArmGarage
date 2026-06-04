<?php
$appName  = env('APP_NAME', 'Bengkel Arm Garage');
$waNumber = env('WA_NUMBER', '6281234567890');
$alamat   = env('BENGKEL_ALAMAT', 'Jl. Contoh No. 1, Surakarta');
$jamBuka  = env('BENGKEL_JAM_BUKA', 'Senin - Sabtu, 08.00 - 17.00 WIB');
?>
<footer class="footer bg-dark text-light mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-wrench-adjustable-circle-fill text-warning fs-3"></i>
                    <h5 class="mb-0 fw-bold"><?= e($appName) ?></h5>
                </div>
                <p class="text-secondary small">Bengkel terpercaya di Surakarta. Melayani servis motor dan mobil dengan teknisi berpengalaman.</p>
                <a href="https://wa.me/<?= e($waNumber) ?>" target="_blank" class="btn btn-success btn-sm mt-1">
                    <i class="bi bi-whatsapp me-1"></i>Chat di WhatsApp
                </a>
            </div>
            <div class="col-md-3">
                <h6 class="fw-semibold text-warning mb-3">Menu</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= url('public/index.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Beranda</a></li>
                    <li><a href="<?= url('public/layanan.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Layanan Servis</a></li>
                    <li><a href="<?= url('public/sparepart.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Sparepart</a></li>
                    <li><a href="<?= url('public/kontak.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Kontak</a></li>
                    <li><a href="<?= url('src/pages/auth/login.php') ?>"><i class="bi bi-chevron-right me-1 small"></i>Login / Daftar</a></li>
                </ul>
            </div>
            <div class="col-md-5">
                <h6 class="fw-semibold text-warning mb-3">Informasi Bengkel</h6>
                <ul class="list-unstyled text-secondary small">
                    <li class="mb-2 d-flex gap-2">
                        <i class="bi bi-geo-alt-fill text-warning mt-1 flex-shrink-0"></i>
                        <span><?= e($alamat) ?></span>
                    </li>
                    <li class="mb-2 d-flex gap-2">
                        <i class="bi bi-clock-fill text-warning mt-1 flex-shrink-0"></i>
                        <span><?= e($jamBuka) ?></span>
                    </li>
                    <li class="mb-2 d-flex gap-2">
                        <i class="bi bi-whatsapp text-warning mt-1 flex-shrink-0"></i>
                        <span>+<?= e($waNumber) ?></span>
                    </li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <p class="text-secondary small mb-0">&copy; <?= date('Y') ?> <?= e($appName) ?>. All rights reserved.</p>
            <p class="text-secondary small mb-0">Dibuat untuk Tugas Pemrograman Web</p>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/public/js/main.js"></script>
</body>
</html>
