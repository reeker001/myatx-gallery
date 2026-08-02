<?php $site_name = site_setting('site_name', $config['app_name']); $page_title = $page_title ?? $site_name; ?>
<!doctype html>
<html lang="en" data-theme="<?= e(theme()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="A quiet home for photographs worth keeping.">
    <title><?= e($page_title) ?> · <?= e($site_name) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:ital,wght@0,600;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
    <?php $theme_data = discover_themes()[theme()] ?? null; if ($theme_data): ?><link rel="stylesheet" href="<?= e(url($theme_data['stylesheet'])) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= e(url('assets/admin.css')) ?>">
</head>
<body>
<header class="site-header">
    <a class="brand" href="<?= e(url()) ?>"><?php $logo_image = site_setting('logo_image', ''); if ($logo_image): ?><span class="brand-logo"><img src="<?= e(image_src($logo_image)) ?>" alt=""></span><?php else: ?><span class="brand-mark"><?= e(site_setting('logo_letter', 'M')) ?></span><?php endif; ?><span><?= e($site_name) ?></span></a>
    <nav aria-label="Main navigation">
        <a href="<?= e(url()) ?>">Browse</a>
        <a href="<?= e(url('albums.php')) ?>">Albums</a>
        <a href="<?= e(url('help.php')) ?>">Help</a>
        <?php if (user()): ?>
            <?php if ((user()['status'] ?? 'active') === 'active'): ?><a href="<?= e(url('upload.php')) ?>">Add photo</a><?php endif; ?>
            <a href="<?= e(url('settings.php')) ?>">Settings</a>
            <?php if (is_admin()): ?><a href="<?= e(url('admin/')) ?>">Admin</a><?php endif; ?>
            <a href="<?= e(url('logout.php')) ?>">Log out</a>
            <span class="nav-avatar" title="<?= e(user()['name']) ?>"><?= e(strtoupper(substr(user()['name'], 0, 1))) ?></span>
        <?php else: ?>
            <a href="<?= e(url('login.php')) ?>">Sign in</a>
            <?php if (site_setting('registration_enabled', '1') === '1'): ?><a class="button button-small" href="<?= e(url('register.php')) ?>">Join <?= e($site_name) ?></a><?php endif; ?>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php foreach (pull_flashes() as [$type, $message]): ?>
    <div class="flash flash-<?= e($type) ?>" role="status"><?= e($message) ?></div>
<?php endforeach; ?>
<?php if (!db_ready()): ?>
    <div class="flash flash-error">Database connection unavailable. Import <strong>database.sql</strong> in phpMyAdmin, then refresh.</div>
<?php endif; ?>
