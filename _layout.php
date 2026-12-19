<?php
/** @var string $pageTitle */
/** @var string $active */
/** @var array $adminUser */
if (!isset($pageTitle)) $pageTitle = 'Admin';
if (!isset($active)) $active = 'dashboard';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= admin_h($pageTitle) ?> · Nexo Admin</title>
<link rel="icon" href="../public/favicon.ico" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="../public/images/favicon-32.png">
<link rel="apple-touch-icon" sizes="180x180" href="../public/images/favicon-180.png">

<link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <a class="brand" href="index.php"><span class="mark">N</span><span>NEXO<small>Admin</small></span></a>
    <nav>
      <a class="<?= $active==='dashboard'?'active':'' ?>" href="index.php">Dashboard</a>
      <a class="<?= $active==='questions'?'active':'' ?>" href="questions.php">Questões</a>
      <a class="<?= $active==='new'?'active':'' ?>" href="question-form.php">Nova questão</a>
    </nav>
    <div class="side-foot">
      <div class="who"><b><?= admin_h($adminUser['username'] ?? 'admin') ?></b><small>Administrador</small></div>
      <a class="btn ghost" href="logout.php">Sair</a>
    </div>
  </aside>
  <main class="content">
    <header class="top">
      <div>
        <span class="eyebrow">PAINEL ADMINISTRATIVO</span>
        <h1><?= admin_h($pageTitle) ?></h1>
      </div>
      <button class="menu-btn" id="menuBtn" type="button" aria-label="Menu">☰</button>
    </header>
    <div id="flash" class="flash hidden"></div>
