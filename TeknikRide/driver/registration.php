<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$user = require_login('passenger');
$profileQuery = $pdo->prepare(
    'SELECT dp.status, dp.rejection_reason, v.vehicle_type, v.brand, v.model, v.color, v.plate_number
     FROM driver_profiles dp LEFT JOIN vehicles v ON v.driver_id = dp.id
     WHERE dp.user_id = :user_id LIMIT 1'
);
$profileQuery->execute(['user_id' => $user['id']]);
$profile = $profileQuery->fetch();
$errors = [];
$vehicle = ['vehicle_type' => 'motor', 'brand' => '', 'model' => '', 'color' => '', 'plate_number' => ''];
if ($profile) {
    foreach ($vehicle as $key => $_) {
        if (isset($profile[$key])) $vehicle[$key] = $profile[$key];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$profile || $profile['status'] === 'rejected')) {
    foreach ($vehicle as $key => $_) $vehicle[$key] = trim((string)($_POST[$key] ?? ''));
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid.';
    if (!in_array($vehicle['vehicle_type'], ['motor', 'mobil'], true)) $errors[] = 'Jenis kendaraan tidak valid.';
    foreach (['brand' => ['Merek', 80], 'model' => ['Model', 80], 'color' => ['Warna', 50], 'plate_number' => ['Nomor polisi', 20]] as $key => [$label, $maximum]) {
        if ($vehicle[$key] === '' || mb_strlen($vehicle[$key]) > $maximum) $errors[] = $label . ' wajib diisi (maksimal ' . $maximum . ' karakter).';
    }
    $documents = [];
    $mimeExtensions = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    foreach (['identity_document' => 'Dokumen identitas', 'vehicle_document' => 'Dokumen kendaraan'] as $key => $label) {
        $file = $_FILES[$key] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 4 * 1024 * 1024) {
            $errors[] = $label . ' wajib diunggah, maksimal 4 MB.';
            continue;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($mimeExtensions[$mime])) {
            $errors[] = $label . ' hanya dapat berupa PDF, JPEG, atau PNG.';
            continue;
        }
        $documents[$key] = [
            'temp' => $file['tmp_name'],
            'name' => 'private/' . bin2hex(random_bytes(20)) . '.' . $mimeExtensions[$mime],
        ];
    }
    if (!$errors && count($documents) === 2) {
        $moved = [];
        try {
            $targetDirectory = __DIR__ . '/../uploads/private';
            foreach ($documents as $document) {
                if (!move_uploaded_file($document['temp'], $targetDirectory . '/' . basename($document['name']))) {
                    throw new RuntimeException('Dokumen tidak dapat disimpan.');
                }
                $moved[] = $targetDirectory . '/' . basename($document['name']);
            }
            $pdo->beginTransaction();
            $existing = $pdo->prepare('SELECT id FROM driver_profiles WHERE user_id = :user_id FOR UPDATE');
            $existing->execute(['user_id' => $user['id']]);
            $existingProfile = $existing->fetch();
            if ($existingProfile) {
                $profileId = (int)$existingProfile['id'];
                $update = $pdo->prepare(
                    "UPDATE driver_profiles SET status = 'pending', availability = 'offline',
                     identity_document = :identity, vehicle_document = :vehicle, rejection_reason = NULL,
                     reviewed_by = NULL, reviewed_at = NULL WHERE id = :id"
                );
                $update->execute(['identity' => $documents['identity_document']['name'], 'vehicle' => $documents['vehicle_document']['name'], 'id' => $profileId]);
                $vehicleUpdate = $pdo->prepare(
                    'UPDATE vehicles SET vehicle_type=:type, brand=:brand, model=:model, color=:color, plate_number=:plate WHERE driver_id=:driver'
                );
                $vehicleUpdate->execute(['type' => $vehicle['vehicle_type'], 'brand' => $vehicle['brand'], 'model' => $vehicle['model'], 'color' => $vehicle['color'], 'plate' => strtoupper($vehicle['plate_number']), 'driver' => $profileId]);
            } else {
                $insert = $pdo->prepare(
                    "INSERT INTO driver_profiles (user_id, status, identity_document, vehicle_document)
                     VALUES (:user_id, 'pending', :identity, :vehicle)"
                );
                $insert->execute(['user_id' => $user['id'], 'identity' => $documents['identity_document']['name'], 'vehicle' => $documents['vehicle_document']['name']]);
                $profileId = (int)$pdo->lastInsertId();
                $vehicleInsert = $pdo->prepare(
                    'INSERT INTO vehicles (driver_id, vehicle_type, brand, model, color, plate_number)
                     VALUES (:driver, :type, :brand, :model, :color, :plate)'
                );
                $vehicleInsert->execute(['driver' => $profileId, 'type' => $vehicle['vehicle_type'], 'brand' => $vehicle['brand'], 'model' => $vehicle['model'], 'color' => $vehicle['color'], 'plate' => strtoupper($vehicle['plate_number'])]);
            }
            $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1");
            $notify = $pdo->prepare('INSERT INTO notifications (user_id, type, message) VALUES (:user_id, "driver_application", :message)');
            foreach ($admins as $admin) $notify->execute(['user_id' => $admin['id'], 'message' => 'Pengajuan pengemudi baru menunggu verifikasi.']);
            $pdo->commit();
            flash('success', 'Pengajuan pengemudi berhasil dikirim dan menunggu verifikasi admin.');
            redirect('driver/registration.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            foreach ($moved as $path) if (is_file($path)) unlink($path);
            error_log('TeknikRide driver application failed: ' . $exception->getMessage());
            $errors[] = 'Pengajuan belum dapat disimpan. Periksa nomor polisi dan coba kembali.';
        }
    }
}
$sidebarItems = [
    ['label' => 'Dashboard', 'path' => 'passenger/dashboard.php'],
    ['label' => 'Ajukan jadi pengemudi', 'path' => 'driver/registration.php'],
    ['label' => 'Riwayat', 'path' => 'passenger/history.php'],
    ['label' => 'Keluhan', 'path' => 'passenger/complaints.php'],
];
$activePage = 'driver/registration.php';
$pageTitle = 'Pendaftaran Pengemudi';
$pageCss = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Pengemudi</span><h1>Pengajuan pengemudi</h1><p>Akun penumpang Anda tetap dapat digunakan; peran pengemudi diaktifkan setelah diverifikasi admin.</p></div></div>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <?php if ($profile && $profile['status'] !== 'rejected'): ?>
        <article class="card"><span class="badge<?= $profile['status'] === 'pending' ? ' badge-warn' : '' ?>"><?= e(ucfirst($profile['status'])) ?></span><h2>Status pengajuan: <?= e(ucfirst($profile['status'])) ?></h2>
        <?php if ($profile['status'] === 'approved'): ?><p>Pengajuan disetujui. Buka dashboard pengemudi untuk mengatur ketersediaan.</p><a class="button button-primary" href="<?= e(app_url('driver/dashboard.php')) ?>">Dashboard pengemudi</a><?php else: ?><p>Admin sedang memeriksa data dan dokumen Anda.</p><?php endif; ?></article>
    <?php else: ?>
        <?php if ($profile && $profile['rejection_reason']): ?><p class="notice notice-error">Alasan penolakan: <?= e($profile['rejection_reason']) ?></p><?php endif; ?>
        <form class="card form-grid" method="post" enctype="multipart/form-data" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-row"><div class="field"><label for="vehicle_type">Jenis kendaraan</label><select id="vehicle_type" name="vehicle_type"><option value="motor"<?= $vehicle['vehicle_type'] === 'motor' ? ' selected' : '' ?>>Sepeda motor</option><option value="mobil"<?= $vehicle['vehicle_type'] === 'mobil' ? ' selected' : '' ?>>Mobil</option></select></div>
            <div class="field"><label for="brand">Merek</label><input id="brand" name="brand" required maxlength="80" value="<?= e($vehicle['brand']) ?>"></div></div>
            <div class="form-row"><div class="field"><label for="model">Model</label><input id="model" name="model" required maxlength="80" value="<?= e($vehicle['model']) ?>"></div><div class="field"><label for="color">Warna</label><input id="color" name="color" required maxlength="80" value="<?= e($vehicle['color']) ?>"></div></div>
            <div class="field"><label for="plate_number">Nomor polisi</label><input id="plate_number" name="plate_number" required maxlength="20" value="<?= e($vehicle['plate_number']) ?>"></div>
            <div class="form-row"><div class="field"><label for="identity_document">Dokumen identitas (PDF/JPEG/PNG, maks. 4 MB)</label><input id="identity_document" name="identity_document" type="file" accept=".pdf,.jpg,.jpeg,.png" required></div><div class="field"><label for="vehicle_document">Dokumen kendaraan (PDF/JPEG/PNG, maks. 4 MB)</label><input id="vehicle_document" name="vehicle_document" type="file" accept=".pdf,.jpg,.jpeg,.png" required></div></div>
            <button class="button button-primary" type="submit">Kirim untuk verifikasi</button>
        </form>
    <?php endif; ?>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
