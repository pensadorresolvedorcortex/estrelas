<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../app/core.php'; require __DIR__.'/../app/schema.php';
if(($argv[1]??'')==='migrate'){ migrate(db()); echo "Schema OK\n"; exit; }
if(($argv[1]??'')!=='create-org'){ echo "php bin/setup.php migrate\nphp bin/setup.php create-org\n"; exit(1); }
function ask(string $label): string { echo $label; return trim((string)fgets(STDIN)); }
$name=cut(ask('Organização: '),180); $person=cut(ask('Administrador: '),180); $email=strtolower(ask('E-mail: '));
if(!$name||!$person||!email_valid($email)) exit("Dados inválidos\n");
if(!function_exists('exec')) exit("Terminal precisa permitir exec para ocultar senha.\n");
exec('stty -echo 2>/dev/null',$out,$rc); if($rc!==0) exit("Use terminal interativo.\n");
try { $pass=ask('Senha (14 a 72 bytes): '); } finally { exec('stty echo'); echo "\n"; }
$hash=hash_password($pass); $p=db(); $p->beginTransaction(); try { q('INSERT INTO organizations(name) VALUES(?)',[$name]); $org=(int)$p->lastInsertId(); q('INSERT INTO users(org_id,name,email,password_hash,role) VALUES(?,?,?,?,?)',[$org,$person,$email,$hash,'admin']); $p->commit(); echo "Organização criada.\n"; } catch(Throwable $e){$p->rollBack(); throw $e;}
