<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$counts = $pdo->prepare("SELECT COUNT(*) AS total, SUM(status IN ('pending','accepted','arriving','arrived','in_progress')) AS active FROM orders WHERE passenger_id = :id");
$counts->execute(['id' => $user['id']]);
$stats = $counts->fetch();
$driverQuery = $pdo->prepare('SELECT status, rejection_reason FROM driver_profiles WHERE user_id=:id');
$driverQuery->execute(['id' => $user['id']]);
$driverApplication = $driverQuery->fetch();
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Pesan perjalanan', 'path' => 'passenger/booking.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Daftar pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
    ['label' => 'Profil', 'path' => 'passenger/profile.php'],
];
$activePage = 'passenger/dashboard.php';
$pageTitle = 'Dashboard Penumpang';
$pageCss = 'dashboard.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="dashboard-intro"><span class="eyebrow">Ruang penumpang</span><h1>Halo, <?= e($user['name']) ?>.</h1><p>Atur perjalanan kampus Anda dari satu tempat.</p></div>
    <div class="stats-grid"><article class="card stat-card"><strong><?= (int)$stats['total'] ?></strong><span>Total perjalanan</span></article><article class="card stat-card"><strong><?= (int)($stats['active'] ?? 0) ?></strong><span>Perjalanan aktif</span></article><article class="card stat-card"><strong>Cash</strong><span>Pembayaran ke pengemudi</span></article></div>
    <?php if (!$driverApplication): ?>
        <article class="card dashboard-top-gap"><span class="eyebrow">Ingin mengemudi?</span><h2>Daftarkan kendaraan Anda</h2><p>Lengkapi dokumen dan informasi kendaraan. Setelah admin menyetujui pengajuan, Anda dapat menerima order.</p><a class="button button-outline" href="<?= e(app_url('driver/registration.php')) ?>">Ajukan sebagai pengemudi</a></article>
    <?php elseif ($driverApplication['status'] === 'pending'): ?>
        <article class="card dashboard-top-gap"><span class="badge badge-warn">Menunggu verifikasi</span><h2>Pengajuan pengemudi sedang ditinjau</h2><p>Anda akan dapat menerima pesanan setelah admin menyetujui dokumen.</p><a href="<?= e(app_url('driver/registration.php')) ?>">Lihat pengajuan</a></article>
    <?php elseif ($driverApplication['status'] === 'rejected'): ?>
        <article class="card dashboard-top-gap"><span class="badge badge-warn">Pengajuan ditolak</span><h2>Perbarui pengajuan pengemudi</h2><p><?= e($driverApplication['rejection_reason'] ?? 'Periksa kembali data kendaraan dan dokumen Anda.') ?></p><a class="button button-outline" href="<?= e(app_url('driver/registration.php')) ?>">Perbarui pengajuan</a></article>
    <?php endif; ?>
    <div class="dashboard-panels"><article class="card"><span class="eyebrow">Mulai perjalanan</span><h2>Butuh tumpangan di fakultas?</h2><p>Tentukan titik jemput dan tujuan. Harga akhir dihitung kembali oleh server berdasarkan tarif aktif dan jarak rute.</p><a class="button button-primary" href="<?= e(app_url('passenger/booking.php')) ?>">Buat pesanan</a></article>
        <article class="card"><span class="eyebrow">Perlu diketahui</span><h3>Pengemudi tersedia</h3><p>Pemesanan dapat dicocokkan jika ada pengemudi online dengan kendaraan yang sesuai di area titik jemput Anda.</p></article></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
