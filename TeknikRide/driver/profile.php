<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$query = $pdo->prepare(
    'SELECT dp.status, dp.availability, v.vehicle_type, v.brand, v.model, v.color, v.plate_number
     FROM driver_profiles dp LEFT JOIN vehicles v ON v.driver_id=dp.id
     WHERE dp.user_id=:user LIMIT 1'
);
$query->execute(['user' => $user['id']]);
$profile = $query->fetch();
if (!$profile) redirect('driver/registration.php');
$sidebarItems = [
    ['label' => 'Dashboard', 'path' => 'driver/dashboard.php'],
    ['label' => 'Pesanan', 'path' => 'driver/orders.php'],
    ['label' => 'Riwayat', 'path' => 'driver/history.php'],
    ['label' => 'Profil kendaraan', 'path' => 'driver/profile.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
];
$activePage = 'driver/profile.php';
$pageTitle = 'Profil Pengemudi';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Pengemudi</span><h1>Profil kendaraan</h1></div></div>
    <article class="card profile-summary"><span class="badge"><?= e($profile['status']) ?></span><h2><?= e(ucfirst($profile['vehicle_type'] ?? '')) ?> · <?= e($profile['brand'] ?? '') ?> <?= e($profile['model'] ?? '') ?></h2>
        <p>Warna: <?= e($profile['color'] ?? '') ?> · Nomor polisi: <?= e($profile['plate_number'] ?? '') ?></p><p>Ketersediaan: <?= e($profile['availability']) ?></p>
        <?php if ($profile['status'] !== 'approved'): ?><a href="<?= e(app_url('driver/registration.php')) ?>">Lihat status pengajuan</a><?php endif; ?>
    </article>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
