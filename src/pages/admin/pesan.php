<?php
$pageTitle = 'Pesan Customer Service';
require_once dirname(__DIR__, 3) . '/src/includes/admin_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'balas') {
        $id     = (int)$_POST['message_id'];
        $balasan= trim($_POST['balasan_admin'] ?? '');
        if ($balasan) {
            $pdo->prepare("UPDATE cs_messages SET balasan_admin=?, status='dibalas', replied_at=NOW() WHERE id=?")
                ->execute([$balasan, $id]);
            setFlash('success', 'Balasan berhasil dikirim.');
        } else {
            setFlash('error', 'Balasan tidak boleh kosong.');
        }
        redirect('src/pages/admin/pesan.php?id=' . $id);
    }

    if ($action === 'baca') {
        $id = (int)$_POST['message_id'];
        $pdo->prepare("UPDATE cs_messages SET status='dibaca' WHERE id=? AND status='belum_dibaca'")->execute([$id]);
        redirect('src/pages/admin/pesan.php?id=' . $id);
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['message_id'];
        $pdo->prepare("DELETE FROM cs_messages WHERE id=?")->execute([$id]);
        setFlash('success', 'Pesan dihapus.');
        redirect('src/pages/admin/pesan.php');
    }
}

$filterStatus = $_GET['status'] ?? '';
$selectedId   = (int)($_GET['id'] ?? 0);

$where  = "WHERE 1=1";
$params = [];
if ($filterStatus) { $where .= " AND m.status=?"; $params[] = $filterStatus; }

$stmt = $pdo->prepare("
    SELECT m.*, c.nama AS customer_account
    FROM cs_messages m
    LEFT JOIN customers c ON c.id = m.customer_id
    $where
    ORDER BY FIELD(m.status,'belum_dibaca','dibaca','dibalas'), m.created_at DESC
");
$stmt->execute($params);
$messages = $stmt->fetchAll();

// Mark as read if selected
$detailMsg = null;
if ($selectedId) {
    $dm = $pdo->prepare("SELECT m.*, c.nama AS customer_account, c.no_telp FROM cs_messages m LEFT JOIN customers c ON c.id=m.customer_id WHERE m.id=?");
    $dm->execute([$selectedId]);
    $detailMsg = $dm->fetch();

    // Auto-mark dibaca
    if ($detailMsg && $detailMsg['status'] === 'belum_dibaca') {
        $pdo->prepare("UPDATE cs_messages SET status='dibaca' WHERE id=?")->execute([$selectedId]);
        $detailMsg['status'] = 'dibaca';
    }
}

$counts = [
    'belum_dibaca' => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='belum_dibaca'")->fetchColumn(),
    'dibaca'       => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='dibaca'")->fetchColumn(),
    'dibalas'      => $pdo->query("SELECT COUNT(*) FROM cs_messages WHERE status='dibalas'")->fetchColumn(),
];
?>

<div class="page-header">
    <h4><i class="bi bi-chat-dots me-2"></i>Pesan Customer Service</h4>
</div>

<!-- FILTER TABS -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <a href="?" class="btn btn-sm <?= !$filterStatus?'btn-dark':'btn-outline-secondary' ?>">
        Semua <span class="badge bg-secondary ms-1"><?= array_sum($counts) ?></span>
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
    <!-- DAFTAR PESAN -->
    <div class="col-lg-5">
        <div class="admin-table" style="max-height:calc(100vh - 220px);overflow-y:auto">
            <?php if (empty($messages)): ?>
                <div class="p-4 text-center text-muted small">Tidak ada pesan</div>
            <?php endif; ?>
            <?php foreach ($messages as $m): ?>
            <a href="?id=<?= $m['id'] ?>&status=<?= urlencode($filterStatus) ?>"
               class="d-block text-decoration-none border-bottom p-3 <?= $m['id']==$selectedId?'bg-primary bg-opacity-10':'' ?> <?= $m['status']==='belum_dibaca'?'bg-danger bg-opacity-5':'' ?> hover-bg">
                <div class="d-flex align-items-start gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:36px;height:36px;background:#f1f4f9;font-size:14px;font-weight:700;color:#6c757d">
                        <?= strtoupper(substr($m['nama_pengirim'],0,1)) ?>
                    </div>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-semibold small text-dark"><?= e($m['nama_pengirim']) ?></span>
                            <?= statusBadge($m['status']) ?>
                            <?php if ($m['status']==='belum_dibaca'): ?>
                                <span class="ms-auto"><i class="bi bi-circle-fill text-danger" style="font-size:8px"></i></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted text-truncate" style="font-size:12px"><?= e(substr($m['pesan'],0,60)) ?>...</div>
                        <div class="text-muted" style="font-size:11px"><?= tglIndo($m['created_at']) ?></div>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- DETAIL PESAN & BALAS -->
    <div class="col-lg-7">
        <?php if (!$detailMsg): ?>
            <div class="form-card text-center py-5 text-muted">
                <i class="bi bi-chat-left-dots fs-1 d-block mb-3"></i>
                <p>Pilih pesan untuk melihat detail dan membalas</p>
            </div>
        <?php else: ?>
        <div class="form-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h6 class="fw-bold mb-0"><?= e($detailMsg['nama_pengirim']) ?></h6>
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
                    <?= statusBadge($detailMsg['status']) ?>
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

            <!-- PESAN CUSTOMER -->
            <div class="p-3 rounded-3 mb-4" style="background:#f8f9fa;border-left:3px solid #0d6efd">
                <div class="text-muted small mb-1">Pesan dari Customer:</div>
                <p class="mb-0"><?= nl2br(e($detailMsg['pesan'])) ?></p>
            </div>

            <!-- BALASAN SEBELUMNYA -->
            <?php if ($detailMsg['balasan_admin']): ?>
            <div class="p-3 rounded-3 mb-4" style="background:#d1fae5;border-left:3px solid #10b981">
                <div class="text-muted small mb-1">Balasan Admin (<?= tglIndo($detailMsg['replied_at']) ?>):</div>
                <p class="mb-0"><?= nl2br(e($detailMsg['balasan_admin'])) ?></p>
            </div>
            <?php endif; ?>

            <!-- FORM BALAS -->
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
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-send me-2"></i>Kirim Balasan
                    </button>
                    <?php if ($detailMsg['email_pengirim']): ?>
                    <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/','',$detailMsg['no_telp']??'')) ?>"
                       target="_blank" class="btn btn-success">
                        <i class="bi bi-whatsapp me-1"></i>Balas via WA
                    </a>
                    <?php endif; ?>
                </div>
            </form>
            <?php else: ?>
            <div class="alert alert-success small mb-0">
                <i class="bi bi-check-circle me-2"></i>Pesan ini sudah dibalas.
                Anda bisa edit balasan jika diperlukan.
            </div>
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

<?php require_once dirname(__DIR__, 3) . '/src/includes/admin_footer.php'; ?>
