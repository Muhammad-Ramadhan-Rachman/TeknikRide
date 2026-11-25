<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$profileQuery = $pdo->prepare("SELECT id, availability FROM driver_profiles WHERE user_id=:user AND status='approved'");
$profileQuery->execute(['user' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) redirect('driver/registration.php');
$pendingQuery = $pdo->prepare(
    "SELECT o.id, o.vehicle_type, o.pickup_label, o.dropoff_label, o.distance_km, o.total_fare, o.created_at
     FROM orders o
     WHERE o.driver_id=:driver AND o.status='pending' ORDER BY o.created_at ASC LIMIT 30"
);
$pendingQuery->execute(['driver' => $profile['id']]);
$pendingOrders = $pendingQuery->fetchAll();
$activeQuery = $pdo->prepare(
    "SELECT o.*, u.full_name AS passenger_name, u.phone AS passenger_phone, p.status AS payment_status
     FROM orders o JOIN users u ON u.id=o.passenger_id
     LEFT JOIN payments p ON p.order_id=o.id
     WHERE o.driver_id=:driver AND o.status IN ('accepted','arriving','arrived','in_progress','completed')
     ORDER BY o.created_at DESC LIMIT 10"
);
$activeQuery->execute(['driver' => $profile['id']]);
$orders = $activeQuery->fetchAll();
$location = require __DIR__ . '/../config/location.php';
$sidebarItems = [
    ['label' => 'Dashboard', 'path' => 'driver/dashboard.php'],
    ['label' => 'Pesanan', 'path' => 'driver/orders.php'],
    ['label' => 'Riwayat', 'path' => 'driver/history.php'],
    ['label' => 'Profil kendaraan', 'path' => 'driver/profile.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
];
$activePage = 'driver/orders.php';
$pageTitle = 'Pesanan Pengemudi';
$pageScripts = ['orders.js', 'driver-route.js', 'driver-location.js'];
$useMap = true;
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Pengemudi</span><h1>Daftar pesanan</h1><p>Pesanan baru hanya dapat diterima ketika Anda online dan tidak sedang bertugas.</p></div></div>
    <h2>Menunggu pengemudi</h2>
    <?php if (!$pendingOrders): ?><div class="empty-state">Belum ada pesanan menunggu untuk jenis kendaraan Anda.</div><?php else: ?><div class="form-grid"><?php foreach ($pendingOrders as $order): ?>
        <article class="card order-card" data-order="<?= (int)$order['id'] ?>"><span class="badge">#<?= (int)$order['id'] ?> · <?= e($order['vehicle_type']) ?></span><h3><?= e($order['pickup_label']) ?> → <?= e($order['dropoff_label']) ?></h3><p><?= e($order['distance_km']) ?> km · Rp <?= number_format((float)$order['total_fare'], 0, ',', '.') ?> · <?= e($order['created_at']) ?></p><div class="inline-actions"><button class="button button-outline" type="button" data-show-route="<?= (int)$order['id'] ?>">Lihat rute</button><button class="button button-primary" type="button" data-action="accept" data-order-id="<?= (int)$order['id'] ?>">Terima pesanan</button><button class="button button-outline" type="button" data-action="decline" data-order-id="<?= (int)$order['id'] ?>">Tolak</button></div></article>
    <?php endforeach; ?></div><?php endif; ?>
    <h2 class="dashboard-section-gap">Perjalanan saya</h2>
    <?php if (!$orders): ?><div class="empty-state">Belum ada perjalanan yang diterima.</div><?php else: ?><div class="form-grid"><?php foreach ($orders as $order): ?><article class="card order-card" data-tracking-order="<?= in_array($order['status'], ['accepted','arriving','arrived','in_progress','completed'], true) ? (int)$order['id'] : '' ?>">
        <span class="badge"><?= e($order['status']) ?></span><h3><?= e($order['pickup_label']) ?> → <?= e($order['dropoff_label']) ?></h3>
        <p>Penumpang: <?= e($order['passenger_name']) ?> · <?= e($order['passenger_phone']) ?><br>Estimasi Rp <?= number_format((float)$order['total_fare'], 0, ',', '.') ?> · Tunai <?= e($order['payment_status'] ?? 'unpaid') ?></p>
        <?php if (in_array($order['status'], ['accepted','arriving','arrived','in_progress'], true)): ?>
            <?php $next = ['accepted' => 'arriving', 'arriving' => 'arrived', 'arrived' => 'in_progress', 'in_progress' => 'completed'][$order['status']]; ?>
            <div class="inline-actions"><button class="button button-outline" type="button" data-show-route="<?= (int)$order['id'] ?>">Lihat rute</button><button class="button button-primary" type="button" data-action="status" data-order-id="<?= (int)$order['id'] ?>" data-next-status="<?= e($next) ?>"><?= ['arriving' => 'Menuju penjemputan', 'arrived' => 'Konfirmasi tiba', 'in_progress' => 'Mulai perjalanan', 'completed' => 'Selesaikan perjalanan'][$next] ?></button></div>
        <?php elseif ($order['status'] === 'completed' && $order['payment_status'] === 'unpaid'): ?>
            <button class="button button-primary" type="button" data-action="payment" data-order-id="<?= (int)$order['id'] ?>">Konfirmasi pembayaran tunai</button>
        <?php endif; ?>
    </article><?php endforeach; ?></div><?php endif; ?>
    <article class="card driver-route-panel"><h2>Rute order</h2><p id="driver-route-message" class="muted" role="status">Pilih “Lihat rute” untuk melihat titik jemput, tujuan, dan posisi kendaraan.</p><div class="map-frame"><div id="driver-order-map" data-center="<?= e(json_encode($location['center'])) ?>" data-zoom="<?= (int)($location['zoom'] ?? 2) ?>"></div></div></article>
    <?php if ($profile['availability'] !== 'offline'): ?>
        <p id="driver-location-message" class="muted" role="status">Memperbarui posisi GPS kendaraan.</p>
        <div id="driver-location-config" data-endpoint="<?= e(app_url('api/update_location.php')) ?>" data-csrf="<?= e(csrf_token()) ?>"></div>
    <?php endif; ?>
    <p id="order-action-message" class="muted" role="status"></p>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
