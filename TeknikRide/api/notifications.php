<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = current_user();
if (!$user) json_response(['message' => 'Sesi telah berakhir.'], 401);
try {
    $pdo->beginTransaction();
    $query = $pdo->prepare(
        'SELECT id, type, message FROM notifications
         WHERE user_id=:user AND read_at IS NULL
         ORDER BY created_at ASC LIMIT 20 FOR UPDATE'
    );
    $query->execute(['user' => $user['id']]);
    $notifications = $query->fetchAll();
    if ($notifications) {
        $ids = array_map(static fn(array $item): int => (int)$item['id'], $notifications);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $markRead = $pdo->prepare("UPDATE notifications SET read_at=NOW() WHERE user_id=? AND id IN ({$placeholders})");
        $markRead->execute(array_merge([$user['id']], $ids));
    }
    $pdo->commit();
    json_response(['notifications' => $notifications]);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('TeknikRide notification poll failed: ' . $exception->getMessage());
    json_response(['message' => 'Notifikasi belum dapat dimuat.'], 500);
}
