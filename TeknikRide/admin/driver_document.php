<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$type = (string)($_GET['type'] ?? '');
$column = $type === 'identity' ? 'identity_document' : ($type === 'vehicle' ? 'vehicle_document' : null);
if (!$id || !$column) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}
$statement = $pdo->prepare("SELECT {$column} AS document_path FROM driver_profiles WHERE id=:id");
$statement->execute(['id' => $id]);
$record = $statement->fetch();
$relative = $record['document_path'] ?? '';
if (!preg_match('#^private/[a-f0-9]{40}\.(pdf|jpg|png)$#', $relative)) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}
$path = __DIR__ . '/../uploads/' . $relative;
if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas dokumen tidak ditemukan.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['application/pdf','image/jpeg','image/png'], true)) {
    http_response_code(415);
    exit('Format dokumen tidak didukung.');
}
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="driver-' . (int)$id . '-' . $type . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
readfile($path);
