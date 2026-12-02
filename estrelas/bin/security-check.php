<?php
// Diagnóstico CLI somente leitura; não imprime credenciais ou dados pessoais.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/core.php';
$fail=0; $warn=0;
function check(string $name,bool $ok,bool $warning=false): void { global $fail,$warn; echo ($ok?'PASS':($warning?'WARN':'FAIL'))." $name\n"; if(!$ok) { if($warning) $warn++; else $fail++; } }
check('PHP >= 8.4',version_compare(PHP_VERSION,'8.4','>='));
foreach(['pdo','pdo_mysql','openssl','mbstring'] as $ext) check('Extensao '.$ext,extension_loaded($ext));
$root=dirname(__DIR__); $path=$root.'/app/config.php';
check('Config existe',is_file($path));
if(is_file($path)) check('Config sem acesso grupo/outros',(fileperms($path)&0077)===0);
check('Arquivos internos fora de public',!is_file($root.'/public/app/config.php')&&!is_dir($root.'/public/bin')&&!is_dir($root.'/public/tests'));
try {
 $c=config(); check('HTTPS exigido',($c['https_only']??false)===true); check('Sessao ociosa <= 30 min',(int)($c['session_minutes']??30)>0&&(int)($c['session_minutes']??30)<=30);
 $p=db(); check('Conexao MySQL',$p->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql');
 foreach(['organizations','users','businesses','clients','campaigns','invites','reviews','audit_logs','login_limits','review_observations','review_incidents','review_provenance'] as $table) { try { $p->query('SELECT 1 FROM '.$table.' LIMIT 1'); check('Tabela '.$table,true); } catch(Throwable) {check('Tabela '.$table,false);} }
 $n=(int)$p->query("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1")->fetchColumn(); check('Administrador ativo',$n>0);
 $n=(int)$p->query("SELECT COUNT(*) FROM invites i JOIN clients c ON c.id=i.client_id AND c.org_id=i.org_id JOIN campaigns a ON a.id=i.campaign_id AND a.org_id=i.org_id WHERE i.status='pending' AND (c.consent<>1 OR c.business_id<>a.business_id)")->fetchColumn();check('Fila pendente consistente',$n===0);
 $n=(int)$p->query('SELECT COUNT(*) FROM reviews WHERE rating NOT BETWEEN 1 AND 5')->fetchColumn();check('Notas dentro do intervalo',$n===0);
} catch(Throwable) { check('Leitura de configuracao/banco',false); }
echo "\nFalhas: $fail | Avisos: $warn\n"; echo "Nao testa HTTPS externo, navegador, API Google ou invasao.\n"; exit($fail?1:0);
