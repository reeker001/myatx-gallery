<?php
require __DIR__ . '/includes/bootstrap.php';
$page_title = 'Discover';
$images = [];
if (db_ready()) {
    $result = $db->query("SELECT images.*, users.name AS author FROM images JOIN users ON users.id = images.user_id LEFT JOIN albums ON albums.id = images.album_id WHERE users.status != 'banned' AND users.content_hidden = 0 AND (images.album_id IS NULL OR albums.is_private = 0) ORDER BY images.created_at DESC");
    $images = $result->fetch_all(MYSQLI_ASSOC);
}
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Keep the moments <em>that keep you.</em></h1>
    <p class="hero-copy">A considered home for photographs, observations, and the beautiful in-between.</p>
    <?php if (user()): ?><a class="text-link" href="<?= e(url('upload.php')) ?>">Share a photograph <span>↗</span></a><?php endif; ?>
</section>
<section class="gallery-section">
    <div class="section-heading"><h2>Recent light</h2><span><?= count($images) ?> photographs</span></div>
    <?php if ($images): ?>
        <div class="masonry">
        <?php foreach ($images as $index => $image): ?>
            <article class="photo-card">
                <a href="<?= e(image_src($image['filename'])) ?>" target="_blank">
                    <img src="<?= e(image_src($image['filename'])) ?>" alt="<?= e($image['alt_text'] ?: $image['title']) ?>" loading="lazy">
                    <span class="photo-overlay"><strong><?= e($image['title']) ?></strong><small>by <?= e($image['author']) ?></small></span>
                </a>
            </article>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-symbol">✦</span><h3>The first frame is waiting.</h3><p>Start the collection with a photograph you want to remember.</p><?php if (user()): ?><a class="button" href="<?= e(url('upload.php')) ?>">Add the first photo</a><?php else: ?><a class="button" href="<?= e(url('register.php')) ?>">Create an account</a><?php endif; ?></div>
    <?php endif; ?>
</section>
<?php run_hook('home_after_gallery', $images); ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
