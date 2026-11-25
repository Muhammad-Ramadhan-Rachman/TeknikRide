<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user) json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
$orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) json_response(['message' => 'Nomor pesanan tidak valid.'], 422);
$query = $pdo->prepare(
    "SELECT o.id, o.status, o.vehicle_type, o.pickup_label, o.dropoff_label,
            o.distance_km, o.total_fare, o.driver_id, o.pickup_lat, o.pickup_lng,
            o.dropoff_lat, o.dropoff_lng, o.route_geometry, p.status AS payment_status,
            driver_user.full_name AS driver_name, driver_user.phone AS driver_phone,
            v.vehicle_type AS driver_vehicle_type, v.brand AS driver_vehicle_brand,
            v.model AS driver_vehicle_model, v.color AS driver_vehicle_color,
            v.plate_number AS driver_plate_number,
            IF(o.status IN ('accepted','arriving','arrived','in_progress','completed'), dl.latitude, NULL) AS latitude,
            IF(o.status IN ('accepted','arriving','arrived','in_progress','completed'), dl.longitude, NULL) AS longitude,
            IF(o.status IN ('accepted','arriving','arrived','in_progress','completed'), dl.updated_at, NULL) AS location_updated_at
     FROM orders o LEFT JOIN payments p ON p.order_id=o.id
     LEFT JOIN driver_locations dl ON dl.driver_id=o.driver_id
     LEFT JOIN driver_profiles dp ON dp.id=o.driver_id
     LEFT JOIN users driver_user ON driver_user.id=dp.user_id
     LEFT JOIN vehicles v ON v.driver_id=dp.id AND v.is_active=1
     WHERE o.id=:id AND o.passenger_id=:passenger"
);
$query->execute(['id' => $orderId, 'passenger' => $user['id']]);
$order = $query->fetch();
if (!$order) json_response(['message' => 'Pesanan tidak ditemukan.'], 404);
if (($_GET['include_route'] ?? '') === '1') {
    $order['route_coordinates'] = json_decode($order['route_geometry'], true, 512, JSON_THROW_ON_ERROR);
}
unset($order['route_geometry']);
json_response(['order' => $order]);
