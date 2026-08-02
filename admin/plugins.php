<?php
require dirname(__DIR__) . '/includes/bootstrap.php'; require_admin();
$pluginFiles=glob(dirname(__DIR__).'/plugins/*/plugin.php')?:[];
if(is_post()){verify_csrf();$slug=basename((string)($_POST['slug']??''));$valid=false;foreach($pluginFiles as $file)if(basename(dirname($file))===$slug)$valid=true;if($valid){$enabled=isset($_POST['enabled'])?1:0;$stmt=$db->prepare('INSERT INTO plugins (slug,enabled) VALUES (?,?) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled)');$stmt->bind_param('si',$slug,$enabled);$stmt->execute();flash('success','Plugin status updated.');}redirect('admin/plugins.php');}
$states=[];$res=$db->query('SELECT slug,enabled FROM plugins');while($row=$res->fetch_assoc())$states[$row['slug']]=(bool)$row['enabled'];$admin_title='Plugins';require __DIR__.'/_header.php';
?>
<div class="admin-list"><?php foreach($pluginFiles as $file):$slug=basename(dirname($file));$source=file_get_contents($file);preg_match('/Plugin Name:\s*(.+)/',$source,$name);preg_match('/Description:\s*(.+)/',$source,$desc);$enabled=$states[$slug]??true;?><article><div><h3><?=e(trim($name[1]??ucwords(str_replace('-',' ',$slug))))?></h3><p><?=e(trim($desc[1]??'Gallery extension'))?></p><code><?=e($slug)?></code></div><form method="post"><?=csrf_field()?><input type="hidden" name="slug" value="<?=e($slug)?>"><label class="switch"><input type="checkbox" name="enabled" <?=$enabled?'checked':''?>><span></span></label><button class="button button-small" type="submit">Save</button></form></article><?php endforeach;?></div>
<?php require __DIR__.'/_footer.php';?>
