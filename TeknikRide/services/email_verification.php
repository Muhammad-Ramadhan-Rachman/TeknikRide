<?php
declare(strict_types=1);

class EmailVerificationConfigurationException extends RuntimeException
{
}

function create_email_verification_otp(): string
{
    return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function store_email_verification_otp(PDO $pdo, int $userId, string $otp): void
{
    $statement = $pdo->prepare(
        'INSERT INTO email_verifications
            (user_id, otp_hash, expires_at, attempts, resend_count, window_started_at, last_sent_at)
         VALUES (:user, :hash, DATE_ADD(NOW(), INTERVAL 5 MINUTE), 0, 0, NOW(), NOW())
         ON DUPLICATE KEY UPDATE otp_hash=VALUES(otp_hash),
            expires_at=VALUES(expires_at), attempts=0, resend_count=0,
            window_started_at=NOW(), last_sent_at=NOW()'
    );
    $statement->execute([
        'user' => $userId,
        'hash' => password_hash($otp, PASSWORD_DEFAULT),
    ]);
}

function email_verification_api_key(): string
{
    return trim((string)getenv('TEKNIKRIDE_BREVO_API_KEY'));
}

function email_verification_smtp_configured(): bool
{
    $mailConfig = require __DIR__ . '/../config/mail.php';
    // Mode HTTPS API (Railway): cukup API key + alamat pengirim yang sudah diverifikasi di Brevo
    if (email_verification_api_key() !== '') {
        return filter_var($mailConfig['from_email'], FILTER_VALIDATE_EMAIL) !== false;
    }
    return $mailConfig['username'] !== ''
        && preg_match('/^[A-Za-z0-9]{16}$/D', $mailConfig['app_password']) === 1
        && filter_var($mailConfig['from_email'], FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Kirim email lewat Brevo HTTPS API (port 443). Dipakai di Railway karena SMTP diblokir
 * pada paket Free/Trial/Hobby.
 */
function send_email_via_brevo_api(array $mailConfig, string $email, string $name, string $subject, string $html, string $text): void
{
    $payload = json_encode([
        'sender' => ['name' => $mailConfig['from_name'], 'email' => $mailConfig['from_email']],
        'to' => [['email' => $email, 'name' => $name]],
        'subject' => $subject,
        'htmlContent' => $html,
        'textContent' => $text,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    $curl = curl_init('https://api.brevo.com/v3/smtp/email');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'accept: application/json',
            'content-type: application/json',
            'api-key: ' . email_verification_api_key(),
        ],
    ]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log('TeknikRide Brevo API gagal: HTTP ' . $status . ' ' . $error . ' ' . substr((string)$response, 0, 300));
        throw new RuntimeException('Brevo API gagal mengirim email (HTTP ' . $status . ').');
    }
}

function send_email_verification_otp(string $email, string $name, string $otp): void
{
    $mailConfig = require __DIR__ . '/../config/mail.php';
    $autoload = __DIR__ . '/../vendor/autoload.php';
    $useApi = email_verification_api_key() !== '';
    if (!$useApi && !is_file($autoload)) {
        throw new RuntimeException('PHPMailer belum terpasang. Jalankan composer install di folder proyek.');
    }
    if (!email_verification_smtp_configured()) {
        throw new EmailVerificationConfigurationException('Konfigurasi pengiriman email belum lengkap.');
    }

    $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $htmlBody = '<!doctype html><html lang="id"><body style="margin:0;background:#f7f8f5;font-family:Arial,sans-serif;color:#202923">'
        . '<main style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border:1px solid #e4e9e4;border-radius:16px">'
        . '<p style="color:#237a57;font-weight:bold;letter-spacing:2px">TEKNIKRIDE</p>'
        . '<h1 style="font-size:24px">Verifikasi email Anda</h1>'
        . '<p>Halo ' . $safeName . ', kami menerima pendaftaran akun TeknikRide menggunakan alamat email ini.</p>'
        . '<p>Masukkan kode verifikasi berikut:</p>'
        . '<p style="padding:18px;background:#dcefe5;border-radius:12px;text-align:center;font-size:32px;font-weight:bold;letter-spacing:9px;color:#17583f">'
        . htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p>Kode berlaku selama <strong>5 menit</strong>. Jika Anda tidak melakukan pendaftaran, abaikan email ini.</p>'
        . '<p style="color:#78827b;font-size:13px">Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku sebagai TeknikRide.</p>'
        . '</main></body></html>';
    $textBody = "Halo {$name}, kode verifikasi email TeknikRide Anda: {$otp}. Kode berlaku selama 5 menit. Jangan bagikan kode ini kepada siapa pun.";
    $subject = 'Kode verifikasi email TeknikRide';

    if ($useApi) {
        send_email_via_brevo_api($mailConfig, $email, $name, $subject, $htmlBody, $textBody);
        return;
    }

    require_once $autoload;
    $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $mailConfig['host'];
    $mailer->SMTPAuth = true;
    $mailer->Username = $mailConfig['username'];
    $mailer->Password = $mailConfig['app_password'];
    $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = (int)$mailConfig['port'];
    $mailer->CharSet = 'UTF-8';
    $mailer->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
    $mailer->addAddress($email, $name);
    $mailer->isHTML(true);
    $mailer->Subject = $subject;
    $mailer->Body = $htmlBody;
    $mailer->AltBody = $textBody;
    $mailer->send();
}

function email_verification_delivery_help(Throwable $exception): string
{
    if ($exception instanceof EmailVerificationConfigurationException) {
        $mailConfig = require __DIR__ . '/../config/mail.php';
        if (email_verification_api_key() !== '') {
            return 'Alamat pengirim belum valid. Isi TEKNIKRIDE_MAIL_FROM dengan email yang sudah diverifikasi sebagai Sender di Brevo.';
        }
        if ($mailConfig['username'] !== '' && strlen($mailConfig['app_password']) !== 16) {
            return 'Google App Password pada config/mail.local.php harus terdiri dari 16 karakter. Buat App Password baru di Akun Google, salin semua 16 karakternya, dan jangan gunakan password Gmail biasa.';
        }
        if ($mailConfig['username'] !== '' && preg_match('/^[A-Za-z0-9]{16}$/D', $mailConfig['app_password']) !== 1) {
            return 'Google App Password pada config/mail.local.php berisi karakter yang tidak sesuai. Masukkan 16 karakter App Password dari Google tanpa tanda kutip atau teks tambahan.';
        }
        return 'Email belum dikirim karena Gmail pengirim dan Google App Password belum diisi. Lengkapi config/mail.local.php, lalu kirim ulang kode. Jangan gunakan password Gmail biasa.';
    }
    if (strpos($exception->getMessage(), 'Brevo API gagal') !== false) {
        return 'Email gagal dikirim lewat Brevo API. Pastikan TEKNIKRIDE_BREVO_API_KEY benar dan alamat pengirim (TEKNIKRIDE_MAIL_FROM) sudah diverifikasi sebagai Sender di Brevo.';
    }
    if (strpos($exception->getMessage(), 'PHPMailer belum terpasang') !== false) {
        return 'PHPMailer belum tersedia. Jalankan composer install di folder TeknikRide, lalu kirim ulang kode.';
    }
    return 'Gmail SMTP gagal mengirim. Periksa alamat Gmail pengirim, Google App Password, dan koneksi internet Apache, lalu kirim ulang kode setelah jeda.';
}
