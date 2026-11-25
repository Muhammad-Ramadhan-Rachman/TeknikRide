<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$query = $pdo->query(
    'SELECT u.id, u.full_name, u.user_type, u.identity_number, u.email, u.phone, u.role, u.is_active, u.created_at,
            dp.status AS driver_status
     FROM users u LEFT JOIN driver_profiles dp ON dp.user_id=u.id ORDER BY u.created_at DESC LIMIT 300'
);
$users = $query->fetchAll();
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
$activePage = 'admin/users.php';
$pageTitle = 'Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Pengguna</h1><p>Daftar akun passenger dan status pengajuan pengemudi.</p></div></div>
    <div class="card table-wrap"><table class="data-table"><thead><tr><th>Nama</th><th>Jenis</th><th>Identitas</th><th>Email</th><th>Telepon</th><th>Peran</th><th>Driver</th><th>Akun</th></tr></thead><tbody>
    <?php foreach ($users as $user): ?><tr><td><?= e($user['full_name']) ?></td><td><?= e($user['user_type']) ?></td><td><?= e($user['identity_number']) ?></td><td><?= e($user['email']) ?></td><td><?= e($user['phone']) ?></td><td><?= e($user['role']) ?></td><td><?= e($user['driver_status'] ?? '—') ?></td><td><?= $user['is_active'] ? 'Aktif' : 'Nonaktif' ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
