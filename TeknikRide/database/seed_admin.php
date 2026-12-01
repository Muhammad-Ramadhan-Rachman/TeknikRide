<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/database.php';

$email = strtolower(trim($argv[1] ?? 'admin@teknikride.local'));
$name = trim($argv[2] ?? 'Administrator TeknikRide');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Pemakaian: php database/seed_admin.php [email-admin] [nama-admin]\n");
    exit(1);
}
$password = rtrim(strtr(base64_encode(random_bytes(24)), '+/', '-_'), '=');

$statement = $pdo->prepare(
    'INSERT INTO users (full_name, user_type, identity_number, email, phone, password_hash, role, email_verified, email_verified_at)
     VALUES (:name, "staf", :identity, :email, "", :hash, "admin", 1, NOW())
     ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash),
         role = "admin", email_verified = 1, email_verified_at = NOW()'
);
$statement->execute([
    'name' => $name,
    'identity' => 'ADMIN-' . bin2hex(random_bytes(6)),
    'email' => $email,
    'hash' => password_hash($password, PASSWORD_DEFAULT),
]);
fwrite(STDOUT, "Akun admin siap. Simpan password ini sekarang; password hanya ditampilkan sekali.\n");
fwrite(STDOUT, "Email: {$email}\nPassword: {$password}\n");
