<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim((string)($_POST['message'] ?? ''));
    $rawOrderId = (string)($_POST['order_id'] ?? '');
    $orderId = $rawOrderId === '' ? null : filter_var($rawOrderId, FILTER_VALIDATE_INT);
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid.';
    if (mb_strlen($message) < 5 || mb_strlen($message) > 2000) $errors[] = 'Keluhan harus berisi 5–2000 karakter.';
    if ($rawOrderId !== '' && !$orderId) $errors[] = 'Nomor pesanan tidak valid.';
    if (!$errors && $orderId) {
        $owned = $pdo->prepare('SELECT id FROM orders WHERE id=:order AND passenger_id=:user');
        $owned->execute(['order' => $orderId, 'user' => $user['id']]);
        if (!$owned->fetch()) $errors[] = 'Pesanan tersebut tidak ditemukan di akun Anda.';
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare('INSERT INTO complaints (user_id, order_id, message) VALUES (:user, :order, :message)');
            $insert->execute(['user' => $user['id'], 'order' => $orderId, 'message' => $message]);
            $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1");
            $notify = $pdo->prepare('INSERT INTO notifications (user_id, type, message) VALUES (:user, "complaint", "Keluhan baru menunggu tindak lanjut.")');
            foreach ($admins as $admin) $notify->execute(['user' => $admin['id']]);
            $pdo->commit();
            flash('success', 'Keluhan berhasil dikirim kepada admin.');
            redirect('passenger/complaints.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('TeknikRide complaint submission failed: ' . $exception->getMessage());
            $errors[] = 'Keluhan belum dapat dikirim.';
        }
    }
}
$ordersQuery = $pdo->prepare('SELECT id, created_at FROM orders WHERE passenger_id=:user ORDER BY created_at DESC LIMIT 100');
$ordersQuery->execute(['user' => $user['id']]);
$orders = $ordersQuery->fetchAll();
$complaintsQuery = $pdo->prepare('SELECT c.id, c.order_id, c.message, c.status, c.created_at FROM complaints c WHERE c.user_id=:user ORDER BY c.created_at DESC LIMIT 100');
$complaintsQuery->execute(['user' => $user['id']]);
$complaints = $complaintsQuery->fetchAll();
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Pesan perjalanan', 'path' => 'passenger/booking.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Daftar pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
    ['label' => 'Profil', 'path' => 'passenger/profile.php'],
];
$activePage = 'passenger/complaints.php';
$pageTitle = 'Keluhan';
$pageCss = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Penumpang</span><h1>Keluhan dan bantuan</h1><p>Kirim informasi kepada admin dan pantau status tindak lanjutnya.</p></div></div>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <form class="card form-grid complaint-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="order_id">Pesanan terkait (opsional)</label><select id="order_id" name="order_id"><option value="">Tidak terkait pesanan</option><?php foreach ($orders as $order): ?><option value="<?= (int)$order['id'] ?>">Pesanan #<?= (int)$order['id'] ?> · <?= e($order['created_at']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="message">Ceritakan keluhan</label><textarea id="message" name="message" rows="5" minlength="5" maxlength="2000" required></textarea></div>
        <button class="button button-primary" type="submit">Kirim keluhan</button>
    </form>
    <h2 class="dashboard-section-gap">Keluhan saya</h2>
    <?php if (!$complaints): ?><div class="empty-state">Belum ada keluhan.</div><?php else: ?><div class="form-grid"><?php foreach ($complaints as $complaint): ?><article class="card"><span class="badge"><?= e($complaint['status']) ?> · <?= e($complaint['created_at']) ?></span><?php if ($complaint['order_id']): ?><p>Pesanan #<?= (int)$complaint['order_id'] ?></p><?php endif; ?><p><?= nl2br(e($complaint['message'])) ?></p></article><?php endforeach; ?></div><?php endif; ?>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
