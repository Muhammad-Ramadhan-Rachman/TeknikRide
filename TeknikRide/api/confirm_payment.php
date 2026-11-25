<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk terlebih dahulu.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
$orderId = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
if (!$orderId) json_response(['message' => 'Nomor pesanan tidak valid.'], 422);
$profile = $pdo->prepare("SELECT id FROM driver_profiles WHERE user_id=:user AND status='approved'");
$profile->execute(['user' => $user['id']]);
$driver = $profile->fetch();
if (!$driver) json_response(['message' => 'Hanya pengemudi terverifikasi yang dapat mengonfirmasi pembayaran.'], 403);
try {
    $pdo->beginTransaction();
    $orderQuery = $pdo->prepare("SELECT passenger_id, total_fare, status FROM orders WHERE id=:id AND driver_id=:driver FOR UPDATE");
    $orderQuery->execute(['id' => $orderId, 'driver' => $driver['id']]);
    $order = $orderQuery->fetch();
    if (!$order || $order['status'] !== 'completed') {
        $pdo->rollBack();
        json_response(['message' => 'Pembayaran hanya dapat dikonfirmasi untuk perjalanan selesai milik Anda.'], 409);
    }
    $payment = $pdo->prepare("UPDATE payments SET status='paid', paid_at=NOW(), confirmed_by=:user WHERE order_id=:order AND status='unpaid'");
    $payment->execute(['user' => $user['id'], 'order' => $orderId]);
    if ($payment->rowCount() !== 1) {
        $pdo->rollBack();
        json_response(['message' => 'Pembayaran telah dikonfirmasi sebelumnya atau tidak tersedia.'], 409);
    }
    $notify = $pdo->prepare('INSERT INTO notifications (user_id, order_id, type, message) VALUES (:user, :order, "payment_paid", "Pengemudi mengonfirmasi pembayaran tunai Anda.")');
    $notify->execute(['user' => $order['passenger_id'], 'order' => $orderId]);
    $pdo->commit();
    json_response(['message' => 'Pembayaran tunai berhasil dikonfirmasi.']);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide payment confirmation failed: ' . $exception->getMessage());
    json_response(['message' => 'Pembayaran belum dapat dikonfirmasi.'], 500);
}
