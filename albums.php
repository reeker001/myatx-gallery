<?php
require __DIR__ . '/includes/bootstrap.php';
$page_title = 'Albums'; $albums = [];
if (db_ready()) {
    $viewer_id = (int) (user()['id'] ?? 0);
    $sql = 'SELECT albums.*, users.name AS author, COUNT(images.id) AS photo_count,
            (SELECT filename FROM images cover WHERE cover.album_id = albums.id ORDER BY cover.created_at DESC LIMIT 1) AS cover
            FROM albums JOIN users ON users.id = albums.user_id LEFT JOIN images ON images.album_id = albums.id
            WHERE users.status != \'banned\' AND users.content_hidden = 0 AND (albums.is_private = 0 OR albums.user_id = ?) GROUP BY albums.id ORDER BY albums.created_at DESC';
    $stmt = $db->prepare($sql); $stmt->bind_param('i', $viewer_id); $stmt->execute(); $albums = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
require __DIR__ . '/includes/header.php';
?>
<section class="collection-page"><div class="collection-heading"><div><p class="eyebrow">Curated collections</p><h1>Albums</h1><p>Photographs gathered around places, days, and ideas.</p></div><?php if (user() && (user()['status'] ?? 'active') === 'active'): ?><a class="button" href="<?= e(url('create-album.php')) ?>">Create album</a><?php endif; ?></div>
<?php if ($albums): ?><div class="album-grid"><?php foreach ($albums as $album): ?><article class="album-card"><a href="<?= e(url('album.php?id=' . $album['id'])) ?>"><div class="album-cover"><?php if ($album['cover']): ?><img src="<?= e(image_src($album['cover'])) ?>" alt=""><?php else: ?><span>✦</span><?php endif; ?><?php if ($album['is_private']): ?><span class="private-badge">Private</span><?php endif; ?></div><div class="album-info"><span><?= (int) $album['photo_count'] ?> photographs</span><h2><?= e($album['title']) ?></h2><p><?= e($album['description']) ?></p><small>by <?= e($album['author']) ?></small></div></a></article><?php endforeach; ?></div><?php else: ?><div class="empty-state"><span class="empty-symbol">✦</span><h3>No albums yet.</h3><p>Create a collection to bring related photographs together.</p><?php if (user()): ?><a class="button" href="<?= e(url('create-album.php')) ?>">Create the first album</a><?php endif; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
