<?php
require __DIR__ . '/includes/bootstrap.php'; $current = require_user();
if (is_post()) {
    verify_csrf(); $selected = (string) ($_POST['theme'] ?? 'sand'); if (!array_key_exists($selected, available_themes())) $selected = 'sand';
    if (db_ready()) { $stmt = $db->prepare('UPDATE users SET theme = ? WHERE id = ?'); $stmt->bind_param('si', $selected, $current['id']); $stmt->execute(); }
    $_SESSION['user']['theme'] = $selected; setcookie('gallery_theme', $selected, ['expires' => time() + 31536000, 'path' => '/gallery/', 'samesite' => 'Lax']); flash('success', 'Your theme has been saved.'); redirect('settings.php');
}
$page_title = 'Settings'; require __DIR__ . '/includes/header.php';
?>
<section class="settings-page"><div class="section-heading"><div><p class="eyebrow">Personalize</p><h1>Choose your atmosphere.</h1></div><span>Signed in as <?= e($current['email']) ?></span></div><form method="post"><?= csrf_field() ?><div class="theme-grid">
<?php foreach (available_themes() as $key => $theme_data): $name = $theme_data['name']; $desc = $theme_data['description']; ?>
<label class="theme-card theme-preview-<?= e($key) ?>"><input type="radio" name="theme" value="<?= e($key) ?>" <?= theme() === $key ? 'checked' : '' ?>><span class="theme-swatch"><i></i><i></i><i></i></span><strong><?= e($name) ?></strong><small><?= e($desc) ?></small></label>
<?php endforeach; ?></div><button class="button" type="submit">Save appearance</button></form></section>
<?php run_hook('settings_after_themes', $current); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
