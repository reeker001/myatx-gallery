<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('index.php');
$token = (string) ($_POST['token'] ?? $_GET['token'] ?? ''); $error = '';
$valid_format = (bool) preg_match('/^[a-f0-9]{64}$/', $token); $reset = null;
if ($valid_format && db_ready()) {
    $hash = hash('sha256', $token); $stmt = $db->prepare("SELECT password_resets.user_id FROM password_resets JOIN users ON users.id = password_resets.user_id WHERE token_hash = ? AND expires_at > NOW() AND users.status != 'banned'"); $stmt->bind_param('s', $hash); $stmt->execute(); $reset = $stmt->get_result()->fetch_assoc();
}
if (is_post() && $reset) {
    verify_csrf(); $password = (string) ($_POST['password'] ?? ''); $confirmation = (string) ($_POST['password_confirmation'] ?? '');
    if (strlen($password) < 8) $error = 'Use at least 8 characters for your new password.';
    elseif ($password !== $confirmation) $error = 'The two passwords do not match.';
    else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT); $user_id = (int) $reset['user_id']; $db->begin_transaction();
        try { $update = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?'); $update->bind_param('si', $password_hash, $user_id); $update->execute(); $delete = $db->prepare('DELETE FROM password_resets WHERE user_id = ?'); $delete->bind_param('i', $user_id); $delete->execute(); $db->commit(); }
        catch (Throwable $e) { $db->rollback(); throw $e; }
        flash('success', 'Your password has been changed. You can sign in now.'); redirect('login.php');
    }
}
$page_title = 'Choose new password'; require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell"><div class="auth-intro"><p class="eyebrow">Account recovery</p><h1>Choose a new<br><em>password.</em></h1><p>Use a password that is difficult to guess and unique to this gallery.</p></div><?php if (!$reset): ?><div class="panel reset-sent"><h2>Link unavailable</h2><p>This password-reset link is invalid or has expired. Request a new link to continue.</p><a class="button button-wide" href="<?= e(url('forgot-password.php')) ?>">Request another link</a></div><?php else: ?><form class="panel" method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><div class="panel-heading"><h2>New password</h2><p>The reset link can only be used once.</p></div><?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?><label>New password<input type="password" name="password" autocomplete="new-password" minlength="8" required><small>At least 8 characters</small></label><label>Confirm new password<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required></label><button class="button button-wide" type="submit">Save new password</button></form><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
