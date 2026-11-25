<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
$orderId = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
$nextStatus = (string)($input['status'] ?? '');
$transitions = ['accepted' => 'arriving', 'arriving' => 'arrived', 'arrived' => 'in_progress', 'in_progress' => 'completed'];
if (!$orderId || !in_array($nextStatus, array_values($transitions), true)) json_response(['message' => 'Perubahan status tidak valid.'], 422);
$profileQuery = $pdo->prepare('SELECT id FROM driver_profiles WHERE user_id=:user AND status="approved"');
$profileQuery->execute(['user' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) json_response(['message' => 'Akses pengemudi ditolak.'], 403);
try {
    $pdo->beginTransaction();
    $orderQuery = $pdo->prepare('SELECT id, passenger_id, status FROM orders WHERE id=:id AND driver_id=:driver FOR UPDATE');
    $orderQuery->execute(['id' => $orderId, 'driver' => $profile['id']]);
    $order = $orderQuery->fetch();
    if (!$order || ($transitions[$order['status']] ?? null) !== $nextStatus) {
        $pdo->rollBack();
        json_response(['message' => 'Status perjalanan sudah berubah atau transisi tidak diizinkan.'], 409);
    }
    if ($nextStatus === 'completed') {
        $update = $pdo->prepare('UPDATE orders SET status=:status, completed_at=NOW() WHERE id=:id');
    } else {
        $update = $pdo->prepare('UPDATE orders SET status=:status WHERE id=:id');
    }
    $update->execute(['status' => $nextStatus, 'id' => $orderId]);
    if ($nextStatus === 'completed') {
        $availability = $pdo->prepare("UPDATE driver_profiles SET availability='online' WHERE id=:id");
        $availability->execute(['id' => $profile['id']]);
    }
    $message = [
        'arriving' => 'Pengemudi sedang menuju titik penjemputan.',
        'arrived' => 'Pengemudi telah tiba di titik penjemputan.',
        'in_progress' => 'Perjalanan Anda telah dimulai.',
        'completed' => 'Perjalanan selesai. Silakan bayar tunai kepada pengemudi.',
    ][$nextStatus];
    $notify = $pdo->prepare('INSERT INTO notifications (user_id, order_id, type, message) VALUES (:user, :order, :type, :message)');
    $notify->execute(['user' => $order['passenger_id'], 'order' => $orderId, 'type' => $nextStatus, 'message' => $message]);
    $pdo->commit();
    json_response(['message' => 'Status perjalanan diperbarui.', 'status' => $nextStatus]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide order status update failed: ' . $exception->getMessage());
    json_response(['message' => 'Status perjalanan belum dapat diubah.'], 500);
}
