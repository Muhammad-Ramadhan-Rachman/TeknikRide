<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

if (current_user()) {
    redirect(dashboard_path(current_user()));
}
$errors = [];
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Masukkan email dan password yang valid.';
    } else {
        $statement = $pdo->prepare(
            'SELECT u.id, u.full_name, u.email, u.password_hash, u.role, u.is_active, u.email_verified, dp.status AS driver_status
             FROM users u LEFT JOIN driver_profiles dp ON dp.user_id = u.id WHERE u.email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();
        if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            if ((int)$user['email_verified'] !== 1) {
                $_SESSION['pending_verification_email'] = $user['email'];
                flash('info', 'Email belum diverifikasi. Masukkan kode OTP untuk mengaktifkan akun.');
                redirect('verify_email.php');
            }
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            unset($user['password_hash']);
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'driver_status' => $user['driver_status'],
            ];
            redirect(dashboard_path($_SESSION['user']));
        }
        $errors[] = 'Email atau password tidak sesuai.';
    }
}
$pageTitle = 'Masuk';
$pageCss = 'auth.css';
$pageJs = 'auth.js';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-shell"><section class="auth-card card">
    <span class="eyebrow">Selamat datang kembali</span><h1>Masuk ke TeknikRide</h1>
    <p class="subcopy">Gunakan akun Fakultas Teknik Anda untuk melanjutkan.</p>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <form class="form-grid" method="post" action="<?= e(app_url('login.php')) ?>" data-validate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" name="password" type="password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle="password" aria-pressed="false">Lihat</button></div></div>
        <button class="button button-primary auth-submit" type="submit">Masuk</button>
    </form>
    <p class="auth-bottom">Belum punya akun? <a href="<?= e(app_url('register.php')) ?>">Daftar sebagai penumpang</a></p>
</section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
