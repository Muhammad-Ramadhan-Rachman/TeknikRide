<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['complaint_id'] ?? null, FILTER_VALIDATE_INT);
    $status = (string)($_POST['status'] ?? '');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid.';
    elseif (!$id || !in_array($status, ['open','in_review','closed'], true)) $errors[] = 'Data perubahan status tidak valid.';
    else {
        $update = $pdo->prepare('UPDATE complaints SET status=:status WHERE id=:id');
        $update->execute(['status' => $status, 'id' => $id]);
        flash('success', 'Status keluhan diperbarui.');
        redirect('admin/complaints.php');
    }
}
$query = $pdo->query(
    'SELECT c.id, c.order_id, c.message, c.status, c.created_at, u.full_name, u.email
     FROM complaints c JOIN users u ON u.id=c.user_id
     ORDER BY FIELD(c.status, "open","in_review","closed"), c.created_at DESC LIMIT 300'
);
$complaints = $query->fetchAll();
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'admin/dashboard.php'],
    ['label' => 'Pengguna', 'path' => 'admin/users.php'],
    ['label' => 'Verifikasi driver', 'path' => 'admin/drivers.php'],
    ['label' => 'Driver online', 'path' => 'admin/locations.php'],
    ['label' => 'Pesanan', 'path' => 'admin/orders.php'],
    ['label' => 'Tarif', 'path' => 'admin/tariffs.php'],
    ['label' => 'Keluhan', 'path' => 'admin/complaints.php'],
    ['label' => 'Laporan', 'path' => 'admin/reports.php'],
];
$activePage = 'admin/complaints.php';
$pageTitle = 'Keluhan';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Keluhan masuk</h1><p>Tinjau dan perbarui status keluhan dari pengguna.</p></div></div>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <?php if (!$complaints): ?><div class="empty-state">Belum ada keluhan.</div><?php else: ?><div class="form-grid"><?php foreach ($complaints as $complaint): ?><article class="card">
        <span class="badge"><?= e($complaint['status']) ?> · <?= e($complaint['created_at']) ?></span><h2><?= e($complaint['full_name']) ?></h2><p><?= e($complaint['email']) ?><?= $complaint['order_id'] ? ' · Pesanan #' . (int)$complaint['order_id'] : '' ?></p><p><?= nl2br(e($complaint['message'])) ?></p>
        <form class="inline-actions" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="complaint_id" value="<?= (int)$complaint['id'] ?>"><div class="field"><label for="complaint-status-<?= (int)$complaint['id'] ?>">Status</label><select id="complaint-status-<?= (int)$complaint['id'] ?>" name="status"><option value="open"<?= $complaint['status'] === 'open' ? ' selected' : '' ?>>Open</option><option value="in_review"<?= $complaint['status'] === 'in_review' ? ' selected' : '' ?>>Dalam tinjauan</option><option value="closed"<?= $complaint['status'] === 'closed' ? ' selected' : '' ?>>Selesai</option></select></div><button class="button button-primary" type="submit">Simpan</button></form>
    </article><?php endforeach; ?></div><?php endif; ?>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
