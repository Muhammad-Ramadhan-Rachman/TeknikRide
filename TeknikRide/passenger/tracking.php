<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$orderId = filter_input(INPUT_GET, 'order', FILTER_VALIDATE_INT);
$query = $pdo->prepare(
    'SELECT o.id, o.status, o.pickup_label, o.dropoff_label, o.distance_km, o.total_fare, o.created_at,
            p.status AS payment_status, r.score AS rating_score
     FROM orders o LEFT JOIN payments p ON p.order_id=o.id
     LEFT JOIN ratings r ON r.order_id=o.id
     WHERE o.id=:id AND o.passenger_id=:passenger'
);
$query->execute(['id' => $orderId ?: 0, 'passenger' => $user['id']]);
$order = $query->fetch();
if (!$order) {
    flash('error', 'Pesanan tidak ditemukan.');
    redirect('passenger/history.php');
}
$location = require __DIR__ . '/../config/location.php';
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Pesan perjalanan', 'path' => 'passenger/booking.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Daftar pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
    ['label' => 'Profil', 'path' => 'passenger/profile.php'],
];
$activePage = 'passenger/tracking.php';
$pageTitle = 'Pelacakan Perjalanan';
$pageCss = 'passenger.css';
$useMap = true;
$pageJs = 'tracking.js';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Pesanan #<?= (int)$order['id'] ?></span><h1>Perjalanan Anda</h1><p><?= e($order['pickup_label']) ?> → <?= e($order['dropoff_label']) ?></p></div><span class="badge"><?= e($order['status']) ?></span></div>
    <div class="booking-grid"><section class="card"><div class="map-frame"><div id="tracking-map" data-center="<?= e(json_encode($location['center'])) ?>" data-zoom="<?= (int)($location['zoom'] ?? 2) ?>" data-base="<?= e(BASE_URL) ?>"></div></div><p id="tracking-message" class="muted">Lokasi pengemudi diperbarui saat pengemudi mengirim GPS.</p></section>
    <section class="card"><h2>Rincian perjalanan</h2><p>Jarak jalan: <?= e($order['distance_km']) ?> km</p><p>Estimasi tarif: Rp <?= number_format((float)$order['total_fare'], 0, ',', '.') ?></p><p>Status pembayaran: <?= e($order['payment_status'] ?? 'unpaid') ?> · Tunai</p><p id="live-order-status">Status: <?= e($order['status']) ?></p>
        <div id="driver-details" class="driver-details" hidden></div>
        <?php if (in_array($order['status'], ['pending','accepted'], true)): ?><button id="cancel-order" class="button button-outline" type="button" data-order-id="<?= (int)$order['id'] ?>" data-csrf="<?= e(csrf_token()) ?>">Batalkan pesanan</button><?php endif; ?>
        <?php if ($order['status'] === 'completed' && !$order['rating_score']): ?><form id="rating-form" class="form-grid" data-order-id="<?= (int)$order['id'] ?>" data-csrf="<?= e(csrf_token()) ?>" data-endpoint="<?= e(app_url('api/submit_rating.php')) ?>"><h3>Beri rating</h3><div class="field"><label for="score">Nilai (1–5)</label><select name="score" id="score" required><option value="5">5 — Sangat baik</option><option value="4">4 — Baik</option><option value="3">3 — Cukup</option><option value="2">2 — Kurang</option><option value="1">1 — Buruk</option></select></div><div class="field"><label for="comment">Komentar (opsional)</label><textarea id="comment" name="comment" maxlength="1000"></textarea></div><button class="button button-primary" type="submit">Kirim rating</button></form><?php elseif ($order['rating_score']): ?><p>Rating Anda: <?= (int)$order['rating_score'] ?>/5</p><?php endif; ?>
        <p id="tracking-action-message" class="muted" role="status"></p>
    </section></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
