<?php
declare(strict_types=1);

$hooks = [];

function e(?string $value): string { return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return '/gallery/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function is_post(): bool { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    if (!isset($_POST['csrf']) || !hash_equals(csrf_token(), (string) $_POST['csrf'])) {
        http_response_code(419); exit('Your session expired. Please go back and try again.');
    }
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_user(): array { if (!user()) redirect('login.php'); return user(); }
function refresh_account_state(): void {
    global $db;
    if (!user() || !($db instanceof mysqli)) return;
    try {
        $id = (int) user()['id']; $stmt = $db->prepare('SELECT role, status, content_hidden FROM users WHERE id = ?'); $stmt->bind_param('i', $id); $stmt->execute(); $state = $stmt->get_result()->fetch_assoc();
        if (!$state || $state['status'] === 'banned') { unset($_SESSION['user']); flash('error', 'This account is not available.'); return; }
        $_SESSION['user'] = array_merge($_SESSION['user'], $state);
    } catch (mysqli_sql_exception $e) {}
}
function require_contributor(): array {
    $account = require_user();
    if (($account['status'] ?? 'active') !== 'active') { flash('error', 'Your account is frozen. Uploading and album changes are unavailable.'); redirect('index.php'); }
    return $account;
}
function is_admin(): bool {
    global $db;
    if (!user()) return false;
    if (!isset($_SESSION['user']['role']) && $db instanceof mysqli) {
        $id = (int) $_SESSION['user']['id'];
        $stmt = $db->prepare('SELECT role FROM users WHERE id = ?'); $stmt->bind_param('i', $id); $stmt->execute();
        $_SESSION['user']['role'] = $stmt->get_result()->fetch_assoc()['role'] ?? 'member';
    }
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}
function require_admin(): array { $account = require_user(); if (!is_admin()) { http_response_code(403); exit('Administrator access required.'); } return $account; }
function flash(string $type, string $message): void { $_SESSION['flash'][] = [$type, $message]; }
function pull_flashes(): array { $items = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $items; }
function add_hook(string $name, callable $callback): void { global $hooks; $hooks[$name][] = $callback; }
function run_hook(string $name, mixed ...$args): void { global $hooks; foreach ($hooks[$name] ?? [] as $callback) $callback(...$args); }
function load_plugins(string $directory): void {
    if (!is_dir($directory)) return;
    global $db;
    foreach (glob($directory . '/*/plugin.php') ?: [] as $plugin) {
        $slug = basename(dirname($plugin)); $enabled = true;
        if ($db instanceof mysqli) {
            try { $stmt = $db->prepare('SELECT enabled FROM plugins WHERE slug = ?'); $stmt->bind_param('s', $slug); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); if ($row) $enabled = (bool) $row['enabled']; }
            catch (mysqli_sql_exception $e) { $enabled = true; }
        }
        if ($enabled) require_once $plugin;
    }
}
function theme(): string {
    $allowed = array_keys(discover_themes());
    $value = user()['theme'] ?? ($_COOKIE['gallery_theme'] ?? 'sand');
    return in_array($value, $allowed, true) ? $value : 'sand';
}
function db_ready(): bool { global $db; return $db instanceof mysqli; }
function image_src(string $filename): string { return url('uploads/' . rawurlencode($filename)); }
function site_setting(string $key, string $default = ''): string {
    global $db; static $cache = [];
    if (array_key_exists($key, $cache)) return $cache[$key];
    if ($db instanceof mysqli) try { $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?'); $stmt->bind_param('s', $key); $stmt->execute(); $row = $stmt->get_result()->fetch_assoc(); if ($row) return $cache[$key] = $row['setting_value']; } catch (mysqli_sql_exception $e) {}
    return $cache[$key] = $default;
}
function discover_themes(): array {
    static $themes;
    if (isset($themes)) return $themes;
    $themes = []; $base = dirname(__DIR__) . '/themes';
    foreach (glob($base . '/*/theme.json') ?: [] as $manifest) {
        $slug = basename(dirname($manifest));
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) continue;
        $data = json_decode((string) file_get_contents($manifest), true);
        if (!is_array($data) || empty($data['name']) || !is_file(dirname($manifest) . '/theme.css')) continue;
        $themes[$slug] = ['name' => (string) $data['name'], 'description' => (string) ($data['description'] ?? ''), 'author' => (string) ($data['author'] ?? 'MyATX'), 'stylesheet' => 'themes/' . $slug . '/theme.css'];
    }
    return $themes;
}
function available_themes(): array {
    $all = discover_themes();
    $enabled = array_filter(explode(',', site_setting('enabled_themes', 'sand,midnight,sage')));
    $available = array_intersect_key($all, array_flip($enabled));
    if (!$available && isset($all['sand'])) $available = ['sand' => $all['sand']];
    return $available;
}
