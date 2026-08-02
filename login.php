<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('index.php');
$error = '';
if (is_post()) {
    verify_csrf();
    if (!db_ready()) $error = 'The database is not ready yet.';
    else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $stmt = $db->prepare('SELECT id, name, email, password_hash, theme, role, status, content_hidden FROM users WHERE email = ?');
        $stmt->bind_param('s', $email); $stmt->execute(); $account = $stmt->get_result()->fetch_assoc();
        if ($account && password_verify((string) $_POST['password'], $account['password_hash']) && $account['status'] !== 'banned') {
            unset($account['password_hash']); session_regenerate_id(true); $_SESSION['user'] = $account; redirect('index.php');
        }
        $error = 'That email and password do not match.';
    }
}
$page_title = 'Sign in'; require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell"><div class="auth-intro"><p class="eyebrow">Welcome back</p><h1>Your collection<br><em>is waiting.</em></h1><p>Return to the photographs and stories you chose to keep.</p></div><form class="panel" method="post">
    <?= csrf_field() ?><div class="panel-heading"><h2>Sign in</h2><p>Enter your details to continue.</p></div>
    <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <label>Email address<input type="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password <a class="forgot-link" href="<?= e(url('forgot-password.php')) ?>">Forgot password?</a><input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button button-wide" type="submit">Enter gallery</button><p class="form-foot">New here? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</form></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
