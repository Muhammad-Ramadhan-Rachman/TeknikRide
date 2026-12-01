<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/services/driver_application.php';
require_once __DIR__ . '/services/email_verification.php';

if (current_user()) {
    redirect(dashboard_path(current_user()));
}
$errors = [];
$values = [
    'full_name' => '', 'user_type' => 'mahasiswa', 'identity_number' => '',
    'email' => '', 'phone' => '', 'account_type' => 'passenger',
    'vehicle_type' => 'motor', 'brand' => '', 'model' => '', 'color' => '', 'plate_number' => '',
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    $values['email'] = strtolower($values['email']);
    $password = (string)($_POST['password'] ?? '');
    $confirmation = (string)($_POST['password_confirmation'] ?? '');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid. Muat ulang halaman dan coba kembali.';
    if (!in_array($values['account_type'], ['passenger', 'driver'], true)) $errors[] = 'Jenis akun tidak valid.';
    if (mb_strlen($values['full_name']) < 2 || mb_strlen($values['full_name']) > 120) $errors[] = 'Nama harus berisi 2–120 karakter.';
    if (!in_array($values['user_type'], ['mahasiswa', 'dosen', 'staf'], true)) $errors[] = 'Jenis pengguna tidak valid.';
    if ($values['identity_number'] === '' || mb_strlen($values['identity_number']) > 40) $errors[] = 'NIM/NIP/identitas pegawai wajib diisi.';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 190
        || strtolower(substr(strrchr($values['email'], '@') ?: '', 1)) !== 'gmail.com') {
        $errors[] = 'Gunakan alamat Gmail aktif untuk menerima kode verifikasi.';
    }
    if (!preg_match('/^[0-9+() .-]{8,25}$/', $values['phone'])) $errors[] = 'Nomor telepon tidak valid.';
    if (strlen($password) < 10) $errors[] = 'Password minimal 10 karakter.';
    if ($password !== $confirmation) $errors[] = 'Konfirmasi password tidak sama.';
    if ($values['account_type'] === 'driver') {
        if (!in_array($values['vehicle_type'], ['motor', 'mobil'], true)) $errors[] = 'Jenis kendaraan tidak valid.';
        foreach (['brand' => ['Merek kendaraan', 80], 'model' => ['Model kendaraan', 80], 'color' => ['Warna kendaraan', 50], 'plate_number' => ['Nomor polisi', 20]] as $key => [$label, $maximum]) {
            if ($values[$key] === '' || mb_strlen($values[$key]) > $maximum) $errors[] = $label . ' wajib diisi (maksimal ' . $maximum . ' karakter).';
        }
    }
    if (!$errors) {
        $existingUser = $pdo->prepare('SELECT email_verified FROM users WHERE email=:email LIMIT 1');
        $existingUser->execute(['email' => $values['email']]);
        $existing = $existingUser->fetch();
        if ($existing && (int)$existing['email_verified'] === 0) {
            $_SESSION['pending_verification_email'] = $values['email'];
            flash('info', 'Akun dengan email ini sudah dibuat tetapi belum diverifikasi. Lanjutkan verifikasi atau kirim ulang kodenya.');
            redirect('verify_email.php');
        }
        if ($existing) {
            $errors[] = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
        }
    }
    if (!$errors) {
        $documents = null;
        if ($values['account_type'] === 'driver') {
            try {
                $documents = store_driver_documents($_FILES);
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
        }
    }
    if (!$errors) {
        $newUserId = 0;
        $otp = '';
        try {
            $pdo->beginTransaction();
            $statement = $pdo->prepare(
                'INSERT INTO users (full_name, user_type, identity_number, email, phone, password_hash, role, email_verified)
                 VALUES (:name, :type, :identity, :email, :phone, :hash, "passenger", 0)'
            );
            $statement->execute([
                'name' => $values['full_name'], 'type' => $values['user_type'],
                'identity' => $values['identity_number'], 'email' => strtolower($values['email']),
                'phone' => $values['phone'], 'hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $newUserId = (int)$pdo->lastInsertId();
            if ($values['account_type'] === 'driver' && $documents !== null) {
                create_pending_driver_application($pdo, $newUserId, $values, $documents);
            }
            $otp = create_email_verification_otp();
            store_email_verification_otp($pdo, $newUserId, $otp);
            $pdo->commit();
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach (($documents['_stored_files'] ?? []) as $path) if (is_file($path)) unlink($path);
            if ($exception->getCode() === '23000') {
                $existingUser->execute(['email' => $values['email']]);
                $existing = $existingUser->fetch();
                if ($existing && (int)$existing['email_verified'] === 0) {
                    $_SESSION['pending_verification_email'] = $values['email'];
                    flash('info', 'Akun dengan email ini sudah dibuat tetapi belum diverifikasi. Lanjutkan verifikasi atau kirim ulang kodenya.');
                    redirect('verify_email.php');
                }
                $errors[] = $values['account_type'] === 'driver'
                    ? 'Email, identitas, atau nomor polisi sudah terdaftar.'
                    : 'Email atau nomor identitas sudah terdaftar.';
            } else {
                error_log('TeknikRide registration failed: ' . $exception->getMessage());
                $errors[] = 'Pendaftaran belum berhasil. Silakan coba kembali.';
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach (($documents['_stored_files'] ?? []) as $path) if (is_file($path)) unlink($path);
            error_log('TeknikRide registration setup failed: ' . $exception->getMessage());
            $errors[] = 'Pendaftaran belum berhasil. Periksa kembali data kendaraan dan coba lagi.';
        }
        if (!$errors && $newUserId > 0) {
            $_SESSION['pending_verification_email'] = $values['email'];
            try {
                send_email_verification_otp($values['email'], $values['full_name'], $otp);
                flash('success', 'Akun berhasil dibuat. Masukkan kode 6 digit yang kami kirim ke Gmail Anda dalam 5 menit.');
            } catch (Throwable $exception) {
                error_log('TeknikRide verification email delivery failed: ' . $exception->getMessage());
                flash('error', 'Akun berhasil dibuat, tetapi ' . email_verification_delivery_help($exception));
            }
            redirect('verify_email.php');
        }
    }
}
$pageTitle = 'Daftar';
$pageCss = 'auth.css';
$pageJs = 'auth.js';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-shell"><section class="auth-card card">
    <span class="eyebrow">Akun baru</span><h1>Daftar TeknikRide</h1>
    <p class="subcopy">Pilih akun penumpang atau ajukan diri sebagai pengemudi. Akun admin dibuat terpisah demi keamanan.</p>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <form class="form-grid" method="post" enctype="multipart/form-data" action="<?= e(app_url('register.php')) ?>" data-validate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="account_type">Daftar sebagai</label><select id="account_type" name="account_type" data-account-type><option value="passenger"<?= $values['account_type'] === 'passenger' ? ' selected' : '' ?>>Penumpang — memesan perjalanan</option><option value="driver"<?= $values['account_type'] === 'driver' ? ' selected' : '' ?>>Pengemudi — menerima pesanan setelah verifikasi</option></select></div>
        <div class="field"><label for="full_name">Nama lengkap</label><input id="full_name" name="full_name" autocomplete="name" required maxlength="120" value="<?= e($values['full_name']) ?>"></div>
        <div class="form-row">
            <div class="field"><label for="user_type">Jenis pengguna</label><select id="user_type" name="user_type" required><?php foreach (['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'staf' => 'Staf'] as $value => $label): ?><option value="<?= e($value) ?>"<?= $values['user_type'] === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="identity_number">NIM/NIP/identitas</label><input id="identity_number" name="identity_number" required maxlength="40" value="<?= e($values['identity_number']) ?>"></div>
        </div>
        <div class="field"><label for="email">Gmail aktif</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="190" value="<?= e($values['email']) ?>" placeholder="nama@gmail.com"><small>Kode verifikasi akan dikirim ke alamat ini.</small></div>
        <div class="field"><label for="phone">Nomor telepon</label><input id="phone" name="phone" type="tel" autocomplete="tel" required maxlength="25" value="<?= e($values['phone']) ?>"></div>
        <fieldset class="driver-registration-fields" data-driver-fields<?= $values['account_type'] === 'driver' ? '' : ' hidden' ?>>
            <legend>Informasi kendaraan dan dokumen pengemudi</legend>
            <div class="form-row">
                <div class="field"><label for="vehicle_type">Jenis kendaraan</label><select id="vehicle_type" name="vehicle_type" data-driver-required><option value="motor"<?= $values['vehicle_type'] === 'motor' ? ' selected' : '' ?>>Sepeda motor</option><option value="mobil"<?= $values['vehicle_type'] === 'mobil' ? ' selected' : '' ?>>Mobil</option></select></div>
                <div class="field"><label for="brand">Merek</label><input id="brand" name="brand" maxlength="80" value="<?= e($values['brand']) ?>" data-driver-required></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="model">Model</label><input id="model" name="model" maxlength="80" value="<?= e($values['model']) ?>" data-driver-required></div>
                <div class="field"><label for="color">Warna</label><input id="color" name="color" maxlength="80" value="<?= e($values['color']) ?>" data-driver-required></div>
            </div>
            <div class="field"><label for="plate_number">Nomor polisi</label><input id="plate_number" name="plate_number" maxlength="20" value="<?= e($values['plate_number']) ?>" data-driver-required></div>
            <div class="form-row">
                <div class="field"><label for="identity_document">Dokumen identitas (PDF/JPEG/PNG, maks. 4 MB)</label><input id="identity_document" name="identity_document" type="file" accept=".pdf,.jpg,.jpeg,.png" data-driver-required></div>
                <div class="field"><label for="vehicle_document">Dokumen kendaraan (PDF/JPEG/PNG, maks. 4 MB)</label><input id="vehicle_document" name="vehicle_document" type="file" accept=".pdf,.jpg,.jpeg,.png" data-driver-required></div>
            </div>
        </fieldset>
        <div class="field"><label for="password">Password (minimal 10 karakter)</label><div class="password-wrap"><input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required><button class="password-toggle" type="button" data-password-toggle="password" aria-pressed="false">Lihat</button></div></div>
        <div class="field"><label for="password_confirmation">Konfirmasi password</label><div class="password-wrap"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required><button class="password-toggle" type="button" data-password-toggle="password_confirmation" aria-pressed="false">Lihat</button></div></div>
        <button class="button button-primary auth-submit" type="submit">Buat akun</button>
    </form>
    <p class="auth-bottom">Admin tidak mendaftar melalui halaman ini. Akun admin awal dibuat melalui script seeder lokal.</p>
    <p class="auth-bottom">Sudah memiliki akun? <a href="<?= e(app_url('login.php')) ?>">Masuk</a></p>
</section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
