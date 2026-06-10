<?php
require_once dirname(__DIR__, 3) . '/src/config/database.php'; // Memanggil konfigurasi database
require_once dirname(__DIR__, 3) . '/src/includes/helpers.php'; // Memanggil helper function
requireLogin(); // Memastikan user sudah login

$pdo    = getDB(); // Membuat koneksi database
$custId = currentCustomer()['id']; // Mengambil ID customer dari session
$stmt   = $pdo->prepare("SELECT * FROM customers WHERE id = ?"); // Query data customer
$stmt->execute([$custId]); // Menjalankan query
$cust = $stmt->fetch(); // Mengambil data customer

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Jika form dikirim
    verifyCsrf(); // Validasi CSRF Token
    $action = $_POST['action'] ?? 'profil'; // Menentukan aksi form

    if ($action === 'profil') { // Proses update profil
        $nama    = trim($_POST['nama'] ?? ''); // Nama pelanggan
        $no_telp = trim($_POST['no_telp'] ?? ''); // Nomor telepon
        $alamat  = trim($_POST['alamat'] ?? ''); // Alamat
        $plat    = strtoupper(trim($_POST['plat_nomor'] ?? '')); // Plat nomor huruf besar
        $jenis   = $_POST['jenis_kendaraan'] ?? 'motor'; // Jenis kendaraan
        $merek   = trim($_POST['merek_kendaraan'] ?? ''); // Merek kendaraan
        $tahun   = (int)($_POST['tahun_kendaraan'] ?? 0); // Tahun kendaraan

        if (!$nama || !$no_telp || !$plat) { // Validasi field wajib
            setFlash('error', 'Nama, no. telepon, dan plat nomor wajib diisi.');
        } else {
            $upd = $pdo->prepare("UPDATE customers SET nama=?,no_telp=?,alamat=?,plat_nomor=?,jenis_kendaraan=?,merek_kendaraan=?,tahun_kendaraan=? WHERE id=?"); // Query update profil
            $upd->execute([$nama, $no_telp, $alamat, $plat, $jenis, $merek, $tahun ?: null, $custId]); // Simpan perubahan

            $_SESSION['customer']['nama'] = $nama; // Update nama di session
            setFlash('success', 'Profil berhasil diperbarui.'); // Pesan sukses
            redirect('src/pages/user/profil.php'); // Reload halaman profil
        }
    }

    if ($action === 'password') { // Proses ganti password
        $oldPass = $_POST['old_password'] ?? ''; // Password lama
        $newPass = $_POST['new_password'] ?? ''; // Password baru
        $confPass= $_POST['confirm_password'] ?? ''; // Konfirmasi password

        if (!password_verify($oldPass, $cust['password'])) { // Cek password lama
            setFlash('error', 'Password lama tidak sesuai.');
        } elseif (strlen($newPass) < 6) { // Cek panjang password
            setFlash('error', 'Password baru minimal 6 karakter.');
        } elseif ($newPass !== $confPass) { // Cek konfirmasi password
            setFlash('error', 'Konfirmasi password tidak cocok.');
        } else {
            $hash = password_hash($newPass, PASSWORD_BCRYPT); // Enkripsi password baru
            $pdo->prepare("UPDATE customers SET password=? WHERE id=?")->execute([$hash, $custId]); // Simpan password baru
            setFlash('success', 'Password berhasil diperbarui.'); // Pesan sukses
            redirect('src/pages/user/profil.php'); // Reload halaman profil
        }
    }
}

$pageTitle = 'Profil Saya'; // Judul halaman
require_once dirname(__DIR__, 3) . '/src/includes/header.php'; // Memanggil header
?>

<div class="container py-4" style="max-width:640px"> <!-- Container utama -->
    <h4 class="fw-bold mb-4"><i class="bi bi-person-gear text-primary me-2"></i>Profil Saya</h4> <!-- Judul halaman -->

    <div class="card border-0 shadow-sm p-4 mb-4"> <!-- Card edit profil -->
        <h6 class="fw-bold mb-4">Data Diri & Kendaraan</h6>
        <form method="POST"> <!-- Form update profil -->
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"> <!-- Token keamanan -->
            <input type="hidden" name="action" value="profil"> <!-- Penanda aksi profil -->

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama" class="form-control" value="<?= e($cust['nama']) ?>" required> <!-- Input nama -->
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">No. Telepon <span class="text-danger">*</span></label>
                    <input type="tel" name="no_telp" class="form-control" value="<?= e($cust['no_telp']) ?>" required> <!-- Input telepon -->
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold small">Alamat</label>
                    <textarea name="alamat" rows="2" class="form-control"><?= e($cust['alamat'] ?? '') ?></textarea> <!-- Input alamat -->
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Plat Nomor <span class="text-danger">*</span></label>
                    <input type="text" name="plat_nomor" class="form-control" value="<?= e($cust['plat_nomor']) ?>" style="text-transform:uppercase" required> <!-- Input plat nomor -->
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Jenis Kendaraan</label>
                    <input type="hidden" name="jenis_kendaraan" value="motor"> <!-- Jenis kendaraan tetap motor -->
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Merek Motor</label>
                    <input type="text" name="merek_kendaraan" class="form-control" value="<?= e($cust['merek_kendaraan'] ?? '') ?>"> <!-- Input merek motor -->
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Tahun</label>
                    <input type="number" name="tahun_kendaraan" class="form-control" value="<?= e($cust['tahun_kendaraan'] ?? '') ?>" min="1990" max="<?= date('Y') ?>"> <!-- Input tahun kendaraan -->
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-save me-1"></i>Simpan Perubahan
                    </button> <!-- Tombol simpan profil -->
                </div>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm p-4"> <!-- Card ganti password -->
        <h6 class="fw-bold mb-4">Ganti Password</h6>

        <form method="POST"> <!-- Form ganti password -->
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>"> <!-- Token keamanan -->
            <input type="hidden" name="action" value="password"> <!-- Penanda aksi password -->

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small">Password Lama</label>
                    <input type="password" name="old_password" class="form-control" required> <!-- Input password lama -->
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Password Baru</label>
                    <input type="password" name="new_password" class="form-control" placeholder="Min. 6 karakter" required> <!-- Input password baru -->
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required> <!-- Input konfirmasi password -->
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-warning px-4">
                        <i class="bi bi-lock me-1"></i>Ganti Password
                    </button> <!-- Tombol ganti password -->
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/footer.php'; // Memanggil footer ?>