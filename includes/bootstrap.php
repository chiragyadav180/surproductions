<?php

declare(strict_types=1);

const ROOT = __DIR__ . '/..';

$config = require ROOT . '/data/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
    ]);
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = rawurldecode($path);
    return trim($path, '/');
}

function site_config(): array
{
    global $config;
    return $config;
}

function site_origin(): string
{
    return rtrim((string) (site_config()['url'] ?? ''), '/');
}

function absolute_url(string $path = '/'): string
{
    $origin = site_origin();
    if ($origin === '') {
        return $path;
    }
    return $origin . ($path !== '' && $path[0] === '/' ? $path : '/' . $path);
}

function read_json(string $file, array $fallback): array
{
    if (!is_file($file)) {
        return $fallback;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) ? $data : $fallback;
}

function write_json(string $file, array $data): void
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('Could not encode data.');
    }
    $tmp = $file . '.tmp';
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        throw new RuntimeException('Could not write data.');
    }
    if (!rename($tmp, $file)) {
        throw new RuntimeException('Could not save data.');
    }
}

function create_id(): string
{
    return sprintf(
        '%s-%s-%s-%s-%s',
        bin2hex(random_bytes(4)),
        bin2hex(random_bytes(2)),
        bin2hex(random_bytes(2)),
        bin2hex(random_bytes(2)),
        bin2hex(random_bytes(6)),
    );
}

function clip_text(string $value, int $max): string
{
    $clean = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
    if (mb_strlen($clean) <= $max) {
        return $clean;
    }
    return mb_substr($clean, 0, $max);
}

function clip_block(string $value, int $max): string
{
    $clean = trim(str_replace("\r\n", "\n", $value));
    if (mb_strlen($clean) <= $max) {
        return $clean;
    }
    return mb_substr($clean, 0, $max);
}

function slugify(string $value): string
{
    $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    $value = trim($value, '-');
    return substr($value, 0, 80);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok(): bool
{
    $sent = (string) ($_POST['csrf'] ?? '');
    $known = (string) ($_SESSION['csrf'] ?? '');
    return $sent !== '' && $known !== '' && hash_equals($known, $sent);
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

function current_admin(): ?array
{
    $admin = $_SESSION['admin'] ?? null;
    if (!is_array($admin) || empty($admin['email']) || empty($admin['exp']) || $admin['exp'] < time()) {
        return null;
    }
    return $admin;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        redirect('/cms/admin/login');
    }
    return $admin;
}

$settings = read_json(ROOT . '/data/settings.json', []);
if (!empty($settings['contact_email'])) {
    $config['contact_email'] = $settings['contact_email'];
}
if (!empty($settings['social']) && is_array($settings['social'])) {
    $config['social'] = array_merge($config['social'], $settings['social']);
}
