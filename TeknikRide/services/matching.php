<?php
declare(strict_types=1);

function find_nearest_available_driver(PDO $pdo, string $vehicleType, float $pickupLat, float $pickupLng, ?int $orderId = null): ?array
{
    $sql = "
        SELECT dp.id, dp.user_id
        FROM driver_profiles dp
        JOIN vehicles v ON v.driver_id=dp.id AND v.is_active=1 AND v.vehicle_type=:vehicle_type
        JOIN driver_locations dl ON dl.driver_id=dp.id
        WHERE dp.status='approved' AND dp.availability='online'
          AND dl.updated_at >= CURRENT_TIMESTAMP - INTERVAL 2 MINUTE
          AND NOT EXISTS (
              SELECT 1 FROM orders active_order
              WHERE active_order.driver_id=dp.id
                AND active_order.status IN ('pending','accepted','arriving','arrived','in_progress')
          )";
    if ($orderId !== null) {
        $sql .= ' AND NOT EXISTS (
            SELECT 1 FROM order_declines declined
            WHERE declined.order_id=:order_id AND declined.driver_id=dp.id
        )';
    }
    $sql .= "
        ORDER BY 6371 * 2 * ASIN(SQRT(
            POWER(SIN(RADIANS(dl.latitude - :pickup_lat_a) / 2), 2)
            + COS(RADIANS(:pickup_lat_b)) * COS(RADIANS(dl.latitude))
            * POWER(SIN(RADIANS(dl.longitude - :pickup_lng) / 2), 2)
        )) ASC
        LIMIT 1
        FOR UPDATE";
    $statement = $pdo->prepare($sql);
    $parameters = [
        'vehicle_type' => $vehicleType,
        'pickup_lat_a' => $pickupLat,
        'pickup_lat_b' => $pickupLat,
        'pickup_lng' => $pickupLng,
    ];
    if ($orderId !== null) $parameters['order_id'] = $orderId;
    $statement->execute($parameters);
    $driver = $statement->fetch();
    return $driver ?: null;
}
