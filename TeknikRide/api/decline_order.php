<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/matching.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
$orderId = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) json_response(['message' => 'Nomor pesanan tidak valid.'], 422);
$profileQuery = $pdo->prepare("SELECT id FROM driver_profiles WHERE user_id=:user AND status='approved'");
$profileQuery->execute(['user' => $user['id']]);
$profile = $profileQuery->fetch();
if (!$profile) json_response(['message' => 'Akses pengemudi ditolak.'], 403);
try {
    $pdo->beginTransaction();
    $orderQuery = $pdo->prepare("SELECT passenger_id, vehicle_type, pickup_lat, pickup_lng FROM orders WHERE id=:id AND driver_id=:driver AND status='pending' FOR UPDATE");
    $orderQuery->execute(['id' => $orderId, 'driver' => $profile['id']]);
    $order = $orderQuery->fetch();
    if (!$order) {
        $pdo->rollBack();
        json_response(['message' => 'Pesanan sudah berubah atau tidak ditugaskan kepada Anda.'], 409);
    }
    $decline = $pdo->prepare('INSERT INTO order_declines (order_id, driver_id) VALUES (:order, :driver)');
    $decline->execute(['order' => $orderId, 'driver' => $profile['id']]);
    $nextDriver = find_nearest_available_driver(
        $pdo,
        $order['vehicle_type'],
        (float)$order['pickup_lat'],
        (float)$order['pickup_lng'],
        (int)$orderId
    );
    if ($nextDriver) {
        $update = $pdo->prepare("UPDATE orders SET driver_id=:driver WHERE id=:order AND status='pending'");
        $update->execute(['driver' => $nextDriver['id'], 'order' => $orderId]);
        $notify = $pdo->prepare('INSERT INTO notifications (user_id, order_id, type, message) VALUES (:user, :order, "new_order", "Ada pesanan perjalanan baru yang menunggu konfirmasi.")');
        $notify->execute(['user' => $nextDriver['user_id'], 'order' => $orderId]);
        $message = 'Pesanan ditolak dan ditawarkan kepada pengemudi berikutnya.';
    } else {
        $cancel = $pdo->prepare("UPDATE orders SET driver_id=NULL, status='cancelled' WHERE id=:order AND status='pending'");
        $cancel->execute(['order' => $orderId]);
        $notify = $pdo->prepare('INSERT INTO notifications (user_id, order_id, type, message) VALUES (:user, :order, "no_driver", "Pengemudi yang tersedia belum dapat menerima pesanan. Silakan buat pesanan baru nanti.")');
        $notify->execute(['user' => $order['passenger_id'], 'order' => $orderId]);
        $message = 'Tidak ada pengemudi lain yang tersedia. Pesanan dibatalkan dan penumpang diberi tahu.';
    }
    $pdo->commit();
    json_response(['message' => $message]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide order decline failed: ' . $exception->getMessage());
    json_response(['message' => 'Pesanan belum dapat ditolak.'], 500);
}
