<?php
declare(strict_types=1);

/*
 * Peta dimulai pada tampilan dunia, bukan lokasi kampus yang diasumsikan.
 * Pusatkan ke kampus dan aktifkan geofence hanya setelah batas resmi tersedia.
 */
return [
    'center' => [20.0, 0.0],
    'zoom' => 2,
    'enforce_service_area' => false,
    'service_polygon' => [],
];
