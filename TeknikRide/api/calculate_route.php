<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/routing.php';

if (!current_user() || current_user()['role'] !== 'passenger') {
    json_response(['message' => 'Silakan masuk sebagai penumpang.'], 401);
}
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    json_response(['message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}
$points = [
    $input['pickup_lat'] ?? null, $input['pickup_lng'] ?? null,
    $input['dropoff_lat'] ?? null, $input['dropoff_lng'] ?? null,
];
if (!is_valid_point($points[0], $points[1]) || !is_valid_point($points[2], $points[3])) {
    json_response(['message' => 'Tentukan titik penjemputan dan tujuan yang valid pada peta.'], 422);
}
$locationConfig = require __DIR__ . '/../config/location.php';
if (!empty($locationConfig['enforce_service_area'])
    && (count($locationConfig['service_polygon'] ?? []) < 3
        || !point_in_service_area((float)$points[0], (float)$points[1], $locationConfig)
        || !point_in_service_area((float)$points[2], (float)$points[3], $locationConfig))) {
    json_response(['message' => 'Titik jemput dan tujuan harus berada di area layanan Fakultas Teknik.'], 422);
}
$vehicleType = (string)($input['vehicle_type'] ?? '');
try {
    $route = fetch_route_data((float)$points[0], (float)$points[1], (float)$points[2], (float)$points[3]);
    $fare = calculate_fare($pdo, $vehicleType, $route['distance_km']);
    json_response([
        'distance_km' => number_format($route['distance_km'], 2, '.', ''),
        'base_fare' => $fare['base_fare'],
        'fare_per_km' => $fare['fare_per_km'],
        'total' => $fare['total'],
        'formatted_total' => 'Rp ' . number_format($fare['total'], 0, ',', '.'),
        'route_coordinates' => $route['coordinates'],
    ]);
} catch (InvalidArgumentException $exception) {
    json_response(['message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    error_log('TeknikRide route calculation failed: ' . $exception->getMessage());
    json_response(['message' => $exception->getMessage()], 502);
}
