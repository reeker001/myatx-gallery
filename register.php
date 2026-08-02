<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('index.php');
$registration_open = site_setting('registration_enabled', '1') === '1';
$error = '';
if (is_post()) {
    verify_csrf(); $name = trim((string) ($_POST['name'] ?? '')); $email = strtolower(trim((string) ($_POST['email'] ?? ''))); $password = (string) ($_POST['password'] ?? '');
    if (!$registration_open) $error = 'New account registration is currently closed.';
    elseif (!db_ready()) $error = 'The database is not ready yet.';
    elseif (mb_strlen($name) < 2) $error = 'Please enter your name.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email.';
    elseif (strlen($password) < 8) $error = 'Use at least 8 characters for your password.';
    else try {
        $hash = password_hash($password, PASSWORD_DEFAULT); $role = ((int) $db->query('SELECT COUNT(*) AS total FROM users')->fetch_assoc()['total'] === 0) ? 'admin' : 'member';
        $stmt = $db->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $name, $email, $hash, $role); $stmt->execute();
        session_regenerate_id(true); $_SESSION['user'] = ['id' => $db->insert_id, 'name' => $name, 'email' => $email, 'theme' => 'sand', 'role' => $role, 'status' => 'active', 'content_hidden' => 0]; redirect('index.php');
    } catch (mysqli_sql_exception $e) { $error = $e->getCode() === 1062 ? 'An account with that email already exists.' : 'Could not create your account.'; }
}
$page_title = 'Join'; require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell"><div class="auth-intro"><p class="eyebrow">Your private archive</p><h1>Give your images<br><em>room to breathe.</em></h1><p>Thoughtful presentation, personal themes, and no distracting feed.</p></div><?php if ($registration_open): ?><form class="panel" method="post">
    <?= csrf_field() ?><div class="panel-heading"><h2>Create account</h2><p>Begin your collection in a minute.</p></div>
    <?php if ($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?>
    <label>Your name<input type="text" name="name" autocomplete="name" required value="<?= e($_POST['name'] ?? '') ?>"></label>
    <label>Email address<input type="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" required><small>At least 8 characters</small></label>
    <button class="button button-wide" type="submit">Create my gallery</button><p class="form-foot">Already a member? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
</form><?php else: ?><div class="panel closed-panel"><span class="empty-symbol">✦</span><h2>Registration is closed</h2><p>The gallery is not accepting new members right now. If you already have an account, you can still sign in.</p><a class="button button-wide" href="<?= e(url('login.php')) ?>">Sign in</a></div><?php endif; ?></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
