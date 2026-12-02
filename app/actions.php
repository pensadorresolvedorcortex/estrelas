<?php
require_once __DIR__.'/monitor.php';
require_once __DIR__.'/identity.php';
require_once __DIR__.'/proxy.php';
require_once __DIR__.'/dispatch.php';
function login_attempt(): void {
 $email=strtolower(field('email',254)); $pass=field('password',1024); $ip=$_SERVER['REMOTE_ADDR']??'unknown'; $key=hash('sha256',$ip); $account=hash('sha256','email:'.$email);
 foreach([$key,$account] as $bucket){ $r=q('SELECT * FROM login_limits WHERE bucket=?',[$bucket])->fetch(); if($r && (int)$r['expires_at']>time() && (int)$r['attempts']>=8) throw new DomainException('Muitas tentativas. Tente novamente em 15 minutos.'); }
 $u=q('SELECT * FROM users WHERE email=? AND active=1',[$email])->fetch();
 if(!$u || !password_verify($pass,$u['password_hash'])){
  foreach([$key,$account] as $bucket){ $mysql=db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'; $t=time(); $sql=$mysql?'INSERT INTO login_limits(bucket,attempts,expires_at) VALUES(?,1,?) ON DUPLICATE KEY UPDATE attempts=IF(expires_at<=?,1,attempts+1),expires_at=IF(expires_at<=?,VALUES(expires_at),expires_at)':'INSERT INTO login_limits(bucket,attempts,expires_at) VALUES(?,1,?) ON CONFLICT(bucket) DO UPDATE SET attempts=CASE WHEN expires_at<=? THEN 1 ELSE attempts+1 END,expires_at=CASE WHEN expires_at<=? THEN excluded.expires_at ELSE expires_at END'; q($sql,[$bucket,$t+900,$t,$t]); }
  throw new DomainException('Credenciais inválidas.');
 }
 q('DELETE FROM login_limits WHERE bucket=?',[$account]); session_regenerate_id(true); $_SESSION=['uid'=>(int)$u['id'],'last'=>time(),'issued'=>time(),'binding'=>session_binding($u['password_hash'])]; audit($u,'login'); go();
}
function act(array $u,string $action): string {
 if(str_starts_with($action,'monitor_')) return monitor_action($u,$action);
 if(str_starts_with($action,'identity_')) return identity_action($u,$action);
 if(str_starts_with($action,'proxy_')) return proxy_action($u,$action);
 if(str_starts_with($action,'dispatch_')||$action==='watch_now') return dispatch_action($u,$action);
 $o=(int)$u['org_id']; $id=(int)field('id'); $b=(int)field('business_id');
 switch($action){
 case 'business': admin($u); $url=required('review_url',1000); if(!review_url($url)) throw new DomainException('Informe um link HTTPS do Google.');
  $lat=field('latitude',20); $lng=field('longitude',20);
  if($lat!==''&&!is_numeric($lat)) throw new DomainException('Latitude inválida.');
  if($lng!==''&&!is_numeric($lng)) throw new DomainException('Longitude inválida.');
  if(($lat==='')!==($lng==='')) throw new DomainException('Informe latitude e longitude juntas.');
  if($lat!==''&&(abs((float)$lat)>90||abs((float)$lng)>180)) throw new DomainException('Coordenada fora de faixa.');
  $radius=(int)field('radius_m',6); if($radius<50||$radius>20000) $radius=800;
  $tier=field('traffic_tier',8); if(!in_array($tier,['baixo','medio','alto'],true)) $tier='medio';
  q('INSERT INTO businesses(org_id,name,review_url,address,city,region_code,country,latitude,longitude,radius_m,traffic_tier) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
    [$o,required('name',180),$url,field('address',255),field('city',120),strtoupper(field('region_code',8)),strtoupper(field('country',2))?:'BR',$lat===''?null:(float)$lat,$lng===''?null:(float)$lng,$radius,$tier]);
  return 'businesses';
 case 'client': owned('businesses',$b,$o); $email=strtolower(required('email',254)); if(!email_valid($email)) throw new DomainException('E-mail inválido.'); $consent=field('consent')==='1'?1:0; q('INSERT INTO clients(org_id,business_id,name,email,consent,consent_at) VALUES(?,?,?,?,?,?)',[$o,$b,required('name',180),$email,$consent,$consent?now():null]); return 'clients';
 case 'revoke': owned('clients',$id,$o); q('UPDATE clients SET consent=0 WHERE id=? AND org_id=?',[$id,$o]); q("UPDATE invites SET status='cancelled' WHERE client_id=? AND org_id=? AND status='pending'",[$id,$o]); return 'clients';
 case 'campaign': owned('businesses',$b,$o); q('INSERT INTO campaigns(org_id,business_id,name,created_at) VALUES(?,?,?,?)',[$o,$b,required('name',180),now()]); return 'campaigns';
 case 'queue': $c=owned('clients',(int)field('client_id'),$o); $a=owned('campaigns',(int)field('campaign_id'),$o); if(!$c['consent']||(int)$c['business_id']!==(int)$a['business_id']) throw new DomainException('Cliente sem autorização ou de outra empresa.'); q("INSERT INTO invites(org_id,client_id,campaign_id,status,created_at) VALUES(?,?,?,'pending',?)",[$o,$c['id'],$a['id'],now()]); return 'invites';
 case 'sent': $i=owned('invites',$id,$o); $c=owned('clients',(int)$i['client_id'],$o); if(!$c['consent']) throw new DomainException('Consentimento revogado.'); $s=q("UPDATE invites SET status='sent',sent_at=? WHERE id=? AND org_id=? AND status='pending' AND EXISTS(SELECT 1 FROM clients WHERE clients.id=invites.client_id AND clients.org_id=invites.org_id AND consent=1)",[now(),$id,$o]); if(!$s->rowCount()) throw new DomainException('Convite não está pendente.'); return 'invites';
 case 'cancel': owned('invites',$id,$o); q("UPDATE invites SET status='cancelled' WHERE id=? AND org_id=? AND status='pending'",[$id,$o]); return 'invites';
 case 'review':
  owned('businesses',$b,$o);
  $r=field('rating');
  if(!in_array($r,['1','2','3','4','5'],true)||field('confirmed')!=='1') throw new DomainException('Confirme a origem e a nota.');
  q('INSERT INTO reviews(org_id,business_id,source_id,reviewer,rating,body,reply,observed_at) VALUES(?,?,?,?,?,?,?,?)',[$o,$b,required('source_id',180),required('reviewer',180),(int)$r,field('body',10000),'',now()]);
  return 'reviews';
 case 'reply': owned('reviews',$id,$o); q('UPDATE reviews SET reply=? WHERE id=? AND org_id=?',[required('reply',10000),$id,$o]); return 'reviews';
 case 'user': admin($u); $email=strtolower(required('email',254)); if(!email_valid($email)) throw new DomainException('E-mail inválido.'); $role=field('role'); if(!in_array($role,['admin','operator'],true)) throw new DomainException('Permissão inválida.'); q('INSERT INTO users(org_id,name,email,password_hash,role) VALUES(?,?,?,?,?)',[$o,required('name',180),$email,hash_password(required('password',72)),$role]); return 'users';
 case 'disable': admin($u); owned('users',$id,$o); if($id===(int)$u['id']) throw new DomainException('Não é possível desativar seu próprio usuário.'); q('UPDATE users SET active=0 WHERE id=? AND org_id=?',[$id,$o]); return 'users';
 case 'password': if(!password_verify(field('old_password',1024),$u['password_hash'])) throw new DomainException('Senha atual incorreta.'); $hash=hash_password(required('password',72)); q('UPDATE users SET password_hash=? WHERE id=? AND org_id=?',[$hash,$u['id'],$o]); $_SESSION['binding']=session_binding($hash); session_regenerate_id(true); return 'security';
 default: throw new DomainException('Operação inválida.');
 }
}
