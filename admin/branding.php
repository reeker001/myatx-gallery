<?php
require dirname(__DIR__) . '/includes/bootstrap.php'; require_admin();
$error = '';
if (is_post()) {
    verify_csrf();
    $current_logo = site_setting('logo_image', '');
    if (($_POST['action'] ?? '') === 'remove_logo') {
        if ($current_logo && is_file($config['uploads_dir'] . '/' . $current_logo)) unlink($config['uploads_dir'] . '/' . $current_logo);
        $blank = ''; $key = 'logo_image'; $stmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)'); $stmt->bind_param('ss', $key, $blank); $stmt->execute();
        flash('success', 'Logo image removed. The letter mark is active again.'); redirect('admin/branding.php');
    }
    $values = ['site_name' => trim((string) $_POST['site_name']), 'logo_letter' => strtoupper(substr(trim((string) $_POST['logo_letter']),0,1)), 'footer_text' => trim((string) $_POST['footer_text']), 'curator_note' => trim((string) $_POST['curator_note'])];
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['logo']['error'] !== UPLOAD_ERR_OK) $error = 'The logo could not be uploaded.';
        elseif ($_FILES['logo']['size'] > 2 * 1024 * 1024) $error = 'The logo must be smaller than 2 MB.';
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['logo']['tmp_name']); $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($types[$mime])) $error = 'Use a PNG, JPG, or WebP logo.';
            else {
                if (!is_dir($config['uploads_dir'])) mkdir($config['uploads_dir'], 0755, true);
                $filename = 'brand-' . bin2hex(random_bytes(12)) . '.' . $types[$mime];
                if (!move_uploaded_file($_FILES['logo']['tmp_name'], $config['uploads_dir'] . '/' . $filename)) $error = 'The logo image could not be saved.';
                else { if ($current_logo && is_file($config['uploads_dir'] . '/' . $current_logo)) unlink($config['uploads_dir'] . '/' . $current_logo); $values['logo_image'] = $filename; }
            }
        }
    }
    if (!$error) { foreach ($values as $key => $value) { $stmt=$db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)'); $stmt->bind_param('ss',$key,$value); $stmt->execute(); } flash('success','Branding updated.'); redirect('admin/branding.php'); }
}
$admin_title='Branding'; require __DIR__ . '/_header.php';
?>
<?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
<?php if (site_setting('logo_image','')): ?><form id="remove-logo" method="post" onsubmit="return confirm('Remove the current logo image?')"><?= csrf_field() ?><input type="hidden" name="action" value="remove_logo"></form><?php endif; ?>
<form class="admin-panel admin-form" method="post" enctype="multipart/form-data"><?= csrf_field() ?><label>Gallery name<input name="site_name" required maxlength="80" value="<?= e(site_setting('site_name','MyATX')) ?>"></label><div class="logo-admin-row"><div><label>Logo image<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"><small>PNG, JPG, or WebP · maximum 2 MB. A transparent PNG works best.</small></label><?php if (site_setting('logo_image','')): ?><div class="current-logo"><img src="<?= e(image_src(site_setting('logo_image'))) ?>" alt="Current logo"><span>Current logo</span><button class="danger-link" type="submit" form="remove-logo">Delete logo</button></div><?php endif; ?></div><label>Fallback logo letter<input name="logo_letter" required maxlength="1" value="<?= e(site_setting('logo_letter','M')) ?>"><small>Shown when no image is uploaded.</small></label></div><label class="curator-field"><span>Curator’s note</span><textarea name="curator_note" rows="4" maxlength="240"><?= e(site_setting('curator_note','A collection becomes a story in the space between its images.')) ?></textarea><small>Shown below the collection once it contains at least three photographs. Leave blank to hide it.</small></label><label>Footer message<input name="footer_text" maxlength="160" value="<?= e(site_setting('footer_text','Made for slow looking.')) ?>"></label><button class="button" type="submit">Save branding</button></form>
<?php require __DIR__ . '/_footer.php'; ?>
