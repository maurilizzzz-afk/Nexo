<?php
declare(strict_types=1);
require_once __DIR__ . '/_auth.php';

if (app_user() && (app_user()['role'] ?? '') === 'admin') {
    admin_redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!$token || !hash_equals(app_csrf(), $token)) {
        $error = 'Token de segurança inválido. Atualize a página.';
    } else {
        $login = strtolower(trim((string)($_POST['login'] ?? '')));
        $pass = (string)($_POST['password'] ?? '');
        $key = 'admin_login_' . hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown', (string)($config['app_secret'] ?? 'nexo-local-secret'));
        $_SESSION[$key] = $_SESSION[$key] ?? ['n' => 0, 'at' => time()];
        if ($_SESSION[$key]['n'] >= 6 && time() - $_SESSION[$key]['at'] < 900) {
            $error = 'Muitas tentativas. Aguarde 15 minutos.';
        } else {
            $found = null;
            foreach ($store->read('users/users.json', []) as $u) {
                if (strtolower($u['email'] ?? '') === $login || strtolower($u['username'] ?? '') === $login) {
                    $found = $u;
                    break;
                }
            }
            if (!$found || ($found['role'] ?? '') !== 'admin' || !password_verify($pass, $found['password_hash'] ?? '')) {
                $_SESSION[$key]['n'] = (int)$_SESSION[$key]['n'] + 1;
                $_SESSION[$key]['at'] = time();
                $error = 'Credenciais inválidas ou sem permissão administrativa.';
            } else {
                $_SESSION[$key] = ['n' => 0, 'at' => time()];
                session_regenerate_id(true);
                $_SESSION['user'] = app_clean_user($found);
                $_SESSION['created_at'] = time();
                admin_redirect('index.php');
            }
        }
    }
}
$csrf = app_csrf();
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · Nexo</title>
<link rel="icon" href="../public/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="../public/images/favicon-32.png">
<link rel="stylesheet" href="css/admin.css">
</head>
<body class="login-body">
<main class="login-card">
  <div class="login-brand"><span class="mark">N</span><div><b>NEXO</b><small>Painel administrativo</small></div></div>
  <h1>Acesso restrito</h1>
  <p class="muted">Somente administradores autorizados.</p>
  <?php if ($error): ?><div class="alert error"><?= admin_h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= admin_h($csrf) ?>">
    <label>Usuário ou e-mail<input name="login" required maxlength="150" autocomplete="username"></label>
    <label>Senha<input type="password" name="password" required maxlength="200" autocomplete="current-password"></label>
    <button class="btn primary" type="submit">Entrar</button>
  </form>
  <p class="tiny muted">Este painel não possui cadastro público.</p>
</main>
</body>
</html>
