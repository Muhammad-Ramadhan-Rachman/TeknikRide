<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/database.php';

$columns = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('email_verified', $columns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 1 AFTER is_active');
    fwrite(STDOUT, "Kolom email_verified ditambahkan; akun lama tetap terverifikasi.\n");
}
if (!in_array('email_verified_at', $columns, true)) {
    $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL AFTER email_verified');
    fwrite(STDOUT, "Kolom email_verified_at ditambahkan.\n");
}
$pdo->exec(
    "CREATE TABLE IF NOT EXISTS email_verifications (
        user_id BIGINT UNSIGNED NOT NULL,
        otp_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL,
        last_sent_at DATETIME NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (user_id),
        KEY idx_email_verifications_expiry (expires_at),
        CONSTRAINT fk_email_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
fwrite(STDOUT, "Tabel email_verifications siap. Data pengguna lama tidak dihapus.\n");
