<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$location = require __DIR__ . '/../config/location.php';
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
$activePage = 'admin/locations.php';
$pageTitle = 'Lokasi Pengemudi';
$pageJs = 'live-drivers.js';
$useMap = true;
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Pengemudi online</h1><p>Lokasi hanya tersedia bila pengemudi mengirim GPS dan area layanan tervalidasi.</p></div></div>
    <div class="card"><div class="map-frame"><div id="driver-map" data-center="<?= e(json_encode($location['center'])) ?>" data-zoom="<?= (int)($location['zoom'] ?? 2) ?>"></div></div><p id="live-drivers-message" class="muted" role="status">Memuat data pengemudi...</p></div>
    <div class="card table-wrap live-driver-table"><table class="data-table"><thead><tr><th>Nama</th><th>Status</th><th>Kendaraan</th><th>Nomor polisi</th><th>Koordinat terakhir</th><th>Diperbarui</th></tr></thead><tbody id="live-driver-rows"></tbody></table></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
