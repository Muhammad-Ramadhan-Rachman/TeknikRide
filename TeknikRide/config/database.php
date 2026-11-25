<?php
declare(strict_types=1);

$localConfig = __DIR__ . '/database.local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

$dbHost = getenv('TEKNIKRIDE_DB_HOST') ?: ($dbHost ?? 'localhost');
$dbName = getenv('TEKNIKRIDE_DB_NAME') ?: ($dbName ?? 'teknikride_db');
$dbUser = getenv('TEKNIKRIDE_DB_USER') ?: ($dbUser ?? 'root');
$dbPass = getenv('TEKNIKRIDE_DB_PASS') ?: ($dbPass ?? '');
$dbPort = getenv('TEKNIKRIDE_DB_PORT') ?: ($dbPort ?? '3306');

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4;connect_timeout=5",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $exception) {
    error_log('TeknikRide database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database belum siap. Periksa konfigurasi MySQL dan impor database/teknikride_db.sql.');
}
