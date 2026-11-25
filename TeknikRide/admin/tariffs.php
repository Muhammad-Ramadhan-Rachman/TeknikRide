<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$admin = require_login('admin');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid.';
    foreach (['motor', 'mobil'] as $type) {
        $base = filter_var($_POST[$type . '_base'] ?? null, FILTER_VALIDATE_FLOAT);
        $perKm = filter_var($_POST[$type . '_per_km'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($base === false || $perKm === false || $base < 0 || $perKm < 0 || $base > 10000000 || $perKm > 10000000) {
            $errors[] = 'Tarif harus berupa angka antara 0 hingga 10.000.000.';
        }
    }
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $update = $pdo->prepare('UPDATE tariffs SET base_fare=:base, fare_per_km=:per_km, updated_by=:admin, is_active=1 WHERE vehicle_type=:type');
            foreach (['motor', 'mobil'] as $type) {
                $update->execute([
                    'base' => (float)$_POST[$type . '_base'],
                    'per_km' => (float)$_POST[$type . '_per_km'],
                    'admin' => $admin['id'],
                    'type' => $type,
                ]);
            }
            $pdo->commit();
            flash('success', 'Tarif berhasil diperbarui.');
            redirect('admin/tariffs.php');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('TeknikRide tariff update failed: ' . $exception->getMessage());
            $errors[] = 'Tarif belum dapat disimpan.';
        }
    }
}
$tariffs = $pdo->query('SELECT vehicle_type, base_fare, fare_per_km FROM tariffs ORDER BY vehicle_type')->fetchAll();
$byType = [];
foreach ($tariffs as $tariff) $byType[$tariff['vehicle_type']] = $tariff;
$sidebarItems = [
    ['label' => 'Ringkasan', 'path' => 'admin/dashboard.php'],
    ['label' => 'Pengguna', 'path' => 'admin/users.php'],
    ['label' => 'Verifikasi driver', 'path' => 'admin/drivers.php'],
    ['label' => 'Driver online', 'path' => 'admin/locations.php'],
    ['label' => 'Pesanan', 'path' => 'admin/orders.php'],
    ['label' => 'Tarif', 'path' => 'admin/tariffs.php'],
    ['label' => 'Keluhan', 'path' => 'admin/complaints.php'],
    ['label' => 'Laporan', 'path' => 'admin/reports.php'],
];
$activePage = 'admin/tariffs.php';
$pageTitle = 'Tarif';
$pageCss = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Pengaturan tarif</h1><p>Tarif baru menjadi snapshot pada pesanan berikutnya. Pesanan lama tidak berubah.</p></div></div>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <form class="card form-grid tariff-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach (['motor' => 'Sepeda motor', 'mobil' => 'Mobil'] as $type => $label): ?><fieldset class="tariff-group"><legend><?= e($label) ?></legend><div class="form-row">
            <div class="field"><label for="<?= e($type) ?>_base">Tarif dasar (Rp)</label><input id="<?= e($type) ?>_base" name="<?= e($type) ?>_base" type="number" min="0" max="10000000" step="500" required value="<?= e((string)($byType[$type]['base_fare'] ?? 0)) ?>"></div>
            <div class="field"><label for="<?= e($type) ?>_per_km">Tarif per km (Rp)</label><input id="<?= e($type) ?>_per_km" name="<?= e($type) ?>_per_km" type="number" min="0" max="10000000" step="500" required value="<?= e((string)($byType[$type]['fare_per_km'] ?? 0)) ?>"></div>
        </div></fieldset><?php endforeach; ?>
        <button class="button button-primary" type="submit">Simpan tarif</button>
    </form>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
