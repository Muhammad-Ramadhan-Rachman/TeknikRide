<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') {
    json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
}
$orderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) json_response(['message' => 'Nomor pesanan tidak valid.'], 422);
$profile = $pdo->prepare("SELECT id FROM driver_profiles WHERE user_id=:user AND status='approved'");
$profile->execute(['user' => $user['id']]);
$driver = $profile->fetch();
if (!$driver) json_response(['message' => 'Akses pengemudi ditolak.'], 403);
$query = $pdo->prepare(
    "SELECT o.id, o.status, o.vehicle_type, o.pickup_label, o.pickup_lat, o.pickup_lng,
            o.dropoff_label, o.dropoff_lat, o.dropoff_lng, o.route_geometry,
            dl.latitude AS driver_latitude, dl.longitude AS driver_longitude,
            dl.updated_at AS driver_location_updated_at
     FROM orders o
     LEFT JOIN driver_locations dl ON dl.driver_id=:driver_location
     WHERE o.id=:order_id AND o.driver_id=:driver
       AND o.status IN ('pending','accepted','arriving','arrived','in_progress','completed')"
);
$query->execute([
    'driver_location' => $driver['id'],
    'order_id' => $orderId,
    'driver' => $driver['id'],
]);
$order = $query->fetch();
if (!$order) json_response(['message' => 'Order tidak tersedia untuk pengemudi ini.'], 404);
$order['route_coordinates'] = json_decode($order['route_geometry'], true, 512, JSON_THROW_ON_ERROR);
unset($order['route_geometry']);
json_response(['order' => $order]);
