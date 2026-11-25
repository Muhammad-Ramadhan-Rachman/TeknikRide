<?php
require_once __DIR__ . '/auth.php';
$pageTitle = $pageTitle ?? APP_NAME;
$activeUser = current_user();
$notice = take_flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#237a57">
    <title><?= e($pageTitle) ?> · TeknikRide</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/teknikride-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/global.css')) ?>">
    <?php if (!empty($pageCss)): ?><link rel="stylesheet" href="<?= e(app_url('assets/css/' . $pageCss)) ?>"><?php endif; ?>
    <?php if (!empty($useMap)): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <?php endif; ?>
</head>
<body data-base="<?= e(BASE_URL) ?>" data-csrf="<?= e(csrf_token()) ?>" data-authenticated="<?= $activeUser ? 'true' : 'false' ?>">
<header class="site-header">
    <a class="brand" href="<?= e(app_url('index.html')) ?>" aria-label="TeknikRide beranda">
        <span class="brand-mark">TR</span><span>Teknik<span class="brand-accent">Ride</span></span>
    </a>
    <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false">☰</button>
    <nav class="top-nav" aria-label="Navigasi utama">
        <?php if ($activeUser): ?>
            <a href="<?= e(app_url(dashboard_path($activeUser))) ?>">Dashboard</a>
            <a href="<?= e(app_url('passenger/history.php')) ?>">Riwayat</a>
            <span class="nav-user"><?= e($activeUser['name']) ?></span>
            <form method="post" action="<?= e(app_url('logout.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button class="button button-outline button-small" type="submit">Keluar</button>
            </form>
        <?php else: ?>
            <a href="<?= e(app_url('index.html')) ?>">Beranda</a>
            <a href="<?= e(app_url('about.html')) ?>">Tentang</a>
            <a href="<?= e(app_url('login.php')) ?>">Masuk</a>
            <a class="button button-primary button-small" href="<?= e(app_url('register.php')) ?>">Daftar</a>
        <?php endif; ?>
    </nav>
</header>
<?php if ($notice): ?>
    <div class="notice notice-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
<?php endif; ?>
<div id="notification-area" class="notification-area" aria-live="polite" aria-label="Notifikasi"></div>
