<?php
require __DIR__ . '/includes/bootstrap.php'; $current = require_contributor(); $error = '';
if (is_post()) {
    verify_csrf(); $title = trim((string) ($_POST['title'] ?? '')); $description = trim((string) ($_POST['description'] ?? '')); $is_private = isset($_POST['is_private']) ? 1 : 0;
    if (!db_ready()) $error = 'The database is not ready yet.';
    elseif ($title === '') $error = 'Give your album a title.';
    else { $stmt = $db->prepare('INSERT INTO albums (user_id, title, description, is_private) VALUES (?, ?, ?, ?)'); $stmt->bind_param('issi', $current['id'], $title, $description, $is_private); $stmt->execute(); flash('success', 'Your album has been created.'); redirect('album.php?id=' . $db->insert_id); }
}
$page_title = 'Create album'; require __DIR__ . '/includes/header.php';
?>
<section class="form-page"><div><p class="eyebrow">New collection</p><h1>Create an<br><em>album.</em></h1><p>Bring photographs together around a trip, subject, season, or story.</p></div><form class="panel" method="post"><?= csrf_field() ?><?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?><label>Album title<input type="text" name="title" maxlength="120" required value="<?= e($_POST['title'] ?? '') ?>"></label><label>Description<textarea name="description" rows="5" maxlength="1000" placeholder="Tell visitors what connects this collection."><?= e($_POST['description'] ?? '') ?></textarea></label><label class="privacy-option"><input type="checkbox" name="is_private" value="1" <?= isset($_POST['is_private']) ? 'checked' : '' ?>><span><strong>Make this album private</strong><small>Only you will be able to view it.</small></span></label><button class="button button-wide" type="submit">Create album</button></form></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
