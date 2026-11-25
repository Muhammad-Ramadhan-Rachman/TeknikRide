<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$profileQuery = $pdo->prepare('SELECT id FROM driver_profiles WHERE user_id=:id AND status="approved"');
$profileQuery->execute(['id' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) redirect('driver/registration.php');
$query = $pdo->prepare(
    'SELECT o.id, o.pickup_label, o.dropoff_label, o.distance_km, o.total_fare, o.status, o.created_at,
            p.status AS payment_status
     FROM orders o LEFT JOIN payments p ON p.order_id=o.id
     WHERE o.driver_id=:driver ORDER BY o.created_at DESC LIMIT 100'
);
$query->execute(['driver' => $profile['id']]);
$orders = $query->fetchAll();
$sidebarItems = [
    ['label' => 'Dashboard', 'path' => 'driver/dashboard.php'],
    ['label' => 'Pesanan', 'path' => 'driver/orders.php'],
    ['label' => 'Riwayat', 'path' => 'driver/history.php'],
    ['label' => 'Profil kendaraan', 'path' => 'driver/profile.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
];
$activePage = 'driver/history.php';
$pageTitle = 'Riwayat Pengemudi';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Pengemudi</span><h1>Riwayat perjalanan</h1></div></div>
    <?php if (!$orders): ?><div class="empty-state">Belum ada perjalanan yang ditugaskan.</div><?php else: ?><div class="card table-wrap"><table class="data-table"><thead><tr><th>Perjalanan</th><th>Jarak</th><th>Tarif</th><th>Status</th><th>Pembayaran</th><th>Tanggal</th></tr></thead><tbody>
    <?php foreach ($orders as $order): ?><tr><td><?= e($order['pickup_label']) ?> → <?= e($order['dropoff_label']) ?></td><td><?= e($order['distance_km']) ?> km</td><td>Rp <?= number_format((float)$order['total_fare'], 0, ',', '.') ?></td><td><?= e($order['status']) ?></td><td><?= e($order['payment_status'] ?? 'unpaid') ?></td><td><?= e($order['created_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
