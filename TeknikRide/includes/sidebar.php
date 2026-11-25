<?php
$navItems = $sidebarItems ?? [];
?>
<aside class="sidebar" aria-label="Navigasi dashboard">
    <div class="sidebar-label">Ruang kerja</div>
    <?php foreach ($navItems as $item): ?>
        <a class="sidebar-link<?= ($activePage ?? '') === $item['path'] ? ' is-active' : '' ?>"
           href="<?= e(app_url($item['path'])) ?>"><?= e($item['label']) ?></a>
    <?php endforeach; ?>
</aside>
