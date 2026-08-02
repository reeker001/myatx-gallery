<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) redirect('index.php');
$sent = false;

if (is_post()) {
    verify_csrf(); $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (db_ready() && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $db->query('DELETE FROM password_resets WHERE expires_at < NOW()');
        $stmt = $db->prepare("SELECT id, name, email FROM users WHERE email = ? AND status != 'banned'"); $stmt->bind_param('s', $email); $stmt->execute(); $account = $stmt->get_result()->fetch_assoc();
        if ($account) {
            $check = $db->prepare('SELECT id FROM password_resets WHERE user_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)'); $check->bind_param('i', $account['id']); $check->execute(); $recent = $check->get_result()->fetch_assoc();
            if (!$recent) {
                $delete = $db->prepare('DELETE FROM password_resets WHERE user_id = ?'); $delete->bind_param('i', $account['id']); $delete->execute();
                $token = bin2hex(random_bytes(32)); $hash = hash('sha256', $token); $expires = date('Y-m-d H:i:s', time() + 3600);
                $insert = $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)'); $insert->bind_param('iss', $account['id'], $hash, $expires); $insert->execute();
                $reset_url = rtrim($config['app_url'], '/') . '/reset-password.php?token=' . rawurlencode($token);
                $subject = 'Reset your ' . site_setting('site_name', $config['app_name']) . ' password';
                $message = "Hello {$account['name']},\r\n\r\nWe received a request to reset your password. Use this link within one hour:\r\n\r\n{$reset_url}\r\n\r\nIf you did not request this, you can ignore this email. Your password has not changed.\r\n";
                $from_email = filter_var($config['mail']['from_email'] ?? '', FILTER_VALIDATE_EMAIL) ? $config['mail']['from_email'] : 'no-reply@localhost';
                $from_name = str_replace(["\r", "\n"], '', (string) ($config['mail']['from_name'] ?? $config['app_name']));
                $headers = ['From: ' . $from_name . ' <' . $from_email . '>', 'Content-Type: text/plain; charset=UTF-8'];
                if (!mail($account['email'], $subject, $message, implode("\r\n", $headers))) error_log('Password reset email could not be sent for user ID ' . $account['id']);
            }
        }
    }
    $sent = true;
}
$page_title = 'Forgot password'; require __DIR__ . '/includes/header.php';
?>
<section class="auth-shell"><div class="auth-intro"><p class="eyebrow">Account recovery</p><h1>Find your way<br><em>back in.</em></h1><p>We’ll send a secure, one-time reset link to the email address on your account.</p></div><div><?php if ($sent): ?><div class="panel reset-sent"><span class="empty-symbol">✦</span><h2>Check your email</h2><p>If an eligible account matches that address, a password-reset link is on its way. It expires in one hour.</p><a class="button button-wide" href="<?= e(url('login.php')) ?>">Return to sign in</a></div><?php else: ?><form class="panel" method="post"><?= csrf_field() ?><div class="panel-heading"><h2>Reset password</h2><p>Enter the email address used for your account.</p></div><label>Email address<input type="email" name="email" autocomplete="email" required autofocus></label><button class="button button-wide" type="submit">Email reset link</button><p class="form-foot"><a href="<?= e(url('login.php')) ?>">Return to sign in</a></p></form><?php endif; ?></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
