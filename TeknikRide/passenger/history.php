<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$query = $pdo->prepare(
    'SELECT o.id, o.pickup_label, o.dropoff_label, o.distance_km, o.total_fare, o.status, o.created_at,
            p.status AS payment_status
     FROM orders o LEFT JOIN payments p ON p.order_id=o.id
     WHERE o.passenger_id=:passenger ORDER BY o.created_at DESC LIMIT 100'
);
$query->execute(['passenger' => $user['id']]);
$orders = $query->fetchAll();
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Pesan perjalanan', 'path' => 'passenger/booking.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Daftar pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
    ['label' => 'Profil', 'path' => 'passenger/profile.php'],
];
$activePage = 'passenger/history.php';
$pageTitle = 'Riwayat Penumpang';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Penumpang</span><h1>Riwayat perjalanan</h1></div><a class="button button-primary" href="<?= e(app_url('passenger/booking.php')) ?>">Pesan perjalanan</a></div>
    <?php if (!$orders): ?><div class="empty-state">Belum ada riwayat perjalanan.</div><?php else: ?>
    <div class="card table-wrap"><table class="data-table"><thead><tr><th>Perjalanan</th><th>Jarak</th><th>Tarif</th><th>Status</th><th>Pembayaran</th><th>Tanggal</th><th></th></tr></thead><tbody>
    <?php foreach ($orders as $order): ?><tr><td><?= e($order['pickup_label']) ?> → <?= e($order['dropoff_label']) ?></td><td><?= e($order['distance_km']) ?> km</td><td>Rp <?= number_format((float)$order['total_fare'], 0, ',', '.') ?></td><td><?= e($order['status']) ?></td><td><?= e($order['payment_status'] ?? 'unpaid') ?> · cash</td><td><?= e($order['created_at']) ?></td><td><a href="<?= e(app_url('passenger/tracking.php?order=' . (int)$order['id'])) ?>">Detail</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
