<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
$admin = require_login('admin');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $driverId = filter_var($_POST['driver_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = (string)($_POST['decision'] ?? '');
    $reason = trim((string)($_POST['rejection_reason'] ?? ''));
    if (!verify_csrf($_POST['csrf_token'] ?? null)) $errors[] = 'Sesi formulir tidak valid.';
    elseif (!$driverId || !in_array($decision, ['approved', 'rejected'], true)) $errors[] = 'Pilihan verifikasi tidak valid.';
    elseif ($decision === 'rejected' && ($reason === '' || mb_strlen($reason) > 500)) $errors[] = 'Alasan penolakan wajib diisi, maksimal 500 karakter.';
    else {
        try {
            $pdo->beginTransaction();
            $query = $pdo->prepare("SELECT user_id FROM driver_profiles WHERE id=:id AND status='pending' FOR UPDATE");
            $query->execute(['id' => $driverId]);
            $driver = $query->fetch();
            if (!$driver) {
                $pdo->rollBack();
                $errors[] = 'Pengajuan sudah ditinjau atau tidak ditemukan.';
            } else {
                $update = $pdo->prepare(
                    'UPDATE driver_profiles SET status=:status, availability="offline", rejection_reason=:reason,
                     reviewed_by=:admin, reviewed_at=NOW() WHERE id=:id'
                );
                $update->execute(['status' => $decision, 'reason' => $decision === 'rejected' ? $reason : null, 'admin' => $admin['id'], 'id' => $driverId]);
                $notify = $pdo->prepare('INSERT INTO notifications (user_id, type, message) VALUES (:user, "driver_review", :message)');
                $notify->execute(['user' => $driver['user_id'], 'message' => $decision === 'approved' ? 'Pendaftaran pengemudi Anda telah disetujui.' : 'Pendaftaran pengemudi Anda ditolak: ' . $reason]);
                $pdo->commit();
                flash('success', $decision === 'approved' ? 'Pengemudi disetujui.' : 'Pengajuan ditolak.');
                redirect('admin/drivers.php');
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('TeknikRide driver review failed: ' . $exception->getMessage());
            $errors[] = 'Verifikasi belum dapat disimpan.';
        }
    }
}
$query = $pdo->query(
    'SELECT dp.id, dp.status, dp.availability, dp.rejection_reason, dp.identity_document, dp.vehicle_document,
            u.full_name, u.email, u.phone, v.vehicle_type, v.brand, v.model, v.color, v.plate_number
     FROM driver_profiles dp JOIN users u ON u.id=dp.user_id
     LEFT JOIN vehicles v ON v.driver_id=dp.id
     ORDER BY FIELD(dp.status, "pending","rejected","approved"), dp.created_at DESC'
);
$drivers = $query->fetchAll();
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
$activePage = 'admin/drivers.php';
$pageTitle = 'Verifikasi Pengemudi';
require __DIR__ . '/../includes/header.php';
?>
<main class="dashboard-layout"><?php require __DIR__ . '/../includes/sidebar.php'; ?><section class="dashboard-main">
    <div class="page-heading"><div><span class="eyebrow">Administrasi</span><h1>Verifikasi pengemudi</h1><p>Tinjau identitas dan dokumen kendaraan sebelum memberi akses menerima pesanan.</p></div></div>
    <?php foreach ($errors as $error): ?><p class="notice notice-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>
    <?php if (!$drivers): ?><div class="empty-state">Belum ada pengajuan pengemudi.</div><?php else: ?><div class="form-grid"><?php foreach ($drivers as $driver): ?>
    <article class="card"><span class="badge<?= $driver['status'] === 'pending' ? ' badge-warn' : '' ?>"><?= e($driver['status']) ?></span><h2><?= e($driver['full_name']) ?> · <?= e($driver['vehicle_type'] ?? '') ?></h2>
        <p><?= e($driver['email']) ?> · <?= e($driver['phone']) ?><br><?= e($driver['brand'] ?? '') ?> <?= e($driver['model'] ?? '') ?>, <?= e($driver['color'] ?? '') ?> · <?= e($driver['plate_number'] ?? '') ?></p>
        <p><a href="<?= e(app_url('admin/driver_document.php?id=' . (int)$driver['id'] . '&type=identity')) ?>">Unduh dokumen identitas</a> · <a href="<?= e(app_url('admin/driver_document.php?id=' . (int)$driver['id'] . '&type=vehicle')) ?>">Unduh dokumen kendaraan</a></p>
        <?php if ($driver['status'] === 'pending'): ?><form method="post" class="form-grid review-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="driver_id" value="<?= (int)$driver['id'] ?>">
            <div class="field"><label for="reason-<?= (int)$driver['id'] ?>">Alasan jika ditolak</label><input id="reason-<?= (int)$driver['id'] ?>" name="rejection_reason" maxlength="500"></div>
            <div class="inline-actions"><button class="button button-primary" name="decision" value="approved">Setujui</button><button class="button button-outline" name="decision" value="rejected" data-reject-required="reason-<?= (int)$driver['id'] ?>">Tolak</button></div>
        </form><?php elseif ($driver['rejection_reason']): ?><p>Alasan penolakan: <?= e($driver['rejection_reason']) ?></p><?php endif; ?>
    </article><?php endforeach; ?></div><?php endif; ?>
</section></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
