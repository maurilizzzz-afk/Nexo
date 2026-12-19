<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = app_body();

$AREAS = ['Tecnologia', 'Conhecimentos gerais', 'Matemática', 'Saúde e bem-estar'];
$DIFFS = ['facil', 'medio', 'dificil'];
$PROFILES = ['enem', 'concursos', 'conhecimento_avancado'];
$MODES = ['roguelike', 'investigation', 'escape-room'];
$STATUSES = ['draft', 'pending', 'approved', 'published', 'rejected'];

function safe_substr(string $s, int $start, int $len): string {
    if (function_exists('mb_substr')) {
        return (string) mb_substr($s, $start, $len, 'UTF-8');
    }
    return substr($s, $start, $len);
}
function safe_strlen(string $s): int {
    if (function_exists('mb_strlen')) return (int)mb_strlen($s, 'UTF-8');
    return strlen($s);
}

function normalize_question(array $q, ?array $existing = null, ?array $author = null): array {
    global $AREAS, $DIFFS, $PROFILES, $MODES, $STATUSES;
    $id = trim((string)($q['id'] ?? ($existing['id'] ?? '')));
    if ($id === '') $id = app_id('q');

    $options = $q['options'] ?? ($existing['options'] ?? []);
    if (!is_array($options)) $options = [];
    $cleanOpts = [];
    foreach (['A', 'B', 'C', 'D'] as $k) {
        $v = trim((string)($options[$k] ?? ''));
        if ($v !== '') $cleanOpts[$k] = safe_substr($v, 0, 500);
    }

    $status = (string)($q['status'] ?? ($existing['status'] ?? 'draft'));
    if (!in_array($status, $STATUSES, true)) $status = 'draft';
    // Compat: if client sends published boolean explicitly, honor it
    if (array_key_exists('published', $q) && !array_key_exists('status', $q)) {
        $status = !empty($q['published']) ? 'published' : 'draft';
    }
    $published = ($status === 'published');

    $modes = $q['modes'] ?? ($existing['modes'] ?? $MODES);
    if (!is_array($modes)) $modes = $MODES;
    $modes = array_values(array_intersect($MODES, array_map('strval', $modes)));
    if (!$modes) $modes = ['roguelike'];

    $area = trim((string)($q['area'] ?? ($existing['area'] ?? 'Tecnologia')));
    if (!in_array($area, $AREAS, true)) $area = 'Tecnologia';
    $diff = strtolower(trim((string)($q['difficulty'] ?? ($existing['difficulty'] ?? 'facil'))));
    if (!in_array($diff, $DIFFS, true)) $diff = 'facil';
    $profile = strtolower(trim((string)($q['exam_profile'] ?? ($existing['exam_profile'] ?? 'conhecimento_avancado'))));
    if (!in_array($profile, $PROFILES, true)) $profile = 'conhecimento_avancado';

    $prompt = trim((string)($q['prompt'] ?? ($existing['prompt'] ?? '')));
    $title = trim((string)($q['title'] ?? ($existing['title'] ?? '')));
    if ($title === '' && $prompt !== '') $title = safe_substr($prompt, 0, 80);

    $now = date('c');
    $out = [
        'id' => $id,
        'title' => safe_substr($title, 0, 120),
        'area' => $area,
        'category' => safe_substr(trim((string)($q['category'] ?? ($existing['category'] ?? ''))), 0, 80),
        'subcategory' => safe_substr(trim((string)($q['subcategory'] ?? ($existing['subcategory'] ?? ''))), 0, 80),
        'difficulty' => $diff,
        'exam_profile' => $profile,
        'prompt' => safe_substr($prompt, 0, 2000),
        'options' => $cleanOpts,
        'answer' => strtoupper(trim((string)($q['answer'] ?? ($existing['answer'] ?? '')))),
        'explanation' => safe_substr(trim((string)($q['explanation'] ?? ($existing['explanation'] ?? ''))), 0, 4000),
        'source' => safe_substr(trim((string)($q['source'] ?? ($existing['source'] ?? ''))), 0, 300),
        'modes' => $modes,
        'status' => $status,
        'published' => $published,
        'created_at' => $existing['created_at'] ?? $now,
        'updated_at' => $now,
        'author' => $existing['author'] ?? ($author['username'] ?? 'admin'),
        'history' => $existing['history'] ?? [],
    ];
    return $out;
}

function question_is_playable(array $q): bool {
    if (($q['status'] ?? '') !== 'published' && empty($q['published'])) return false;
    if (trim((string)($q['prompt'] ?? '')) === '') return false;
    if (trim((string)($q['explanation'] ?? '')) === '') return false;
    if (empty($q['answer'])) return false;
    $opts = array_filter($q['options'] ?? []);
    return count($opts) >= 2;
}

try {
if ($action === 'init' && $method === 'GET') {
    $playable = array_values(array_filter(app_questions($store), 'question_is_playable'));
    app_json(['ok'=>true,'csrf'=>app_csrf(),'user'=>app_user() ? app_clean_user(app_user()) : null,'questions'=>$playable]);
}

if ($action === 'register' && $method === 'POST') {
    app_require_csrf();
    $name = trim((string)($body['name'] ?? ''));
    $email = strtolower(trim((string)($body['email'] ?? '')));
    $pass = (string)($body['password'] ?? '');
    if (!preg_match('/^[\pL\pN _.-]{2,30}$/u', $name)) app_json(['ok'=>false,'error'=>['message'=>'Nome de usuário inválido (2 a 30 caracteres).']], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) app_json(['ok'=>false,'error'=>['message'=>'E-mail inválido.']], 422);
    if (strlen($pass) < 10 || strlen($pass) > 200) app_json(['ok'=>false,'error'=>['message'=>'A senha precisa ter pelo menos 10 caracteres.']], 422);
    $u = ['id'=>app_id('usr'),'username'=>$name,'email'=>$email,'password_hash'=>password_hash($pass, PASSWORD_DEFAULT),'role'=>'player','xp'=>0,'level'=>1,'created_at'=>date('c'),'stats'=>['games'=>0,'correct'=>0,'answered'=>0,'points'=>0],'achievements'=>[]];
    $store->update('users/users.json', function ($users) use ($email, $name, $u) {
        foreach ($users as $existing) {
            if (strtolower($existing['email']) === $email || strtolower($existing['username']) === strtolower($name)) {
                throw new DomainException('ACCOUNT_EXISTS');
            }
        }
        $users[] = $u;
        return $users;
    }, []);
    session_regenerate_id(true);
    $_SESSION['user'] = app_clean_user($u);
    $_SESSION['created_at'] = time();
    app_json(['ok'=>true,'user'=>app_clean_user($u)]);
}

if ($action === 'login' && $method === 'POST') {
    app_require_csrf();
    $login = strtolower(trim((string)($body['login'] ?? '')));
    $pass = (string)($body['password'] ?? '');
    $key = 'login_' . hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown', (string)($config['app_secret'] ?? 'nexo-local-secret'));
    $_SESSION[$key] = $_SESSION[$key] ?? ['n'=>0,'at'=>time()];
    if ($_SESSION[$key]['n'] >= 8 && time() - $_SESSION[$key]['at'] < 900) {
        app_json(['ok'=>false,'error'=>['message'=>'Muitas tentativas. Aguarde 15 minutos.']], 429);
    }
    $found = null;
    foreach ($store->read('users/users.json', []) as $u) {
        if (strtolower($u['email']) === $login || strtolower($u['username']) === $login) { $found = $u; break; }
    }
    if (!$found || !password_verify($pass, $found['password_hash'] ?? '')) {
        $_SESSION[$key]['n'] = (int)$_SESSION[$key]['n'] + 1;
        $_SESSION[$key]['at'] = time();
        app_json(['ok'=>false,'error'=>['message'=>'Credenciais inválidas.']], 401);
    }
    $_SESSION[$key] = ['n'=>0,'at'=>time()];
    session_regenerate_id(true);
    $_SESSION['user'] = app_clean_user($found);
    $_SESSION['created_at'] = time();
    app_json(['ok'=>true,'user'=>app_clean_user($found)]);
}

if ($action === 'logout' && $method === 'POST') {
    app_require_csrf();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
    app_json(['ok'=>true]);
}

if ($action === 'profile' && $method === 'GET') {
    $u = app_require_user();
    app_json(['ok'=>true,'user'=>app_clean_user($u)]);
}

if ($action === 'play' && $method === 'POST') {
    app_require_csrf();
    $u = app_user();
    $qid = (string)($body['question_id'] ?? '');
    $answer = strtoupper(trim((string)($body['answer'] ?? '')));
    $mode = (string)($body['mode'] ?? 'roguelike');
    $practice = !empty($body['practice']);
    $qs = app_questions($store);
    $q = null;
    foreach ($qs as $item) if (($item['id'] ?? '') === $qid) { $q = $item; break; }
    if (!$q || !question_is_playable($q)) app_json(['ok'=>false,'error'=>['message'=>'Questão indisponível.']], 404);
    $correct = ($answer !== '' && $answer === strtoupper((string)$q['answer']));
    $points = $practice ? 0 : ($correct ? (['facil'=>10,'medio'=>15,'dificil'=>25][$q['difficulty'] ?? 'facil'] ?? 10) : 0);
    $xp = $practice ? 0 : ($correct ? (['facil'=>5,'medio'=>8,'dificil'=>12][$q['difficulty'] ?? 'facil'] ?? 5) : 1);
    if ($u && !$practice) {
        $store->update('users/users.json', function ($users) use ($u, $correct, $points, $xp) {
            foreach ($users as &$x) {
                if ($x['id'] === $u['id']) {
                    $x['stats']['answered'] = ($x['stats']['answered'] ?? 0) + 1;
                    $x['stats']['correct'] = ($x['stats']['correct'] ?? 0) + ($correct ? 1 : 0);
                    $x['stats']['points'] = ($x['stats']['points'] ?? 0) + $points;
                    $x['stats']['games'] = ($x['stats']['games'] ?? 0) + 1;
                    $x['xp'] = ($x['xp'] ?? 0) + $xp;
                    $x['level'] = 1 + intdiv((int)$x['xp'], 100);
                    $_SESSION['user'] = app_clean_user($x);
                    break;
                }
            }
            unset($x);
            return $users;
        }, []);
    }
    $store->update('learning/attempts.json', function ($attempts) use ($u, $qid, $answer, $correct, $mode, $practice, $points) {
        $attempts[] = [
            'id' => app_id('att'),
            'user_id' => $u['id'] ?? null,
            'question_id' => $qid,
            'answer' => $answer,
            'correct' => $correct,
            'mode' => $mode,
            'practice' => $practice,
            'points' => $points,
            'at' => date('c'),
        ];
        return $attempts;
    }, []);
    if ($correct && !$practice) {
        $store->update('learning/library.json', function ($lib) use ($u, $q) {
            $entry = [
                'question_id' => $q['id'],
                'area' => $q['area'] ?? '',
                'prompt' => $q['prompt'] ?? '',
                'explanation' => $q['explanation'] ?? '',
                'source' => $q['source'] ?? '',
                'at' => date('c'),
            ];
            if ($u) {
                $lib[$u['id']] = $lib[$u['id']] ?? [];
                $exists = false;
                foreach ($lib[$u['id']] as $e) if (($e['question_id'] ?? '') === $q['id']) { $exists = true; break; }
                if (!$exists) $lib[$u['id']][] = $entry;
            }
            return $lib;
        }, []);
    }
    app_json([
        'ok' => true,
        'correct' => $correct,
        'explanation' => $q['explanation'] ?? '',
        'points' => $points,
        'xp' => $xp,
        'user' => app_user() ? app_clean_user(app_user()) : null,
    ]);
}

if ($action === 'dashboard' && $method === 'GET') {
    $u = app_require_user();
    $attempts = array_values(array_filter($store->read('learning/attempts.json', []), function ($a) use ($u) {
        return ($a['user_id'] ?? '') === $u['id'];
    }));
    $library = $store->read('learning/library.json', []);
    $mine = $library[$u['id']] ?? [];
    app_json(['ok'=>true,'user'=>app_clean_user($u),'attempts'=>$attempts,'library'=>$mine]);
}

if ($action === 'ranking' && $method === 'GET') {
    $users = $store->read('users/users.json', []);
    usort($users, function ($a, $b) { return ($b['stats']['points'] ?? 0) <=> ($a['stats']['points'] ?? 0); });
    $out = [];
    foreach (array_slice($users, 0, 50) as $i => $x) {
        if (($x['role'] ?? '') === 'admin') continue;
        $out[] = ['position'=>count($out)+1,'username'=>$x['username'],'points'=>$x['stats']['points']??0,'level'=>$x['level']??1];
    }
    app_json(['ok'=>true,'ranking'=>$out]);
}

/* ========== ADMIN ========== */
if ($action === 'admin_stats' && $method === 'GET') {
    app_require_admin();
    $users = $store->read('users/users.json', []);
    $qs = app_questions($store);
    $attempts = $store->read('learning/attempts.json', []);
    $byArea = [];
    $byDiff = [];
    $byStatus = [];
    foreach ($qs as $q) {
        $a = $q['area'] ?? 'Outros';
        $d = $q['difficulty'] ?? 'facil';
        $s = $q['status'] ?? (empty($q['published']) ? 'draft' : 'published');
        $byArea[$a] = ($byArea[$a] ?? 0) + 1;
        $byDiff[$d] = ($byDiff[$d] ?? 0) + 1;
        $byStatus[$s] = ($byStatus[$s] ?? 0) + 1;
    }
    app_json(['ok'=>true,'stats'=>[
        'users' => count(array_filter($users, function ($u) { return ($u['role'] ?? '') !== 'admin'; })),
        'admins' => count(array_filter($users, function ($u) { return ($u['role'] ?? '') === 'admin'; })),
        'questions' => count($qs),
        'published' => $byStatus['published'] ?? 0,
        'pending' => ($byStatus['pending'] ?? 0) + ($byStatus['draft'] ?? 0),
        'approved' => $byStatus['approved'] ?? 0,
        'rejected' => $byStatus['rejected'] ?? 0,
        'matches' => count($attempts),
        'by_area' => $byArea,
        'by_difficulty' => $byDiff,
        'by_status' => $byStatus,
    ]]);
}

if ($action === 'admin_questions' && $method === 'GET') {
    app_require_admin();
    $qs = app_questions($store);
    $status = $_GET['status'] ?? '';
    $area = $_GET['area'] ?? '';
    $diff = $_GET['difficulty'] ?? '';
    $mode = $_GET['mode'] ?? '';
    $qsearch = strtolower(trim((string)($_GET['q'] ?? '')));
    $filtered = array_values(array_filter($qs, function ($item) use ($status, $area, $diff, $mode, $qsearch) {
        $st = $item['status'] ?? (empty($item['published']) ? 'draft' : 'published');
        if ($status !== '' && $st !== $status) return false;
        if ($area !== '' && ($item['area'] ?? '') !== $area) return false;
        if ($diff !== '' && ($item['difficulty'] ?? '') !== $diff) return false;
        if ($mode !== '' && !in_array($mode, $item['modes'] ?? ['roguelike','investigation','escape-room'], true)) return false;
        if ($qsearch !== '') {
            $hay = strtolower(($item['title'] ?? '') . ' ' . ($item['prompt'] ?? '') . ' ' . ($item['category'] ?? ''));
            if (strpos($hay, $qsearch) === false) return false;
        }
        return true;
    }));
    app_json(['ok'=>true,'questions'=>$filtered,'total'=>count($qs)]);
}

if ($action === 'admin_question_get' && $method === 'GET') {
    app_require_admin();
    $id = (string)($_GET['id'] ?? '');
    foreach (app_questions($store) as $q) {
        if (($q['id'] ?? '') === $id) app_json(['ok'=>true,'question'=>$q]);
    }
    app_json(['ok'=>false,'error'=>['message'=>'Questão não encontrada.']], 404);
}

if ($action === 'admin_question_save' && $method === 'POST') {
    app_require_admin();
    app_require_csrf();
    $admin = app_user();
    $incoming = $body['question'] ?? [];
    if (!is_array($incoming)) app_json(['ok'=>false,'error'=>['message'=>'Dados inválidos.']], 422);

    $existing = null;
    $all = app_questions($store);
    if (!empty($incoming['id'])) {
        foreach ($all as $item) {
            if ($item['id'] === $incoming['id']) { $existing = $item; break; }
        }
    }
    $q = normalize_question($incoming, $existing, $admin);

    if ($q['prompt'] === '' || $q['explanation'] === '' || $q['answer'] === '' || count($q['options']) < 2) {
        app_json(['ok'=>false,'error'=>['message'=>'Enunciado, ao menos duas alternativas, resposta e explicação são obrigatórios.']], 422);
    }
    if (!isset($q['options'][$q['answer']])) {
        app_json(['ok'=>false,'error'=>['message'=>'A resposta correta deve ser uma das alternativas preenchidas.']], 422);
    }

    $actionLabel = $existing ? 'edit' : 'create';
    $q['history'][] = [
        'action' => $actionLabel,
        'by' => $admin['username'] ?? 'admin',
        'at' => date('c'),
        'status' => $q['status'],
    ];

    $store->update('questions/questions.json', function ($items) use ($q) {
        $found = false;
        foreach ($items as &$item) {
            if ($item['id'] === $q['id']) { $item = $q; $found = true; break; }
        }
        unset($item);
        if (!$found) $items[] = $q;
        return $items;
    }, []);

    // audit log (best-effort)
    try {
        $store->update('statistics/events.json', function ($events) use ($admin, $q, $actionLabel) {
            $events[] = [
                'id' => app_id('evt'),
                'type' => 'admin_question_' . $actionLabel,
                'actor' => $admin['username'] ?? 'admin',
                'question_id' => $q['id'],
                'status' => $q['status'],
                'at' => date('c'),
            ];
            return array_slice($events, -500);
        }, []);
    } catch (Throwable $e) { /* ignore */ }

    app_json(['ok'=>true,'question'=>$q]);
}

if ($action === 'admin_question_status' && $method === 'POST') {
    app_require_admin();
    app_require_csrf();
    $admin = app_user();
    $id = (string)($body['id'] ?? '');
    $status = (string)($body['status'] ?? '');
    if (!in_array($status, $STATUSES, true)) app_json(['ok'=>false,'error'=>['message'=>'Status inválido.']], 422);
    $updated = null;
    $store->update('questions/questions.json', function ($items) use ($id, $status, $admin, &$updated) {
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $id) {
                $item['status'] = $status;
                $item['published'] = ($status === 'published');
                $item['updated_at'] = date('c');
                $item['history'] = $item['history'] ?? [];
                $item['history'][] = ['action'=>'status','by'=>$admin['username']??'admin','at'=>date('c'),'status'=>$status];
                $updated = $item;
                break;
            }
        }
        unset($item);
        return $items;
    }, []);
    if (!$updated) app_json(['ok'=>false,'error'=>['message'=>'Questão não encontrada.']], 404);
    app_json(['ok'=>true,'question'=>$updated]);
}

if ($action === 'admin_question_delete' && $method === 'POST') {
    app_require_admin();
    app_require_csrf();
    $admin = app_user();
    $id = (string)($body['id'] ?? '');
    if ($id === '') app_json(['ok'=>false,'error'=>['message'=>'ID obrigatório.']], 422);
    $store->update('questions/questions.json', function ($items) use ($id) {
        return array_values(array_filter($items, function ($q) use ($id) { return ($q['id'] ?? '') !== $id; }));
    }, []);
    try {
        $store->update('statistics/events.json', function ($events) use ($admin, $id) {
            $events[] = ['id'=>app_id('evt'),'type'=>'admin_question_delete','actor'=>$admin['username']??'admin','question_id'=>$id,'at'=>date('c')];
            return array_slice($events, -500);
        }, []);
    } catch (Throwable $e) { /* ignore */ }
    app_json(['ok'=>true]);
}

if ($action === 'admin_question_duplicate' && $method === 'POST') {
    app_require_admin();
    app_require_csrf();
    $admin = app_user();
    $id = (string)($body['id'] ?? '');
    $src = null;
    foreach (app_questions($store) as $q) if (($q['id'] ?? '') === $id) { $src = $q; break; }
    if (!$src) app_json(['ok'=>false,'error'=>['message'=>'Questão não encontrada.']], 404);
    $copy = $src;
    $copy['id'] = app_id('q');
    $copy['title'] = safe_substr(($src['title'] ?? 'Questão') . ' (cópia)', 0, 120);
    $copy['status'] = 'draft';
    $copy['published'] = false;
    $copy['created_at'] = date('c');
    $copy['updated_at'] = date('c');
    $copy['author'] = $admin['username'] ?? 'admin';
    $copy['history'] = [['action'=>'duplicate','by'=>$admin['username']??'admin','at'=>date('c'),'from'=>$id]];
    $store->update('questions/questions.json', function ($items) use ($copy) {
        $items[] = $copy;
        return $items;
    }, []);
    app_json(['ok'=>true,'question'=>$copy]);
}

app_json(['ok'=>false,'error'=>['message'=>'Endpoint não encontrado.']], 404);
} catch (DomainException $e) {
    if ($e->getMessage() === 'ACCOUNT_EXISTS') app_json(['ok'=>false,'error'=>['message'=>'Não foi possível criar a conta com esses dados.']], 409);
    throw $e;
} catch (Throwable $e) {
    error_log('[NEXO] ' . $e->getMessage());
    app_json(['ok'=>false,'error'=>['message'=>'Erro interno. Consulte os logs do servidor.']], 500);
}
