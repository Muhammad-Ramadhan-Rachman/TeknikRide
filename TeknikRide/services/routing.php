<?php
declare(strict_types=1);

function is_valid_point($latitude, $longitude): bool
{
    return is_numeric($latitude) && is_numeric($longitude)
        && is_finite((float)$latitude) && is_finite((float)$longitude)
        && (float)$latitude >= -90 && (float)$latitude <= 90
        && (float)$longitude >= -180 && (float)$longitude <= 180;
}

function point_in_service_area(float $latitude, float $longitude, array $locationConfig): bool
{
    $polygon = $locationConfig['service_polygon'] ?? [];
    if (count($polygon) < 3) {
        return false;
    }

    $inside = false;
    $count = count($polygon);
    for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
        [$latI, $lngI] = $polygon[$i];
        [$latJ, $lngJ] = $polygon[$j];
        $crosses = (($lngI > $longitude) !== ($lngJ > $longitude))
            && ($latitude < ($latJ - $latI) * ($longitude - $lngI) / (($lngJ - $lngI) ?: 0.000000001) + $latI);
        if ($crosses) {
            $inside = !$inside;
        }
    }
    return $inside;
}

function fetch_route_data(float $pickupLat, float $pickupLng, float $dropoffLat, float $dropoffLng): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi PHP cURL belum aktif.');
    }
    $url = sprintf(
        'https://router.project-osrm.org/route/v1/driving/%.7F,%.7F;%.7F,%.7F?overview=full&geometries=geojson&alternatives=false&steps=false',
        $pickupLng,
        $pickupLat,
        $dropoffLng,
        $dropoffLat
    );
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_USERAGENT => 'TeknikRide/1.0 (local campus mobility prototype)',
    ]);
    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    if ($response === false || $status !== 200) {
        throw new RuntimeException('Layanan routing tidak dapat menghitung rute saat ini.' . ($error ? ' ' . $error : ''));
    }
    $data = json_decode($response, true);
    if (!is_array($data) || ($data['code'] ?? '') !== 'Ok'
        || empty($data['routes'][0]['distance'])
        || empty($data['routes'][0]['geometry']['coordinates'])
        || !is_array($data['routes'][0]['geometry']['coordinates'])) {
        throw new RuntimeException('Rute jalan tidak ditemukan untuk titik yang dipilih.');
    }
    $distanceKm = round(((float)$data['routes'][0]['distance']) / 1000, 2);
    if ($distanceKm <= 0) {
        throw new RuntimeException('Jarak rute yang diterima tidak valid.');
    }
    return [
        'distance_km' => $distanceKm,
        'coordinates' => $data['routes'][0]['geometry']['coordinates'],
    ];
}

function calculate_fare(PDO $pdo, string $vehicleType, float $distanceKm): array
{
    if (!in_array($vehicleType, ['motor', 'mobil'], true)) {
        throw new InvalidArgumentException('Jenis kendaraan tidak valid.');
    }
    $statement = $pdo->prepare('SELECT base_fare, fare_per_km FROM tariffs WHERE vehicle_type = :type AND is_active = 1');
    $statement->execute(['type' => $vehicleType]);
    $tariff = $statement->fetch();
    if (!$tariff) {
        throw new RuntimeException('Tarif kendaraan belum tersedia.');
    }
    $baseFare = (float)$tariff['base_fare'];
    $perKm = (float)$tariff['fare_per_km'];
    return [
        'base_fare' => $baseFare,
        'fare_per_km' => $perKm,
        'total' => round($baseFare + $distanceKm * $perKm),
    ];
}
