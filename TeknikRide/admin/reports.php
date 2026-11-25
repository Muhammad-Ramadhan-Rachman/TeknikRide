<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$stats = $pdo->query(
    "SELECT COUNT(*) AS order_count,
            SUM(status='completed') AS completed_count,
            SUM(status='cancelled') AS cancelled_count
     FROM orders"
)->fetch();
$revenue = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid'")->fetchColumn();
$ratings = $pdo->query('SELECT COUNT(*) AS rating_count, COALESCE(AVG(score),0) AS average_score FROM ratings')->fetch();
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
$activePage = 'admin/reports.php';
$pageTitle = 'Laporan';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Laporan ringkas</h1><p>Ringkasan dihitung dari transaksi dan rating yang tersimpan di database.</p></div></div>
    <div class="stats-grid"><article class="card stat-card"><strong><?= (int)$stats['order_count'] ?></strong><span>Total pesanan</span></article><article class="card stat-card"><strong><?= (int)($stats['completed_count'] ?? 0) ?></strong><span>Perjalanan selesai</span></article><article class="card stat-card"><strong>Rp <?= number_format((float)$revenue, 0, ',', '.') ?></strong><span>Pembayaran terkonfirmasi</span></article></div>
    <div class="dashboard-panels"><article class="card"><span class="eyebrow">Operasional</span><h2><?= (int)($stats['cancelled_count'] ?? 0) ?> pesanan dibatalkan</h2><p>Data tidak mencakup perkiraan pendapatan dari pembayaran yang belum dikonfirmasi.</p></article><article class="card"><span class="eyebrow">Rating</span><h2><?= number_format((float)$ratings['average_score'], 1) ?>/5</h2><p>Berdasarkan <?= (int)$ratings['rating_count'] ?> rating penumpang.</p></article></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
