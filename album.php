<?php
require __DIR__ . '/includes/bootstrap.php';
$id = (int) ($_GET['id'] ?? 0); $album = null; $images = [];
if (db_ready() && $id) {
    $stmt = $db->prepare("SELECT albums.*, users.name AS author FROM albums JOIN users ON users.id = albums.user_id WHERE albums.id = ? AND users.status != 'banned' AND users.content_hidden = 0"); $stmt->bind_param('i', $id); $stmt->execute(); $album = $stmt->get_result()->fetch_assoc();
    if ($album) { $stmt = $db->prepare('SELECT * FROM images WHERE album_id = ? ORDER BY created_at DESC'); $stmt->bind_param('i', $id); $stmt->execute(); $images = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); }
}
if ($album && $album['is_private'] && (int) (user()['id'] ?? 0) !== (int) $album['user_id']) $album = null;
if (!$album) { http_response_code(404); $page_title = 'Album not found'; require __DIR__ . '/includes/header.php'; echo '<div class="empty-state standalone-empty"><h3>Album not found.</h3><a class="button" href="' . e(url('albums.php')) . '">Browse albums</a></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$page_title = $album['title']; require __DIR__ . '/includes/header.php';
?>
<section class="album-page"><div class="album-hero"><a class="text-link" href="<?= e(url('albums.php')) ?>">← All albums</a><span><?= $album['is_private'] ? 'Private · ' : '' ?><?= count($images) ?> photographs · by <?= e($album['author']) ?></span><h1><?= e($album['title']) ?></h1><?php if ($album['description']): ?><p><?= nl2br(e($album['description'])) ?></p><?php endif; ?><?php if (user() && (int) user()['id'] === (int) $album['user_id']): ?><div class="album-actions"><a class="button button-small" href="<?= e(url('manage-album.php?id=' . $album['id'])) ?>">Choose uploaded photos</a><a class="text-link" href="<?= e(url('upload.php')) ?>">Upload a new photo</a></div><?php endif; ?></div>
<?php if ($images): ?><div class="masonry"><?php foreach ($images as $image): ?><article class="photo-card"><a href="<?= e(image_src($image['filename'])) ?>" target="_blank"><img src="<?= e(image_src($image['filename'])) ?>" alt="<?= e($image['alt_text'] ?: $image['title']) ?>" loading="lazy"><span class="photo-overlay"><strong><?= e($image['title']) ?></strong></span></a></article><?php endforeach; ?></div><?php else: ?><div class="empty-state"><h3>This album is ready for its first photograph.</h3></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
