<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
$orderId = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) json_response(['message' => 'Nomor pesanan tidak valid.'], 422);
$profileQuery = $pdo->prepare("SELECT id FROM driver_profiles WHERE user_id=:user AND status='approved' AND availability='online'");
$profileQuery->execute(['user' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) json_response(['message' => 'Akun pengemudi belum disetujui atau sedang offline.'], 403);
try {
    $pdo->beginTransaction();
    $lockedProfile = $pdo->prepare('SELECT availability FROM driver_profiles WHERE id=:id FOR UPDATE');
    $lockedProfile->execute(['id' => $profile['id']]);
    $currentProfile = $lockedProfile->fetch();
    $active = $pdo->prepare("SELECT id FROM orders WHERE driver_id=:driver AND status IN ('accepted','arriving','arrived','in_progress') FOR UPDATE");
    $active->execute(['driver' => $profile['id']]);
    $orderStatement = $pdo->prepare("SELECT id, passenger_id, vehicle_type FROM orders WHERE id=:id AND driver_id=:driver AND status='pending' FOR UPDATE");
    $orderStatement->execute(['id' => $orderId, 'driver' => $profile['id']]);
    $order = $orderStatement->fetch();
    $vehicle = $pdo->prepare('SELECT id FROM vehicles WHERE driver_id=:driver AND vehicle_type=:type AND is_active=1 LIMIT 1');
    if ($order) $vehicle->execute(['driver' => $profile['id'], 'type' => $order['vehicle_type']]);
    if (!$currentProfile || $currentProfile['availability'] !== 'online' || $active->fetch() || !$order || !$vehicle->fetch()) {
        $pdo->rollBack();
        json_response(['message' => 'Pesanan sudah diambil, kendaraan tidak sesuai, atau Anda sedang memiliki perjalanan aktif.'], 409);
    }
    $update = $pdo->prepare("UPDATE orders SET status='accepted' WHERE id=:order AND driver_id=:driver AND status='pending'");
    $update->execute(['driver' => $profile['id'], 'order' => $orderId]);
    if ($update->rowCount() !== 1) {
        $pdo->rollBack();
        json_response(['message' => 'Pesanan sudah diterima pengemudi lain.'], 409);
    }
    $busy = $pdo->prepare("UPDATE driver_profiles SET availability='busy' WHERE id=:id");
    $busy->execute(['id' => $profile['id']]);
    $notify = $pdo->prepare('INSERT INTO notifications (user_id, order_id, type, message) VALUES (:user, :order, "driver_accepted", "Pengemudi menerima pesanan Anda.")');
    $notify->execute(['user' => $order['passenger_id'], 'order' => $orderId]);
    $pdo->commit();
    json_response(['message' => 'Pesanan berhasil diterima.']);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide accept order failed: ' . $exception->getMessage());
    json_response(['message' => 'Pesanan belum dapat diterima.'], 500);
}
