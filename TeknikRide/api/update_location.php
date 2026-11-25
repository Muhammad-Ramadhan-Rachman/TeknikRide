<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/routing.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
if (!is_valid_point($input['latitude'] ?? null, $input['longitude'] ?? null)) json_response(['message' => 'Koordinat tidak valid.'], 422);
$profileQuery = $pdo->prepare("SELECT id FROM driver_profiles WHERE user_id=:user AND status='approved' AND availability IN ('online','busy')");
$profileQuery->execute(['user' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) json_response(['message' => 'Aktifkan status online setelah verifikasi pengemudi.'], 403);
$locationConfig = require __DIR__ . '/../config/location.php';
if (!empty($locationConfig['enforce_service_area'])
    && !point_in_service_area((float)$input['latitude'], (float)$input['longitude'], $locationConfig)) {
    json_response(['message' => 'Lokasi berada di luar area layanan atau area belum dikonfigurasi.'], 422);
}
$save = $pdo->prepare(
    'INSERT INTO driver_locations (driver_id, latitude, longitude) VALUES (:driver, :lat, :lng)
     ON DUPLICATE KEY UPDATE latitude=VALUES(latitude), longitude=VALUES(longitude), updated_at=CURRENT_TIMESTAMP'
);
$save->execute(['driver' => $profile['id'], 'lat' => $input['latitude'], 'lng' => $input['longitude']]);
json_response(['message' => 'Lokasi diperbarui.']);
