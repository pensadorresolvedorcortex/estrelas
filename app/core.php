<?php
declare(strict_types=1);
function config(): array { static $c; if(!$c){ $path=__DIR__.'/config.php'; if(!is_file($path)) throw new RuntimeException('Configure app/config.php.'); $c=require $path; } return $c; }
function db(): PDO { static $p; if(!$p){ $c=config(); $p=new PDO($c['dsn'],$c['db_user']??null,$c['db_password']??null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); if($p->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') $p->setAttribute(PDO::ATTR_EMULATE_PREPARES,false); else $p->exec('PRAGMA foreign_keys=ON'); } return $p; }
function q(string $sql,array $args=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($args); return $s; }
function e(mixed $v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function now(): string { return gmdate('Y-m-d H:i:s'); }
function cut(string $v,int $n): string { return trim($v)===''?'':(strlen($v)>$n?throw new DomainException('Campo muito longo.'):trim($v)); }
function field(string $name,int $n=255): string { $v=$_POST[$name]??''; if(!is_string($v)) throw new DomainException('Campo inválido.'); return cut($v,$n); }
function required(string $name,int $n=255): string { $v=field($name,$n); if($v==='') throw new DomainException('Preencha os campos obrigatórios.'); return $v; }
function password_ok(string $p): bool { return strlen($p)>=14 && strlen($p)<=72; }
function hash_password(string $p): string { if(!password_ok($p)) throw new DomainException('Senha: 14 a 72 bytes.'); return password_hash($p,defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_DEFAULT); }
function csp_nonce(): string { static $n; return $n ??= base64_encode(random_bytes(16)); }
function review_url(string $url): bool {
    if(!filter_var($url,FILTER_VALIDATE_URL)) return false;
    $p=parse_url($url);
    $host=strtolower($p['host']??'');
    $ok=['g.page','maps.google.com','maps.google.com.br','www.google.com','www.google.com.br','google.com.br','search.google.com','maps.app.goo.gl','g.co'];
    return ($p['scheme']??'')==='https' && !isset($p['user']) && !isset($p['pass']) && !isset($p['port'])
        && in_array($host,$ok,true) && !preg_match('/[\x00-\x20\\\\]/',$url);
}
function csrf(): string { return $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function csrf_valid(mixed $token): bool { return is_string($token)&&hash_equals(csrf(),$token); }
function csrf_input(): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function headers_secure(): void { $n=csp_nonce(); header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self' 'nonce-".$n."'; img-src 'self' data: https:; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'"); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: no-referrer'); header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)'); header('Cache-Control: no-store'); if(config()['https_only']) header('Strict-Transport-Security: max-age=31536000'); }
function session_expired(array $s,int $now,int $idle,int $absolute=28800): bool { return (isset($s['last'])&&$now-(int)$s['last']>$idle)||(isset($s['uid'])&&(!isset($s['issued'])||$now-(int)$s['issued']>$absolute)); }
function session_binding(string $hash): string { return hash('sha256',$hash); }
function start_session(): void { $c=config(); $secure=($c['https_only']??true); if($secure&&(empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off')){http_response_code(403);exit('HTTPS obrigatório.');} ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); session_name('reviewos_sid'); session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']); session_start(); if(session_expired($_SESSION,time(),60*max(1,(int)($c['session_minutes']??30)))){ $_SESSION=[]; session_regenerate_id(true);} $_SESSION['last']=time(); }
function current_user(): ?array { if(!isset($_SESSION['uid'])) return null; $u=q('SELECT u.*,o.name org_name FROM users u JOIN organizations o ON o.id=u.org_id WHERE u.id=? AND u.active=1',[$_SESSION['uid']])->fetch(); if(!$u||!isset($_SESSION['binding'])||!is_string($_SESSION['binding'])||!hash_equals(session_binding($u['password_hash']),$_SESSION['binding'])){ $_SESSION=[]; session_regenerate_id(true); return null; } return $u; }
function audit(array $u,string $action,string $detail=''): void { q('INSERT INTO audit_logs(org_id,user_id,action,detail,created_at) VALUES(?,?,?,?,?)',[$u['org_id'],$u['id'],substr($action,0,80),substr($detail,0,255),now()]); }
function admin(array $u): void { if($u['role']!=='admin') throw new DomainException('Acesso restrito ao administrador.'); }
function owned(string $table,int $id,int $org): array {
    $ok=['businesses','clients','invites','reviews','users','campaigns','identity_profiles','content_drafts','dispatch_log','profile_history','review_proofs','profile_warmup','proxies'];
    if(!in_array($table,$ok,true)) throw new LogicException('Invalid table');
    $r=q("SELECT * FROM $table WHERE id=? AND org_id=?",[$id,$org])->fetch();
    if(!$r) throw new DomainException('Registro não encontrado.');
    return $r;
}
function go(string $page='dashboard'): never { header('Location: ?page='.rawurlencode($page),true,303); exit; }
function flash(string $message): void { $_SESSION['flash']=$message; }
function email_valid(string $s): bool { return strlen($s)<=254 && filter_var($s,FILTER_VALIDATE_EMAIL)!==false; }
function invite_text(string $business,string $url): string { return "Olá! Obrigado por escolher $business. Se desejar, compartilhe sua experiência real, positiva ou negativa, no Google: $url. Sua participação é voluntária."; }
