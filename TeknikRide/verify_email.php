<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/services/email_verification.php';

if (current_user()) {
    redirect(dashboard_path(current_user()));
}

$email = strtolower(trim((string)($_SESSION['pending_verification_email'] ?? $_GET['email'] ?? '')));
$message = '';
$messageType = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $action = (string)($_POST['action'] ?? 'verify');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $message = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strtolower(substr(strrchr($email, '@') ?: '', 1)) !== 'gmail.com') {
        $message = 'Masukkan alamat Gmail yang digunakan saat mendaftar.';
    } elseif ($action === 'resend') {
        $otp = null;
        $recipientName = '';
        try {
            $pdo->beginTransaction();
            $userQuery = $pdo->prepare('SELECT id, full_name, email_verified FROM users WHERE email=:email LIMIT 1 FOR UPDATE');
            $userQuery->execute(['email' => $email]);
            $user = $userQuery->fetch();
            if ($user && (int)$user['email_verified'] === 0) {
                $otpQuery = $pdo->prepare('SELECT expires_at, last_sent_at, resend_count, window_started_at FROM email_verifications WHERE user_id=:user LIMIT 1 FOR UPDATE');
                $otpQuery->execute(['user' => $user['id']]);
                $currentOtp = $otpQuery->fetch();
                $now = time();
                if ($currentOtp && $now - strtotime($currentOtp['last_sent_at']) < 60) {
                    $remaining = 60 - ($now - strtotime($currentOtp['last_sent_at']));
                    $pdo->rollBack();
                    $message = 'Tunggu ' . max(1, $remaining) . ' detik sebelum meminta kode baru.';
                } elseif ($currentOtp && $now - strtotime($currentOtp['window_started_at']) < 3600
                    && (int)$currentOtp['resend_count'] >= 5) {
                    $pdo->rollBack();
                    $message = 'Batas 5 kali kirim ulang per jam tercapai. Coba lagi setelah satu jam.';
                } else {
                    $otp = create_email_verification_otp();
                    $recipientName = $user['full_name'];
                    if (!$currentOtp) {
                        store_email_verification_otp($pdo, (int)$user['id'], $otp);
                    } else {
                        $resetWindow = $now - strtotime($currentOtp['window_started_at']) >= 3600;
                        $update = $pdo->prepare(
                            'UPDATE email_verifications
                             SET otp_hash=:hash, expires_at=DATE_ADD(NOW(), INTERVAL 5 MINUTE),
                                 attempts=0, resend_count=:resends,
                                 window_started_at=IF(:reset_window=1, NOW(), window_started_at),
                                 last_sent_at=NOW()
                             WHERE user_id=:user'
                        );
                        $update->execute([
                            'hash' => password_hash($otp, PASSWORD_DEFAULT),
                            'resends' => $resetWindow ? 1 : (int)$currentOtp['resend_count'] + 1,
                            'reset_window' => $resetWindow ? 1 : 0,
                            'user' => $user['id'],
                        ]);
                    }
                    $pdo->commit();
                    try {
                        send_email_verification_otp($email, $recipientName, $otp);
                        $message = 'Jika akun tersebut terdaftar dan belum terverifikasi, kode baru telah dikirim. Kode berlaku 5 menit.';
                        $messageType = 'success';
                    } catch (Throwable $exception) {
                        error_log('TeknikRide verification resend failed: ' . $exception->getMessage());
                        $message = email_verification_delivery_help($exception);
                    }
                }
            } else {
                $pdo->commit();
                $message = 'Jika akun tersebut terdaftar dan belum terverifikasi, kode baru akan dikirim ke Gmail itu.';
                $messageType = 'success';
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('TeknikRide verification resend request failed: ' . $exception->getMessage());
            $message = 'Permintaan kirim ulang belum dapat diproses. Silakan coba kembali.';
        }
    } elseif ($action === 'verify') {
        $otp = trim((string)($_POST['otp'] ?? ''));
        if (!preg_match('/^\d{6}$/D', $otp)) {
            $message = 'Masukkan kode OTP yang terdiri dari 6 angka.';
        } else {
            try {
                $pdo->beginTransaction();
                $userQuery = $pdo->prepare('SELECT id, email_verified FROM users WHERE email=:email LIMIT 1 FOR UPDATE');
                $userQuery->execute(['email' => $email]);
                $user = $userQuery->fetch();
                if (!$user) {
                    $pdo->rollBack();
                    $message = 'Kode tidak cocok atau tidak tersedia. Periksa email atau kirim ulang kode.';
                } elseif ((int)$user['email_verified'] === 1) {
                    $pdo->commit();
                    unset($_SESSION['pending_verification_email']);
                    flash('success', 'Email sudah terverifikasi. Silakan masuk.');
                    redirect('login.php');
                } else {
                    $otpQuery = $pdo->prepare('SELECT otp_hash, expires_at, attempts FROM email_verifications WHERE user_id=:user LIMIT 1 FOR UPDATE');
                    $otpQuery->execute(['user' => $user['id']]);
                    $savedOtp = $otpQuery->fetch();
                    if (!$savedOtp) {
                        $pdo->rollBack();
                        $message = 'Kode tidak tersedia. Minta kirim ulang kode verifikasi.';
                    } elseif ((int)$savedOtp['attempts'] >= 5) {
                        $pdo->rollBack();
                        $message = 'Batas percobaan kode tercapai. Minta kirim ulang kode untuk mencoba kembali.';
                    } elseif (strtotime($savedOtp['expires_at']) <= time()) {
                        $pdo->rollBack();
                        $message = 'Kode sudah kedaluwarsa. Minta kirim ulang kode verifikasi.';
                    } elseif (!password_verify($otp, $savedOtp['otp_hash'])) {
                        $attempt = $pdo->prepare('UPDATE email_verifications SET attempts=attempts+1 WHERE user_id=:user');
                        $attempt->execute(['user' => $user['id']]);
                        $pdo->commit();
                        $message = 'Kode OTP salah. Pastikan kode 6 digit masih berlaku.';
                    } else {
                        $verified = $pdo->prepare('UPDATE users SET email_verified=1, email_verified_at=NOW() WHERE id=:user');
                        $verified->execute(['user' => $user['id']]);
                        $deleteOtp = $pdo->prepare('DELETE FROM email_verifications WHERE user_id=:user');
                        $deleteOtp->execute(['user' => $user['id']]);
                        $pdo->commit();
                        unset($_SESSION['pending_verification_email']);
                        flash('success', 'Email berhasil diverifikasi. Silakan masuk dengan email dan password Anda.');
                        redirect('login.php');
                    }
                }
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('TeknikRide email verification failed: ' . $exception->getMessage());
                $message = 'Verifikasi belum dapat diproses. Silakan coba kembali.';
            }
        }
    } else {
        $message = 'Permintaan tidak valid.';
    }
}

if ($message === '') {
    if (!is_file(__DIR__ . '/vendor/autoload.php')) {
        $message = email_verification_delivery_help(new RuntimeException('PHPMailer belum terpasang.'));
    } elseif (!email_verification_smtp_configured()) {
        $message = email_verification_delivery_help(new EmailVerificationConfigurationException());
    }
}

$pageTitle = 'Verifikasi Email';
$pageCss = 'auth.css';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-shell"><section class="auth-card card">
    <span class="eyebrow">Verifikasi akun</span><h1>Periksa Gmail Anda</h1>
    <p class="subcopy">Masukkan kode OTP 6 digit yang dikirim ke Gmail saat pendaftaran. Kode berlaku selama 5 menit dan hanya dapat digunakan sekali.</p>
    <?php if ($message !== ''): ?><p class="notice notice-<?= e($messageType) ?>" role="status"><?= e($message) ?></p><?php endif; ?>
    <form class="form-grid" method="post" action="<?= e(app_url('verify_email.php')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="email">Gmail pendaftaran</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($email) ?>" placeholder="nama@gmail.com"></div>
        <div class="field"><label for="otp">Kode OTP</label><input id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" aria-describedby="otp-help" required><small id="otp-help">Jangan bagikan kode ini kepada siapa pun.</small></div>
        <button class="button button-primary auth-submit" type="submit" name="action" value="verify">Verifikasi email</button>
        <button class="button button-outline auth-submit" type="submit" name="action" value="resend" formnovalidate>Kirim ulang kode</button>
    </form>
    <p class="auth-bottom">Sudah memverifikasi email? <a href="<?= e(app_url('login.php')) ?>">Kembali ke halaman masuk</a></p>
</section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
