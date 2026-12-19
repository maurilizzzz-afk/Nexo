<?php
declare(strict_types=1);
$config = require __DIR__ . '/../config/config.php';
$local = __DIR__ . '/../config/config.local.php';
if (is_file($local)) {
    $config = array_merge($config, require $local);
}
date_default_timezone_set($config['timezone']);
require_once __DIR__ . '/utils/JsonStore.php';
$store = new App\Utils\JsonStore($config['data_dir']);

/**
 * Sessões separadas:
 * - jogador (site público + API de jogo): cookie NEXO_SESSID
 * - admin (painel + API admin_*): cookie NEXOADMIN
 * Assim duas abas no mesmo navegador não se sobrescrevem.
 */
if (!defined('NEXO_SESSION_MODE')) {
    // Na API, escolhe pelo action; nas páginas, define antes do require.
    $actionHint = (string)($_GET['action'] ?? '');
    if ($actionHint !== '' && strpos($actionHint, 'admin_') === 0) {
        define('NEXO_SESSION_MODE', 'admin');
    } else {
        define('NEXO_SESSION_MODE', 'player');
    }
}

$sessionName = (NEXO_SESSION_MODE === 'admin')
    ? (string)($config['session_name_admin'] ?? 'NEXOADMIN')
    : (string)($config['session_name'] ?? 'NEXO_SESSID');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (isset($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > (int)$config['session_idle']) {
    $_SESSION = [];
    session_regenerate_id(true);
}
if (isset($_SESSION['created_at']) && time() - (int)$_SESSION['created_at'] > (int)$config['session_absolute']) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();
$_SESSION['created_at'] = $_SESSION['created_at'] ?? time();

function app_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function app_body(): array
{
    $raw = file_get_contents('php://input');
    if (strlen((string)$raw) > 1048576) {
        app_json(['ok' => false, 'error' => ['message' => 'Requisição muito grande.']], 413);
    }
    $d = json_decode((string)$raw, true);
    return is_array($d) ? $d : $_POST;
}

function app_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function app_require_csrf(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        $oh = parse_url($origin, PHP_URL_HOST);
        $host = preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
        if (!$oh || strcasecmp((string)$oh, $host) !== 0) {
            app_json(['ok' => false, 'error' => ['message' => 'Origem não autorizada.']], 403);
        }
    }
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || !hash_equals(app_csrf(), $token)) {
        app_json(['ok' => false, 'error' => ['message' => 'Token de segurança inválido. Atualize a página.']], 419);
    }
}

function app_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function app_require_user(): array
{
    $u = app_user();
    if (!$u) {
        app_json(['ok' => false, 'error' => ['message' => 'Faça login para continuar.']], 401);
    }
    return $u;
}

function app_require_admin(): array
{
    $u = app_require_user();
    if (($u['role'] ?? '') !== 'admin') {
        app_json(['ok' => false, 'error' => ['message' => 'Acesso restrito ao administrador.']], 403);
    }
    return $u;
}

function app_id(string $prefix): string
{
    return $prefix . '_' . bin2hex(random_bytes(8));
}

function app_clean_user(array $u): array
{
    unset($u['password_hash']);
    return $u;
}

function app_questions($store): array
{
    return $store->read('questions/questions.json', []);
}
