<?php
declare(strict_types=1);

function store_driver_documents(array $files): array
{
    $extensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $validated = [];
    foreach (['identity_document', 'vehicle_document'] as $field) {
        $file = $files[$field] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Unggah dokumen identitas dan dokumen kendaraan.');
        }
        if (($file['size'] ?? 0) > 4 * 1024 * 1024) {
            throw new RuntimeException('Ukuran setiap dokumen maksimal 4 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($extensions[$mime])) {
            throw new RuntimeException('Dokumen hanya menerima format PDF, JPEG, atau PNG.');
        }
        $validated[$field] = [
            'tmp_name' => $file['tmp_name'],
            'path' => 'private/' . bin2hex(random_bytes(20)) . '.' . $extensions[$mime],
        ];
    }

    $directory = dirname(__DIR__) . '/uploads/private';
    $stored = [];
    foreach ($validated as $field => $document) {
        $target = $directory . '/' . basename($document['path']);
        if (!move_uploaded_file($document['tmp_name'], $target)) {
            foreach ($stored as $path) {
                if (is_file($path)) unlink($path);
            }
            throw new RuntimeException('Dokumen tidak dapat disimpan. Periksa izin folder uploads/private.');
        }
        $stored[$field] = $target;
    }

    return [
        'identity_document' => $validated['identity_document']['path'],
        'vehicle_document' => $validated['vehicle_document']['path'],
        '_stored_files' => array_values($stored),
    ];
}

function create_pending_driver_application(PDO $pdo, int $userId, array $vehicle, array $documents): void
{
    $profile = $pdo->prepare(
        "INSERT INTO driver_profiles (user_id, status, identity_document, vehicle_document)
         VALUES (:user, 'pending', :identity, :vehicle_document)"
    );
    $profile->execute([
        'user' => $userId,
        'identity' => $documents['identity_document'],
        'vehicle_document' => $documents['vehicle_document'],
    ]);
    $driverId = (int)$pdo->lastInsertId();

    $vehicleInsert = $pdo->prepare(
        'INSERT INTO vehicles (driver_id, vehicle_type, brand, model, color, plate_number)
         VALUES (:driver, :type, :brand, :model, :color, :plate)'
    );
    $vehicleInsert->execute([
        'driver' => $driverId,
        'type' => $vehicle['vehicle_type'],
        'brand' => $vehicle['brand'],
        'model' => $vehicle['model'],
        'color' => $vehicle['color'],
        'plate' => strtoupper($vehicle['plate_number']),
    ]);

    $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1");
    $notification = $pdo->prepare(
        'INSERT INTO notifications (user_id, type, message)
         VALUES (:user, "driver_application", "Pengajuan pengemudi baru menunggu verifikasi.")'
    );
    foreach ($admins as $admin) {
        $notification->execute(['user' => $admin['id']]);
    }
}
