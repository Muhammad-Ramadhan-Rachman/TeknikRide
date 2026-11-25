<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$admin = require_login('admin');
$users = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='passenger' AND is_active=1")->fetchColumn();
$drivers = (int)$pdo->query("SELECT COUNT(*) FROM driver_profiles WHERE status='approved'")->fetchColumn();
$pending = (int)$pdo->query("SELECT COUNT(*) FROM driver_profiles WHERE status='pending'")->fetchColumn();
$orders = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$activeOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','accepted','arriving','arrived','in_progress')")->fetchColumn();
$online = (int)$pdo->query("SELECT COUNT(*) FROM driver_profiles WHERE status='approved' AND availability IN ('online','busy')")->fetchColumn();
$openComplaints = (int)$pdo->query("SELECT COUNT(*) FROM complaints WHERE status <> 'closed'")->fetchColumn();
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
$activePage = 'admin/dashboard.php';
$pageTitle = 'Dashboard Admin';
$pageCss = 'dashboard.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="dashboard-intro"><span class="eyebrow">Administrasi</span><h1>Ringkasan TeknikRide</h1><p>Pantau akun, verifikasi, tarif, dan perjalanan.</p></div>
    <div class="stats-grid admin-kpis"><article class="card stat-card"><strong><?= $users ?></strong><span>Penumpang aktif</span></article><article class="card stat-card"><strong><?= $drivers ?></strong><span>Driver disetujui</span></article><article class="card stat-card"><strong><?= $pending ?></strong><span>Pengajuan menunggu</span></article><article class="card stat-card"><strong><?= $activeOrders ?></strong><span>Pesanan aktif</span></article><article class="card stat-card"><strong><?= $openComplaints ?></strong><span>Keluhan terbuka</span></article></div>
    <div class="dashboard-panels"><article class="card"><span class="eyebrow">Operasional</span><h2><?= $online ?> pengemudi online atau bertugas</h2><p><?= $orders ?> pesanan tercatat. Lokasi hanya diperbarui saat pengemudi online mengirim GPS dan area sudah dikonfigurasi.</p><div class="inline-actions"><a class="admin-action" href="<?= e(app_url('admin/drivers.php')) ?>">Tinjau pengajuan</a><a class="admin-action" href="<?= e(app_url('admin/orders.php')) ?>">Buka pesanan</a></div></article>
        <article class="card"><span class="eyebrow">Konfigurasi lokasi</span><h3>Peta dunia</h3><p>Peta global aktif. Atur titik tengah kampus dan aktifkan geofence di <code>config/location.php</code> jika layanan perlu dibatasi ke area resmi.</p></article></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
