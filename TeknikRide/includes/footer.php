<footer class="site-footer">
    <span>© <?= date('Y') ?> TeknikRide · Mobilitas Fakultas Teknik</span>
    <a href="<?= e(app_url('about.html')) ?>">Tentang layanan</a>
</footer>
<?php if (!empty($useMap)): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?= e(app_url('assets/js/map.js')) ?>?v=<?= (int)filemtime(__DIR__ . '/../assets/js/map.js') ?>" defer></script>
<?php endif; ?>
<script src="<?= e(app_url('assets/js/main.js')) ?>?v=<?= (int)filemtime(__DIR__ . '/../assets/js/main.js') ?>" defer></script>
<?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $script): ?><script src="<?= e(app_url('assets/js/' . $script)) ?>?v=<?= (int)filemtime(__DIR__ . '/../assets/js/' . $script) ?>" defer></script><?php endforeach; ?>
<?php else: ?>
    <?php if (!empty($pageJs)): ?><script src="<?= e(app_url('assets/js/' . $pageJs)) ?>?v=<?= (int)filemtime(__DIR__ . '/../assets/js/' . $pageJs) ?>" defer></script><?php endif; ?>
    <?php if (!empty($extraPageJs)): ?><script src="<?= e(app_url('assets/js/' . $extraPageJs)) ?>?v=<?= (int)filemtime(__DIR__ . '/../assets/js/' . $extraPageJs) ?>" defer></script><?php endif; ?>
<?php endif; ?>
</body>
</html>
