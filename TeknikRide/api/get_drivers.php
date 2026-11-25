<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_login('admin');
$query = $pdo->query(
    "SELECT u.full_name, dp.availability, v.vehicle_type, v.plate_number,
            dl.latitude, dl.longitude, dl.updated_at
     FROM driver_profiles dp JOIN users u ON u.id=dp.user_id
     LEFT JOIN vehicles v ON v.driver_id=dp.id AND v.is_active=1
     LEFT JOIN driver_locations dl ON dl.driver_id=dp.id AND dl.updated_at >= CURRENT_TIMESTAMP - INTERVAL 2 MINUTE
     WHERE dp.status='approved' AND dp.availability IN ('online','busy')
     ORDER BY dl.updated_at DESC"
);
json_response(['drivers' => $query->fetchAll()]);
