<?php
declare(strict_types=1);
return [
    'app_name' => 'Nexo — Aprenda Jogando',
    'timezone' => 'America/Sao_Paulo',
    'session_name' => 'NEXO_SESSID',
    'session_name_admin' => 'NEXOADMIN',
    'session_idle' => 1800,
    'session_absolute' => 43200,
    'max_body' => 1048576,
    'data_dir' => dirname(__DIR__) . '/database/json',
    'backup_dir' => dirname(__DIR__) . '/database/backups',
    'score_multipliers' => ['facil' => 1, 'medio' => 1.5, 'dificil' => 2],
];
