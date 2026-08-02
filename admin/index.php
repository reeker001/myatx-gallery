<?php
require dirname(__DIR__) . '/includes/bootstrap.php'; require_admin();
$stats = ['users' => 0, 'images' => 0, 'plugins' => 0];
foreach (array_keys($stats) as $table) $stats[$table] = (int) $db->query("SELECT COUNT(*) AS total FROM `$table`")->fetch_assoc()['total'];
$admin_title = 'Overview'; require __DIR__ . '/_header.php';
?>
<div class="stat-grid"><article><span>Members</span><strong><?= $stats['users'] ?></strong></article><article><span>Photographs</span><strong><?= $stats['images'] ?></strong></article><article><span>Known plugins</span><strong><?= $stats['plugins'] ?></strong></article></div>
<div class="admin-panel"><h2>Welcome to MyATX</h2><p>Use this space to shape the gallery, manage its community, and keep the collection tidy.</p><div class="quick-links"><a href="<?= e(url('admin/branding.php')) ?>">Update branding <span>→</span></a><a href="<?= e(url('admin/images.php')) ?>">Review images <span>→</span></a><a href="<?= e(url('admin/users.php')) ?>">Manage access <span>→</span></a></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
