<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$location = require __DIR__ . '/../config/location.php';
$tariffs = $pdo->query('SELECT vehicle_type, base_fare, fare_per_km FROM tariffs WHERE is_active = 1 ORDER BY vehicle_type')->fetchAll();
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Pesan perjalanan', 'path' => 'passenger/booking.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Daftar pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
    ['label' => 'Profil', 'path' => 'passenger/profile.php'],
];
$activePage = 'passenger/booking.php';
$pageTitle = 'Pesan Perjalanan';
$pageCss = 'passenger.css';
$pageJs = 'booking.js';
$useMap = true;
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Penumpang</span><h1>Pesan perjalanan</h1><p>Pilih peran titik di peta, lalu klik lokasi yang diinginkan. Lokasi terpilih langsung muncul di rincian.</p></div></div>
    <div class="booking-grid">
        <section class="card">
            <h2>Lokasi perjalanan</h2>
            <p class="muted">Peta OpenStreetMap dunia. Gunakan zoom dan geser peta, lalu klik setelah memilih titik jemput atau tujuan. Order bisa dicocokkan bila ada driver online terdekat.</p>
            <div class="inline-actions booking-map-actions" role="group" aria-label="Pilih jenis titik peta"><button class="button button-outline" id="use-gps" type="button">Gunakan GPS untuk jemput</button><button class="button button-outline is-selecting" type="button" data-select-location="pickup" aria-pressed="true">Pilih titik jemput</button><button class="button button-outline" type="button" data-select-location="dropoff" aria-pressed="false">Pilih tujuan</button></div>
            <div class="map-frame"><div id="ride-map" data-center="<?= e(json_encode($location['center'])) ?>" data-zoom="<?= (int)($location['zoom'] ?? 2) ?>"></div></div>
            <p id="booking-message" class="muted" role="status">Pilih titik jemput atau tujuan menggunakan tombol lalu klik peta.</p>
        </section>
        <section class="card booking-info">
            <div><span class="eyebrow">Rincian</span><h2 class="booking-title">Perjalanan Anda</h2></div>
            <form id="booking-form" class="form-grid" data-route-url="<?= e(app_url('api/calculate_route.php')) ?>" data-create-url="<?= e(app_url('api/create_order.php')) ?>" data-tracking-url="<?= e(app_url('passenger/tracking.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="pickup_lat"><input type="hidden" name="pickup_lng">
                <input type="hidden" name="dropoff_lat"><input type="hidden" name="dropoff_lng">
                <div class="field"><label for="pickup_label">Titik jemput</label><input id="pickup_label" name="pickup_label" maxlength="180" placeholder="Pilih titik jemput pada peta" readonly><small id="pickup-coordinate-hint">Belum dipilih</small></div>
                <div class="field"><label for="dropoff_label">Titik tujuan</label><input id="dropoff_label" name="dropoff_label" maxlength="180" placeholder="Pilih tujuan pada peta" readonly><small id="dropoff-coordinate-hint">Belum dipilih</small></div>
                <div class="field"><label for="vehicle_type">Kendaraan</label><select id="vehicle_type" name="vehicle_type" required><?php foreach ($tariffs as $tariff): ?><option value="<?= e($tariff['vehicle_type']) ?>"><?= $tariff['vehicle_type'] === 'motor' ? 'Sepeda motor' : 'Mobil' ?> · dasar Rp <?= number_format((float)$tariff['base_fare'], 0, ',', '.') ?> + Rp <?= number_format((float)$tariff['fare_per_km'], 0, ',', '.') ?>/km</option><?php endforeach; ?></select></div>
                <button class="button button-outline" type="submit">Hitung estimasi rute</button>
                <div class="price-box" id="estimate-result" aria-live="polite">Estimasi akan tampil setelah rute berhasil dihitung.</div>
                <button class="button button-primary" id="confirm-order" type="button" disabled>Konfirmasi pesanan</button>
            </form>
            <p class="muted">Pembayaran tunai langsung kepada pengemudi setelah perjalanan selesai.</p>
        </section>
    </div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
