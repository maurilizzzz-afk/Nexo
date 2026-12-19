<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Execute somente pelo terminal.\n"); }
require_once __DIR__ . '/bootstrap.php';
$users=$store->read('users/users.json',[]);foreach($users as $u)if(($u['role']??'')==='admin'){fwrite(STDERR,"Já existe um administrador.\n");exit(1);}
$username=trim((string)($argv[1]??''));$email=strtolower(trim((string)($argv[2]??'')));$password=(string)($argv[3]??'');
if(strlen($username)<3||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12){fwrite(STDERR,"Uso: php src/create_admin.php usuario email senha-com-12-ou-mais-caracteres\n");exit(1);}
$users[]=['id'=>app_id('usr'),'username'=>$username,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>'admin','xp'=>0,'level'=>1,'created_at'=>date('c'),'stats'=>['games'=>0,'correct'=>0,'answered'=>0,'points'=>0],'achievements'=>[]];$store->write('users/users.json',$users);echo "Administrador criado. Apague ou mantenha este script inacessível pela web (ele já bloqueia execução HTTP).\n";
