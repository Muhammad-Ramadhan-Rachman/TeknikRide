<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$profileQuery = $pdo->prepare("SELECT id, availability FROM driver_profiles WHERE user_id=:id AND status='approved'");
$profileQuery->execute(['id' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) {
    flash('error', 'Dashboard pengemudi hanya tersedia setelah pengajuan disetujui admin.');
    redirect('driver/registration.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash('error', 'Permintaan tidak valid.');
    } else {
        $availability = (string)($_POST['availability'] ?? '');
        if (!in_array($availability, ['online', 'offline'], true)) {
            flash('error', 'Status ketersediaan tidak valid.');
        } elseif ($availability === 'online') {
            $active = $pdo->prepare("SELECT id FROM orders WHERE driver_id=:driver AND status IN ('accepted','arriving','arrived','in_progress') LIMIT 1");
            $active->execute(['driver' => $profile['id']]);
            if ($active->fetch()) {
                flash('error', 'Selesaikan perjalanan aktif sebelum kembali online.');
            } else {
                $update = $pdo->prepare("UPDATE driver_profiles SET availability='online' WHERE id=:id AND status='approved'");
                $update->execute(['id' => $profile['id']]);
                flash('success', 'Status pengemudi sekarang online. Aktifkan izin GPS agar lokasi dapat diperbarui.');
            }
        } else {
            $pending = $pdo->prepare("SELECT id FROM orders WHERE driver_id=:driver AND status='pending' LIMIT 1");
            $pending->execute(['driver' => $profile['id']]);
            if ($pending->fetch()) {
                flash('error', 'Terima atau tolak pesanan yang menunggu sebelum menjadi offline.');
            } else {
                $update = $pdo->prepare("UPDATE driver_profiles SET availability='offline' WHERE id=:id AND availability <> 'busy'");
                $update->execute(['id' => $profile['id']]);
                flash($update->rowCount() ? 'success' : 'error', $update->rowCount() ? 'Status pengemudi sekarang offline.' : 'Selesaikan perjalanan aktif terlebih dahulu.');
            }
        }
    }
    redirect('driver/dashboard.php');
}
$statsQuery = $pdo->prepare(
    "SELECT COUNT(*) AS total,
     SUM(status IN ('accepted','arriving','arrived','in_progress')) AS active,
     SUM(status='completed') AS completed
     FROM orders WHERE driver_id=:driver"
);
$statsQuery->execute(['driver' => $profile['id']]);
$stats = $statsQuery->fetch();
$sidebarItems = [
    ['label' => 'Dashboard', 'path' => 'driver/dashboard.php'],
    ['label' => 'Pesanan', 'path' => 'driver/orders.php'],
    ['label' => 'Riwayat', 'path' => 'driver/history.php'],
    ['label' => 'Profil kendaraan', 'path' => 'driver/profile.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
];
$activePage = 'driver/dashboard.php';
$pageTitle = 'Dashboard Pengemudi';
$pageCss = 'dashboard.css';
$pageJs = $profile['availability'] !== 'offline' ? 'driver-location.js' : null;
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="dashboard-intro"><span class="eyebrow">Ruang pengemudi</span><h1>Selamat berkendara, <?= e($user['name']) ?>.</h1><p>Terima perjalanan sesuai kendaraan dan ketersediaan Anda.</p></div>
    <article class="card status-panel">
        <div><span class="eyebrow">Ketersediaan saat ini</span><h2><?= e(ucfirst($profile['availability'])) ?></h2></div>
        <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <?php if ($profile['availability'] === 'offline'): ?><button class="button button-primary" name="availability" value="online">Aktifkan online</button>
            <?php else: ?><button class="button button-outline" name="availability" value="offline">Jadikan offline</button><?php endif; ?>
        </form>
    </article>
    <?php if ($profile['availability'] !== 'offline'): ?>
        <p id="driver-location-message" class="driver-callout">Memperbarui lokasi GPS jika izin browser tersedia.</p>
        <div id="driver-location-config" data-endpoint="<?= e(app_url('api/update_location.php')) ?>" data-csrf="<?= e(csrf_token()) ?>"></div>
    <?php endif; ?>
    <div class="stats-grid dashboard-top-gap"><article class="card stat-card"><strong><?= (int)$stats['total'] ?></strong><span>Pesanan diterima</span></article><article class="card stat-card"><strong><?= (int)($stats['active'] ?? 0) ?></strong><span>Perjalanan aktif</span></article><article class="card stat-card"><strong><?= (int)($stats['completed'] ?? 0) ?></strong><span>Perjalanan selesai</span></article></div>
    <article class="card dashboard-top-gap"><h2>Kelola pesanan</h2><p>Pengemudi yang online dapat melihat pesanan yang menunggu dan memperbarui status perjalanan.</p><a class="button button-primary" href="<?= e(app_url('driver/orders.php')) ?>">Buka pesanan</a></article>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
