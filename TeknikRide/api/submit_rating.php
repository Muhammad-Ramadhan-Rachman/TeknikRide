<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user || $user['role'] !== 'passenger') json_response(['message' => 'Silakan masuk sebagai penumpang.'], 401);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
if (!verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_response(['message' => 'Token keamanan tidak valid.'], 403);
$orderId = filter_var($input['order_id'] ?? null, FILTER_VALIDATE_INT);
$score = filter_var($input['score'] ?? null, FILTER_VALIDATE_INT);
$comment = trim((string)($input['comment'] ?? ''));
if (!$orderId || !$score || $score < 1 || $score > 5 || mb_strlen($comment) > 1000) json_response(['message' => 'Data rating tidak valid.'], 422);
$orderQuery = $pdo->prepare("SELECT driver_id FROM orders WHERE id=:id AND passenger_id=:user AND status='completed'");
$orderQuery->execute(['id' => $orderId, 'user' => $user['id']]);
$order = $orderQuery->fetch();
if (!$order || !$order['driver_id']) json_response(['message' => 'Rating hanya tersedia untuk perjalanan selesai milik Anda.'], 409);
try {
    $insert = $pdo->prepare('INSERT INTO ratings (order_id, passenger_id, driver_id, score, comment) VALUES (:order, :passenger, :driver, :score, :comment)');
    $insert->execute(['order' => $orderId, 'passenger' => $user['id'], 'driver' => $order['driver_id'], 'score' => $score, 'comment' => $comment ?: null]);
    json_response(['message' => 'Terima kasih, rating berhasil disimpan.'], 201);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') json_response(['message' => 'Pesanan ini sudah diberi rating.'], 409);
    error_log('TeknikRide rating submission failed: ' . $exception->getMessage());
    json_response(['message' => 'Rating belum dapat disimpan.'], 500);
}
