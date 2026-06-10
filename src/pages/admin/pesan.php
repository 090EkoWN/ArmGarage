<?php
$pageTitle = 'Pesan Customer Service'; // Judul halaman
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php'; // Memanggil header admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Proses saat form dikirim
    verifyCsrf(); // Validasi CSRF token
    $action = $_POST['action'] ?? ''; // Ambil aksi yang dipilih

    if ($action === 'balas') { // Proses balas pesan
        $id     = (int)$_POST['message_id']; // ID pesan
        $balasan= trim($_POST['balasan_admin'] ?? ''); // Isi balasan admin
        if ($balasan) {
            $pdo->prepare("UPDATE cs_messages SET balasan_admin=?, status='dibalas', replied_at=NOW() WHERE id=?")
                ->execute([$balasan, $id]); // Simpan balasan dan ubah status menjadi dibalas
        }
        redirect('src/pages/admin/pesan.php?id=' . $id); // Kembali ke detail pesan
    }

    if ($action === 'baca') { // Tandai pesan sudah dibaca
        $id = (int)$_POST['message_id'];
        $pdo->prepare("UPDATE cs_messages SET status='dibaca' WHERE id=? AND status='belum_dibaca'")->execute([$id]); // Update status
        redirect('src/pages/admin/pesan.php?id=' . $id);
    }

    if ($action === 'hapus') { // Hapus pesan
        $id = (int)$_POST['message_id'];
        $pdo->prepare("DELETE FROM cs_messages WHERE id=?")->execute([$id]); // Hapus data pesan
        redirect('src/pages/admin/pesan.php');
    }
}

$filterStatus = $_GET['status'] ?? ''; // Filter status pesan
$selectedId   = (int)($_GET['id'] ?? 0); // ID pesan yang dipilih

$where  = "WHERE 1=1"; // Kondisi awal query
$params = []; // Parameter query
if ($filterStatus) { $where .= " AND m.status=?"; $params[] = $filterStatus; } // Tambahkan filter status

$stmt = $pdo->prepare("
    SELECT m.*, c.nama AS customer_account
    FROM cs_messages m
    LEFT JOIN customers c ON c.id = m.customer_id
    $where
    ORDER BY FIELD(m.status,'belum_dibaca','dibaca','dibalas'), m.created_at DESC
"); // Query daftar pesan customer service
$stmt->execute($params); // Jalankan query
$messages = $stmt->fetchAll(); // Ambil seluruh data pesan

// Detail pesan yang dipilih
$detailMsg = null;
if ($selectedId) {
    $dm = $pdo->prepare("SELECT m.*, c.nama AS customer_account, c.no_telp FROM cs_messages m LEFT JOIN customers c ON c.id=m.customer_id WHERE m.id=?"); // Query detail pesan
    $dm->execute([$selectedId]); // Jalankan query detail
    $detailMsg = $dm->fetch(); // Ambil data detail pesan

    // Otomatis ubah status menjadi dibaca
    if ($detailMsg && $detailMsg['status'] === 'belum_dibaca') {
        $pdo->prepare("UPDATE cs_messages SET status='dibaca' WHERE id=?")->execute([$selectedId]); // Update status
        $detailMsg['status'] = 'dibaca';
    }
}

$counts = [
    'belum_dibaca' => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='belum_dibaca'")->fetchColumn(), // Jumlah pesan belum dibaca
    'dibaca'       => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='dibaca'")->fetchColumn(), // Jumlah pesan dibaca
    'dibalas'      => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='dibalas'")->fetchColumn(), // Jumlah pesan dibalas
];
?>

<div class="page-header"> <!-- Header halaman -->
    <h4><i class="bi bi-chat-dots me-2"></i>Pesan Customer Service</h4>
</div>

<!-- Filter berdasarkan status pesan -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <a href="?" class="btn btn-sm <?= !$filterStatus?'btn-dark':'btn-outline-secondary' ?>">
        Semua <span class="badge bg-secondary ms-1"><?= array_sum($counts) ?></span> <!-- Total seluruh pesan -->
    </a>
    <a href="?status=belum_dibaca" class="btn btn-sm <?= $filterStatus==='belum_dibaca'?'btn-danger':'btn-outline-danger' ?>">
        Belum Dibaca <span class="badge bg-danger ms-1"><?= $counts['belum_dibaca'] ?></span>
    </a>
    <a href="?status=dibaca" class="btn btn-sm <?= $filterStatus==='dibaca'?'btn-warning btn-dark':'btn-outline-warning' ?>">
        Dibaca <span class="badge bg-warning text-dark ms-1"><?= $counts['dibaca'] ?></span>
    </a>
    <a href="?status=dibalas" class="btn btn-sm <?= $filterStatus==='dibalas'?'btn-success':'btn-outline-success' ?>">
        Dibalas <span class="badge bg-success ms-1"><?= $counts['dibalas'] ?></span>
    </a>
</div>

<div class="row g-4">

    <!-- Daftar seluruh pesan -->
    <div class="col-lg-5">
        <div class="admin-table" style="max-height:calc(100vh - 220px);overflow-y:auto">
            <?php if (empty($messages)): ?> <!-- Jika tidak ada pesan -->
                <div class="p-4 text-center text-muted small">Tidak ada pesan</div>
            <?php endif; ?>

            <?php foreach ($messages as $m): ?> <!-- Loop daftar pesan -->
            <a href="?id=<?= $m['id'] ?>&status=<?= urlencode($filterStatus) ?>"
               class="d-block text-decoration-none border-bottom p-3 <?= $m['id']==$selectedId?'bg-primary bg-opacity-10':'' ?> hover-bg">

                <div class="d-flex align-items-start gap-2">

                    <!-- Avatar inisial pengirim -->
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:36px;height:36px;background:#f1f4f9;font-size:14px;font-weight:700;color:#6c757d">
                        <?= strtoupper(substr($m['nama_pengirim'],0,1)) ?>
                    </div>

                    <div class="flex-grow-1 overflow-hidden">

                        <!-- Nama pengirim dan status -->
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-semibold small text-dark"><?= e($m['nama_pengirim']) ?></span>
                            <?= statusBadge($m['status']) ?>
                        </div>

                        <!-- Preview isi pesan -->
                        <div class="text-muted text-truncate" style="font-size:12px"><?= e(substr($m['pesan'],0,60)) ?>...</div>

                        <!-- Tanggal pesan -->
                        <div class="text-muted" style="font-size:11px"><?= tglIndo($m['created_at']) ?></div>

                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Detail pesan dan form balasan -->
    <div class="col-lg-7">

        <?php if (!$detailMsg): ?> <!-- Jika belum memilih pesan -->
            <div class="form-card text-center py-5 text-muted">
                <i class="bi bi-chat-left-dots fs-1 d-block mb-3"></i>
                <p>Pilih pesan untuk melihat detail dan membalas</p>
            </div>

        <?php else: ?>

        <div class="form-card">

            <!-- Header detail pesan -->
            <div class="d-flex justify-content-between align-items-start mb-3">

                <div>
                    <h6 class="fw-bold mb-0"><?= e($detailMsg['nama_pengirim']) ?></h6>

                    <!-- Informasi pengirim -->
                    <div class="text-muted small">
                        <?= e($detailMsg['email_pengirim'] ?? '-') ?>

                        <?php if ($detailMsg['customer_account']): ?>
                            · Akun: <?= e($detailMsg['customer_account']) ?>
                        <?php endif; ?>

                        <?php if ($detailMsg['no_telp']): ?>
                            · <?= e($detailMsg['no_telp']) ?>
                        <?php endif; ?>
                    </div>

                    <div class="text-muted small"><?= tglIndo($detailMsg['created_at']) ?></div>
                </div>

                <div class="d-flex gap-2">

                    <!-- Status pesan -->
                    <?= statusBadge($detailMsg['status']) ?>

                    <!-- Tombol hapus pesan -->
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="message_id" value="<?= $detailMsg['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                            data-confirm="Hapus pesan ini?">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>

                </div>
            </div>

            <!-- Isi pesan customer -->
            <div class="p-3 rounded-3 mb-4" style="background:#f8f9fa;border-left:3px solid #0d6efd">
                <div class="text-muted small mb-1">Pesan dari Customer:</div>
                <p class="mb-0"><?= nl2br(e($detailMsg['pesan'])) ?></p>
            </div>

            <!-- Menampilkan balasan admin sebelumnya -->
            <?php if ($detailMsg['balasan_admin']): ?>
            <div class="p-3 rounded-3 mb-4" style="background:#d1fae5;border-left:3px solid #10b981">
                <div class="text-muted small mb-1">Balasan Admin (<?= tglIndo($detailMsg['replied_at']) ?>):</div>
                <p class="mb-0"><?= nl2br(e($detailMsg['balasan_admin'])) ?></p>
            </div>
            <?php endif; ?>

            <!-- Form balasan admin -->
            <?php if ($detailMsg['status'] !== 'dibalas'): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="balas">
                <input type="hidden" name="message_id" value="<?= $detailMsg['id'] ?>">

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Balasan Admin</label>
                    <textarea name="balasan_admin" rows="4" class="form-control"
                        placeholder="Tulis balasan untuk customer..."><?= e($detailMsg['balasan_admin'] ?? '') ?></textarea>
                    <div class="form-text">Balasan akan tersimpan di database dan bisa dilihat customer saat berkunjung kembali.</div>
                </div>

                <div class="d-flex gap-2 flex-wrap">

                    <!-- Tombol kirim balasan -->
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-send me-2"></i>Kirim Balasan
                    </button>

                    <!-- Tombol balas via WhatsApp -->
                    <?php if ($detailMsg['email_pengirim']): ?>
                    <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/','',$detailMsg['no_telp']??'')) ?>"
                       target="_blank" class="btn btn-success">
                        <i class="bi bi-whatsapp me-1"></i>Balas via WA
                    </a>
                    <?php endif; ?>

                </div>
            </form>

            <?php else: ?> <!-- Jika pesan sudah dibalas -->

            <div class="alert alert-success small mb-0">
                <i class="bi bi-check-circle me-2"></i>Pesan ini sudah dibalas.
                Anda bisa edit balasan jika diperlukan.
            </div>

            <!-- Form edit balasan -->
            <form method="POST" class="mt-3">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="action" value="balas">
                <input type="hidden" name="message_id" value="<?= $detailMsg['id'] ?>">
                <textarea name="balasan_admin" rows="3" class="form-control mb-2"><?= e($detailMsg['balasan_admin']) ?></textarea>
                <button type="submit" class="btn btn-outline-primary btn-sm px-3">
                    <i class="bi bi-pencil me-1"></i>Update Balasan
                </button>
            </form>

            <?php endif; ?>

        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; // Memanggil footer admin ?>