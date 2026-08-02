<?php
require __DIR__ . '/includes/bootstrap.php';
$current = require_contributor(); $user_id = (int) $current['id']; $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM albums WHERE id = ? AND user_id = ?'); $stmt->bind_param('ii', $id, $user_id); $stmt->execute(); $album = $stmt->get_result()->fetch_assoc();
if (!$album) { http_response_code(404); exit('Album not found or you do not own it.'); }

if (is_post()) {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'delete_keep') {
        $delete = $db->prepare('DELETE FROM albums WHERE id = ? AND user_id = ?'); $delete->bind_param('ii', $id, $user_id); $delete->execute();
        flash('success', 'Album deleted. Its photographs remain in your gallery.'); redirect('albums.php');
    }
    if (($_POST['action'] ?? '') === 'delete_all') {
        $files = []; $find = $db->prepare('SELECT filename FROM images WHERE album_id = ? AND user_id = ?'); $find->bind_param('ii', $id, $user_id); $find->execute(); foreach ($find->get_result()->fetch_all(MYSQLI_ASSOC) as $row) $files[] = $row['filename'];
        $db->begin_transaction();
        try {
            $delete_images = $db->prepare('DELETE FROM images WHERE album_id = ? AND user_id = ?'); $delete_images->bind_param('ii', $id, $user_id); $delete_images->execute();
            $delete_album = $db->prepare('DELETE FROM albums WHERE id = ? AND user_id = ?'); $delete_album->bind_param('ii', $id, $user_id); $delete_album->execute(); $db->commit();
        } catch (Throwable $e) { $db->rollback(); throw $e; }
        foreach ($files as $filename) { $path = $config['uploads_dir'] . '/' . basename($filename); if (is_file($path)) unlink($path); }
        flash('success', 'Album and all of its photographs were permanently deleted.'); redirect('albums.php');
    }
    if (($_POST['action'] ?? '') === 'privacy') {
        $is_private = isset($_POST['is_private']) ? 1 : 0; $update = $db->prepare('UPDATE albums SET is_private = ? WHERE id = ? AND user_id = ?'); $update->bind_param('iii', $is_private, $id, $user_id); $update->execute();
        flash('success', $is_private ? 'Album is now private.' : 'Album is now public.'); redirect('manage-album.php?id=' . $id);
    }
    $selected = array_values(array_unique(array_map('intval', (array) ($_POST['photos'] ?? []))));
    $clear = $db->prepare('UPDATE images SET album_id = NULL WHERE album_id = ? AND user_id = ?'); $clear->bind_param('ii', $id, $user_id); $clear->execute();
    if ($selected) {
        $photo_id = 0; $stmt = $db->prepare('UPDATE images SET album_id = ? WHERE id = ? AND user_id = ?'); $stmt->bind_param('iii', $id, $photo_id, $user_id);
        foreach ($selected as $photo_id) $stmt->execute();
    }
    flash('success', 'Album photographs updated.'); redirect('album.php?id=' . $id);
}

$stmt = $db->prepare('SELECT images.*, albums.title AS album_title FROM images LEFT JOIN albums ON albums.id = images.album_id WHERE images.user_id = ? ORDER BY images.created_at DESC'); $stmt->bind_param('i', $user_id); $stmt->execute(); $images = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$page_title = 'Manage ' . $album['title']; require __DIR__ . '/includes/header.php';
?>
<section class="manage-album-page"><div class="manage-heading"><div><a class="text-link" href="<?= e(url('album.php?id=' . $id)) ?>">← Back to album</a><p class="eyebrow">Album photographs</p><h1><?= e($album['title']) ?></h1><p>Select photographs to include, then save. A photograph can belong to one album at a time.</p></div><button class="button" type="submit" form="photo-picker">Save album</button></div>
<form class="album-privacy-control" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="privacy"><label class="privacy-option"><input type="checkbox" name="is_private" value="1" <?= $album['is_private'] ? 'checked' : '' ?>><span><strong>Private album</strong><small>Only you can view this album.</small></span></label><button class="button button-small" type="submit">Save privacy</button></form>
<?php if ($images): ?><form id="photo-picker" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="photo-picker-grid"><?php foreach ($images as $image): ?><label class="photo-choice"><input type="checkbox" name="photos[]" value="<?= (int) $image['id'] ?>" <?= (int) $image['album_id'] === $id ? 'checked' : '' ?>><span class="photo-check">✓</span><img src="<?= e(image_src($image['filename'])) ?>" alt=""><span class="photo-choice-info"><strong><?= e($image['title']) ?></strong><?php if ($image['album_title'] && (int) $image['album_id'] !== $id): ?><small>Currently in <?= e($image['album_title']) ?></small><?php else: ?><small><?= (int) $image['album_id'] === $id ? 'In this album' : 'Not in an album' ?></small><?php endif; ?></span></label><?php endforeach; ?></div></form><?php else: ?><div class="empty-state"><h3>You have no uploaded photographs yet.</h3><a class="button" href="<?= e(url('upload.php')) ?>">Upload a photograph</a></div><?php endif; ?></section>
<section class="album-danger-zone"><div><p class="eyebrow">Danger zone</p><h2>Delete this album</h2><p>Choose whether its photographs should remain in your gallery or be permanently removed with the album.</p></div><div class="album-delete-actions"><form method="post" onsubmit="return confirm('Delete this album but keep all of its photographs?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete_keep"><button class="button-secondary-danger" type="submit">Delete album, keep photos</button></form><form method="post" onsubmit="return confirm('Permanently delete this album AND every photograph in it? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete_all"><button class="button-danger" type="submit">Delete album and photos</button></form></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
