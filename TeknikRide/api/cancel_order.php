<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk sebagai penumpang.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
$orderId = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) json_response(['message' => 'Nomor pesanan tidak valid.'], 422);
try {
    $pdo->beginTransaction();
    $query = $pdo->prepare('SELECT driver_id, status FROM orders WHERE id=:id AND passenger_id=:user FOR UPDATE');
    $query->execute(['id' => $orderId, 'user' => $user['id']]);
    $order = $query->fetch();
    if (!$order || !in_array($order['status'], ['pending','accepted'], true)) {
        $pdo->rollBack();
        json_response(['message' => 'Pesanan tidak ditemukan atau tidak dapat dibatalkan pada tahap ini.'], 409);
    }
    $cancel = $pdo->prepare("UPDATE orders SET status='cancelled' WHERE id=:id");
    $cancel->execute(['id' => $orderId]);
    if ($order['driver_id']) {
        $free = $pdo->prepare("UPDATE driver_profiles SET availability='online' WHERE id=:id AND availability='busy'");
        $free->execute(['id' => $order['driver_id']]);
        $notify = $pdo->prepare(
            'INSERT INTO notifications (user_id, order_id, type, message)
             SELECT user_id, :order, "order_cancelled", "Penumpang membatalkan pesanan."
             FROM driver_profiles WHERE id=:driver'
        );
        $notify->execute(['order' => $orderId, 'driver' => $order['driver_id']]);
    }
    $pdo->commit();
    json_response(['message' => 'Pesanan dibatalkan.']);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide order cancellation failed: ' . $exception->getMessage());
    json_response(['message' => 'Pesanan belum dapat dibatalkan.'], 500);
}
