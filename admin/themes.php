<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$error = '';
$themes = discover_themes();

if (is_post()) {
    verify_csrf();

    if (($_POST['action'] ?? '') === 'upload_zip') {
        $slug = strtolower(trim((string) ($_POST['zip_slug'] ?? '')));
        $theme_dir = dirname(__DIR__) . '/themes/' . $slug;

        if (!class_exists('ZipArchive')) $error = 'ZIP support is disabled in XAMPP. Enable extension=zip in php.ini and restart Apache.';
        elseif (!preg_match('/^[a-z0-9-]{2,40}$/', $slug)) $error = 'The folder name may contain lowercase letters, numbers, and hyphens.';
        elseif (is_dir($theme_dir)) $error = 'A theme with that folder name is already installed.';
        elseif (!isset($_FILES['theme_zip']) || $_FILES['theme_zip']['error'] !== UPLOAD_ERR_OK) $error = 'Choose a ZIP theme package.';
        elseif ($_FILES['theme_zip']['size'] > 5 * 1024 * 1024) $error = 'The ZIP package must be smaller than 5 MB.';
        elseif (strtolower(pathinfo($_FILES['theme_zip']['name'], PATHINFO_EXTENSION)) !== 'zip') $error = 'The theme package must use the .zip extension.';
        else {
            $zip = new ZipArchive();
            if ($zip->open($_FILES['theme_zip']['tmp_name']) !== true) $error = 'The ZIP package could not be opened.';
            else {
                $files = []; $total_size = 0; $allowed_image_types = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'avif'];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = str_replace('\\', '/', $zip->getNameIndex($i));
                    if ($entry === '' || str_ends_with($entry, '/')) continue;
                    $safe = $entry === 'theme.json' || $entry === 'theme.css' || (str_starts_with($entry, 'images/') && in_array(strtolower(pathinfo($entry, PATHINFO_EXTENSION)), $allowed_image_types, true));
                    if (!$safe || str_contains($entry, '../') || str_starts_with($entry, '/')) { $error = 'The package contains an unsupported or unsafe file: ' . $entry; break; }
                    $stat = $zip->statIndex($i); $total_size += (int) ($stat['size'] ?? 0);
                    if ($total_size > 20 * 1024 * 1024) { $error = 'The unpacked theme is larger than 20 MB.'; break; }
                    $files[$entry] = $i;
                }
                if (!$error && (!isset($files['theme.json']) || !isset($files['theme.css']))) $error = 'The ZIP must contain theme.json and theme.css at its top level.';
                if (!$error) {
                    $manifest_raw = $zip->getFromIndex($files['theme.json']); $manifest = json_decode((string) $manifest_raw, true);
                    if (!is_array($manifest) || empty($manifest['name'])) $error = 'The theme.json file must contain a theme name.';
                }
                if (!$error) {
                    mkdir($theme_dir . '/images', 0755, true);
                    foreach ($files as $entry => $index) {
                        $destination = $theme_dir . '/' . $entry; $parent = dirname($destination);
                        if (!is_dir($parent)) mkdir($parent, 0755, true);
                        if (file_put_contents($destination, $zip->getFromIndex($index)) === false) { $error = 'A theme file could not be saved.'; break; }
                    }
                }
                $zip->close();
                if (!$error) { flash('success', (string) $manifest['name'] . ' was installed from ZIP. Enable it below when you are ready.'); redirect('admin/themes.php'); }
            }
        }
    } elseif (($_POST['action'] ?? '') === 'upload') {
        $name = trim((string) ($_POST['theme_name'] ?? ''));
        $slug = strtolower(trim((string) ($_POST['theme_slug'] ?? '')));
        $description = trim((string) ($_POST['theme_description'] ?? ''));
        $author = trim((string) ($_POST['theme_author'] ?? '')) ?: 'MyATX';
        $theme_dir = dirname(__DIR__) . '/themes/' . $slug;

        if ($name === '') $error = 'Enter a name for the theme.';
        elseif (!preg_match('/^[a-z0-9-]{2,40}$/', $slug)) $error = 'The folder name may contain lowercase letters, numbers, and hyphens.';
        elseif (is_dir($theme_dir)) $error = 'A theme with that folder name is already installed.';
        elseif (!isset($_FILES['theme_css']) || $_FILES['theme_css']['error'] !== UPLOAD_ERR_OK) $error = 'Choose a theme CSS file.';
        elseif ($_FILES['theme_css']['size'] > 5 * 1024 * 1024) $error = 'The CSS file must be smaller than 5 MB.';
        elseif (strtolower(pathinfo($_FILES['theme_css']['name'], PATHINFO_EXTENSION)) !== 'css') $error = 'The theme file must use the .css extension.';
        else {
            $css = file_get_contents($_FILES['theme_css']['tmp_name']);
            if ($css === false || trim($css) === '') $error = 'The uploaded CSS file is empty.';
            elseif (stripos($css, '</style') !== false || stripos($css, '<script') !== false) $error = 'The CSS file contains unsupported markup.';
            else {
                mkdir($theme_dir . '/images', 0755, true);
                $manifest = json_encode(['name' => $name, 'description' => $description, 'author' => $author], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                $css_saved = file_put_contents($theme_dir . '/theme.css', $css) !== false;
                $manifest_saved = file_put_contents($theme_dir . '/theme.json', $manifest . PHP_EOL) !== false;
                if (!$css_saved || !$manifest_saved) $error = 'The theme files could not be saved.';
                else { flash('success', $name . ' was installed. Enable it below when you are ready.'); redirect('admin/themes.php'); }
            }
        }
    } else {
        $enabled = array_values(array_intersect(array_keys($themes), (array) ($_POST['themes'] ?? [])));
        if (!$enabled && isset($themes['sand'])) $enabled = ['sand'];
        $value = implode(',', $enabled);
        $stmt = $db->prepare("INSERT INTO settings (setting_key,setting_value) VALUES ('enabled_themes',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $stmt->bind_param('s', $value); $stmt->execute();
        flash('success', 'Theme availability updated.'); redirect('admin/themes.php');
    }
}

$themes = discover_themes();
$active = available_themes();
$admin_title = 'Themes';
require __DIR__ . '/_header.php';
?>
<?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>

<form class="admin-panel theme-upload-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload_zip">
    <div class="panel-title"><div><h2>Upload a ZIP theme</h2><p>Install a complete theme package, including its optional images.</p></div><span>ZIP · max 5 MB</span></div>
    <?php if (!class_exists('ZipArchive')): ?><p class="zip-warning">ZIP extraction is currently disabled in XAMPP. In <code>C:\xampp\php\php.ini</code>, change <code>;extension=zip</code> to <code>extension=zip</code>, then restart Apache.</p><?php endif; ?>
    <div class="theme-upload-grid zip-upload-grid">
        <label>Folder name<input name="zip_slug" maxlength="40" pattern="[a-z0-9-]+" required placeholder="ocean-blue"><small>Lowercase letters, numbers, and hyphens.</small></label>
        <label>Theme ZIP file<input type="file" name="theme_zip" accept="application/zip,.zip" required><small>Must contain theme.json and theme.css at the top level.</small></label>
    </div>
    <button class="button" type="submit" <?= !class_exists('ZipArchive') ? 'disabled' : '' ?>>Install ZIP theme</button>
</form>

<form class="admin-panel theme-upload-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <div class="panel-title"><div><h2>Upload a theme</h2><p>Add its details and select a CSS theme file. An images folder will be created with it.</p></div><span>CSS · max 5 MB</span></div>
    <div class="theme-upload-grid">
        <label>Theme name<input name="theme_name" maxlength="80" required placeholder="Ocean Blue" value="<?= e($_POST['theme_name'] ?? '') ?>"></label>
        <label>Folder name<input name="theme_slug" maxlength="40" pattern="[a-z0-9-]+" required placeholder="ocean-blue" value="<?= e($_POST['theme_slug'] ?? '') ?>"><small>Lowercase letters, numbers, and hyphens.</small></label>
        <label>Description<input name="theme_description" maxlength="140" placeholder="A calm blue gallery palette" value="<?= e($_POST['theme_description'] ?? '') ?>"></label>
        <label>Author<input name="theme_author" maxlength="80" placeholder="Your name" value="<?= e($_POST['theme_author'] ?? '') ?>"></label>
    </div>
    <label class="theme-file">Theme CSS file<input type="file" name="theme_css" accept="text/css,.css" required><small>Define the standard MyATX color variables and any optional style overrides.</small></label>
    <button class="button" type="submit">Install theme</button>
</form>

<form class="admin-panel" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="availability">
    <p>Installed themes are discovered automatically. Choose which ones members can use.</p>
    <div class="admin-check-list"><?php foreach ($themes as $key => $theme_data): ?><label><input type="checkbox" name="themes[]" value="<?= e($key) ?>" <?= isset($active[$key]) ? 'checked' : '' ?>><span><strong><?= e($theme_data['name']) ?></strong><small><?= e($theme_data['description']) ?> · by <?= e($theme_data['author']) ?></small></span></label><?php endforeach; ?></div>
    <button class="button" type="submit">Save themes</button>
</form>

<div class="theme-help sample-theme-download"><div><h2>Building a theme</h2><p>Download the fully annotated starter, edit its labeled colors, rename its folder value, and upload it again as your own theme!</p></div><a class="button" href="<?= e(url('downloads/sample-theme.zip')) ?>" download>Download sample theme</a></div>
<?php require __DIR__ . '/_footer.php'; ?>
