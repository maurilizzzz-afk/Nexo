<?php
declare(strict_types=1);

// Sessão exclusiva do painel — não mistura com a aba do jogador
if (!defined('NEXO_SESSION_MODE')) {
    define('NEXO_SESSION_MODE', 'admin');
}
require_once __DIR__ . '/../src/bootstrap.php';

function admin_redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function admin_require_login(): array
{
    $u = app_user();
    if (!$u || ($u['role'] ?? '') !== 'admin') {
        admin_redirect('login.php');
    }
    return $u;
}

function admin_h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
