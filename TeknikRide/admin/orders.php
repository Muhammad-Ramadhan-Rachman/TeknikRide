<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$query = $pdo->query(
    'SELECT o.id, o.vehicle_type, o.pickup_label, o.dropoff_label, o.distance_km, o.total_fare, o.status, o.created_at,
            passenger.full_name AS passenger_name, driver_user.full_name AS driver_name, p.status AS payment_status
     FROM orders o JOIN users passenger ON passenger.id=o.passenger_id
     LEFT JOIN driver_profiles dp ON dp.id=o.driver_id
     LEFT JOIN users driver_user ON driver_user.id=dp.user_id
     LEFT JOIN payments p ON p.order_id=o.id
     ORDER BY o.created_at DESC LIMIT 300'
);
$orders = $query->fetchAll();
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
$activePage = 'admin/orders.php';
$pageTitle = 'Pesanan';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Pesanan</h1><p>Daftar perjalanan tersimpan, bukan data simulasi.</p></div></div>
    <div class="card table-wrap"><table class="data-table"><thead><tr><th>ID</th><th>Penumpang</th><th>Pengemudi</th><th>Rute</th><th>Kendaraan</th><th>Jarak</th><th>Tarif</th><th>Status</th><th>Pembayaran</th></tr></thead><tbody>
    <?php foreach ($orders as $order): ?><tr><td>#<?= (int)$order['id'] ?></td><td><?= e($order['passenger_name']) ?></td><td><?= e($order['driver_name'] ?? 'Belum ditugaskan') ?></td><td><?= e($order['pickup_label']) ?> → <?= e($order['dropoff_label']) ?></td><td><?= e($order['vehicle_type']) ?></td><td><?= e($order['distance_km']) ?> km</td><td>Rp <?= number_format((float)$order['total_fare'], 0, ',', '.') ?></td><td><?= e($order['status']) ?></td><td><?= e($order['payment_status'] ?? 'unpaid') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
