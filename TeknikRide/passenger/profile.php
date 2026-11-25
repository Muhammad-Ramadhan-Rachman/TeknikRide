<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['full_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid.';
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) $errors[] = 'Nama harus berisi 2–120 karakter.';
    if (!preg_match('/^[0-9+() .-]{8,25}$/', $phone)) $errors[] = 'Nomor telepon tidak valid.';
    if (!$errors) {
        $update = $pdo->prepare('UPDATE users SET full_name=:name, phone=:phone WHERE id=:id AND role="passenger"');
        $update->execute(['name' => $name, 'phone' => $phone, 'id' => $user['id']]);
        $_SESSION['user']['name'] = $name;
        flash('success', 'Profil berhasil diperbarui.');
        redirect('passenger/profile.php');
    }
}
$query = $pdo->prepare('SELECT full_name, user_type, identity_number, email, phone, created_at FROM users WHERE id=:id');
$query->execute(['id' => $user['id']]);
$profile = $query->fetch();
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Pesan perjalanan', 'path' => 'passenger/booking.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Daftar pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
    ['label' => 'Profil', 'path' => 'passenger/profile.php'],
];
$activePage = 'passenger/profile.php';
$pageTitle = 'Profil Penumpang';
$pageCss = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Penumpang</span><h1>Profil saya</h1><p>Perbarui nama dan nomor telepon yang dapat dihubungi.</p></div></div>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <form class="card form-grid profile-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="full_name">Nama lengkap</label><input id="full_name" name="full_name" required maxlength="120" value="<?= e($profile['full_name']) ?>"></div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" value="<?= e($profile['email']) ?>" disabled></div>
        <div class="field"><label for="user_type">Jenis pengguna</label><input id="user_type" value="<?= e(ucfirst($profile['user_type'])) ?>" disabled></div>
        <div class="field"><label for="identity_number">Identitas</label><input id="identity_number" value="<?= e($profile['identity_number']) ?>" disabled></div>
        <div class="field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" required maxlength="25" value="<?= e($profile['phone']) ?>"></div>
        <button class="button button-primary" type="submit">Simpan profil</button>
    </form>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
