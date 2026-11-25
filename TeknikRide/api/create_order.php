<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/routing.php';
require_once __DIR__ . '/../services/matching.php';

$user = current_user();
if (!$user || $user['role'] !== 'passenger') {
    json_response(['message' => 'Silakan masuk sebagai penumpang.'], 401);
}
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    json_response(['message' => 'Token keamanan tidak valid.'], 403);
}
$coordinates = [
    $input['pickup_lat'] ?? null, $input['pickup_lng'] ?? null,
    $input['dropoff_lat'] ?? null, $input['dropoff_lng'] ?? null,
];
$vehicleType = (string)($input['vehicle_type'] ?? '');
if (!is_valid_point($coordinates[0], $coordinates[1]) || !is_valid_point($coordinates[2], $coordinates[3])
    || !in_array($vehicleType, ['motor', 'mobil'], true)) {
    json_response(['message' => 'Data perjalanan tidak lengkap atau tidak valid.'], 422);
}
$locationConfig = require __DIR__ . '/../config/location.php';
if (!empty($locationConfig['enforce_service_area'])
    && (count($locationConfig['service_polygon'] ?? []) < 3
        || !point_in_service_area((float)$coordinates[0], (float)$coordinates[1], $locationConfig)
        || !point_in_service_area((float)$coordinates[2], (float)$coordinates[3], $locationConfig))) {
    json_response(['message' => 'Perjalanan harus berada di dalam area layanan.'], 422);
}
try {
    $route = fetch_route_data((float)$coordinates[0], (float)$coordinates[1], (float)$coordinates[2], (float)$coordinates[3]);
    $distance = $route['distance_km'];
    $fare = calculate_fare($pdo, $vehicleType, $distance);
    $pdo->beginTransaction();
    $driver = find_nearest_available_driver($pdo, $vehicleType, (float)$coordinates[0], (float)$coordinates[1]);
    if (!$driver) {
        $pdo->rollBack();
        json_response(['message' => 'Belum ada pengemudi online dengan kendaraan dan lokasi GPS terbaru yang sesuai. Coba beberapa saat lagi.'], 409);
    }
    $insert = $pdo->prepare(
        "INSERT INTO orders
         (passenger_id, driver_id, vehicle_type, pickup_label, pickup_lat, pickup_lng,
          dropoff_label, dropoff_lat, dropoff_lng, distance_km, route_geometry, base_fare_snapshot,
          fare_per_km_snapshot, total_fare, status)
         VALUES (:passenger, :driver, :type, :pickup_label, :pickup_lat, :pickup_lng,
          :dropoff_label, :dropoff_lat, :dropoff_lng, :distance, :geometry, :base_fare, :per_km, :total, 'pending')"
    );
    $insert->execute([
        'passenger' => $user['id'], 'driver' => $driver['id'], 'type' => $vehicleType,
        'pickup_label' => mb_substr(trim((string)($input['pickup_label'] ?? 'Titik pada peta')), 0, 180),
        'pickup_lat' => $coordinates[0], 'pickup_lng' => $coordinates[1],
        'dropoff_label' => mb_substr(trim((string)($input['dropoff_label'] ?? 'Titik pada peta')), 0, 180),
        'dropoff_lat' => $coordinates[2], 'dropoff_lng' => $coordinates[3],
        'distance' => $distance, 'geometry' => json_encode($route['coordinates'], JSON_THROW_ON_ERROR),
        'base_fare' => $fare['base_fare'],
        'per_km' => $fare['fare_per_km'], 'total' => $fare['total'],
    ]);
    $orderId = (int)$pdo->lastInsertId();
    $payment = $pdo->prepare("INSERT INTO payments (order_id, amount, method, status) VALUES (:order_id, :amount, 'cash', 'unpaid')");
    $payment->execute(['order_id' => $orderId, 'amount' => $fare['total']]);
    $notify = $pdo->prepare(
        'INSERT INTO notifications (user_id, order_id, type, message)
         VALUES (:user_id, :order_id, "new_order", :message)'
    );
    $notify->execute([
        'user_id' => $driver['user_id'], 'order_id' => $orderId,
        'message' => 'Pesanan kendaraan ' . $vehicleType . ' baru menunggu penerimaan.',
    ]);
    $pdo->commit();
    json_response(['message' => 'Pesanan dibuat dan menunggu konfirmasi pengemudi.', 'order_id' => $orderId], 201);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide order creation failed: ' . $exception->getMessage());
    json_response(['message' => 'Pesanan belum dapat dibuat. Pastikan MySQL dan layanan rute tersedia.'], 502);
}
