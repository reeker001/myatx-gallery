<?php
$admin_title = $admin_title ?? 'Overview';
$page_title = $admin_title . ' · Admin';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="admin-shell">
<aside class="admin-sidebar">
    <p class="eyebrow">MyATX control room</p><h2>Administration</h2>
    <nav aria-label="Admin navigation">
        <a href="<?= e(url('admin/')) ?>">Overview</a>
        <a href="<?= e(url('admin/branding.php')) ?>">Branding</a>
        <a href="<?= e(url('admin/themes.php')) ?>">Themes</a>
        <a href="<?= e(url('admin/plugins.php')) ?>">Plugins</a>
        <a href="<?= e(url('admin/users.php')) ?>">Users</a>
        <a href="<?= e(url('admin/images.php')) ?>">Images</a>
    </nav>
</aside><div class="admin-content">
<div class="admin-heading"><div><p class="eyebrow">Admin</p><h1><?= e($admin_title) ?></h1></div><a class="text-link" href="<?= e(url()) ?>">View gallery ↗</a></div>
