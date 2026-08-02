<?php
require __DIR__ . '/includes/bootstrap.php'; $current = require_contributor(); $error = '';
$albums = [];
if (db_ready()) { $stmt = $db->prepare('SELECT id, title FROM albums WHERE user_id = ? ORDER BY title'); $stmt->bind_param('i', $current['id']); $stmt->execute(); $albums = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); }
if (is_post()) {
    verify_csrf(); $title = trim((string) ($_POST['title'] ?? '')); $alt = trim((string) ($_POST['alt_text'] ?? '')); $album_id = (int) ($_POST['album_id'] ?? 0);
    if (!db_ready()) $error = 'The database is not ready yet.';
    elseif ($title === '') $error = 'Give your photograph a title.';
    elseif (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) $error = 'Choose an image to upload.';
    elseif ($_FILES['image']['size'] > $config['max_upload_bytes']) $error = 'Images must be smaller than 8 MB.';
    else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']); $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($types[$mime])) $error = 'Use a JPG, PNG, or WebP image.';
        else {
            if (!is_dir($config['uploads_dir'])) mkdir($config['uploads_dir'], 0755, true);
            $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime]; $destination = $config['uploads_dir'] . '/' . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) $error = 'The image could not be saved.';
            else {
                if ($album_id) { $check = $db->prepare('SELECT id FROM albums WHERE id = ? AND user_id = ?'); $check->bind_param('ii', $album_id, $current['id']); $check->execute(); if (!$check->get_result()->fetch_assoc()) $album_id = 0; }
                if ($album_id) { $stmt = $db->prepare('INSERT INTO images (user_id, album_id, title, alt_text, filename) VALUES (?, ?, ?, ?, ?)'); $stmt->bind_param('iisss', $current['id'], $album_id, $title, $alt, $filename); }
                else { $stmt = $db->prepare('INSERT INTO images (user_id, title, alt_text, filename) VALUES (?, ?, ?, ?)'); $stmt->bind_param('isss', $current['id'], $title, $alt, $filename); }
                $stmt->execute();
                run_hook('image_uploaded', $db->insert_id, $current); flash('success', 'Your photograph has been added.'); redirect('index.php');
            }
        }
    }
}
$page_title = 'Add photo'; require __DIR__ . '/includes/header.php';
?>
<section class="form-page"><div><p class="eyebrow">New photograph</p><h1>Add to the<br><em>collection.</em></h1><p>JPG, PNG, or WebP. Up to 8 MB.</p></div><form class="panel" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <label class="dropzone"><input type="file" name="image" accept="image/jpeg,image/png,image/webp" required><span class="drop-icon">＋</span><strong>Choose a photograph</strong><small>or drag it here</small></label>
    <label>Title<input type="text" name="title" maxlength="120" required value="<?= e($_POST['title'] ?? '') ?>"></label>
    <label>Album <small>(optional)</small><select name="album_id"><option value="">No album</option><?php foreach ($albums as $album): ?><option value="<?= (int) $album['id'] ?>" <?= (int) ($_POST['album_id'] ?? 0) === (int) $album['id'] ? 'selected' : '' ?>><?= e($album['title']) ?></option><?php endforeach; ?></select><?php if (!$albums): ?><small><a href="<?= e(url('create-album.php')) ?>">Create your first album</a></small><?php endif; ?></label>
    <label>Image description <small>(helps accessibility)</small><textarea name="alt_text" rows="3" maxlength="255"><?= e($_POST['alt_text'] ?? '') ?></textarea></label>
    <button class="button button-wide" type="submit">Publish photograph</button>
</form></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
