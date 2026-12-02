<?php
declare(strict_types=1);
function monitor_migrate(PDO $p): void {
    $mysql=$p->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql';
    $id=$mysql?'BIGINT PRIMARY KEY AUTO_INCREMENT':'INTEGER PRIMARY KEY AUTOINCREMENT';
    $suffix=$mysql?' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4':'';
    // Existing review IDs remain untouched. The observation references a tenant-owned review.
    $p->exec("CREATE TABLE IF NOT EXISTS review_observations (id $id, org_id BIGINT NOT NULL, review_id BIGINT NOT NULL, user_id BIGINT NOT NULL, visibility VARCHAR(20) NOT NULL CHECK(visibility IN ('visible','absent','unknown')), note VARCHAR(1000) NOT NULL, observed_at VARCHAR(19) NOT NULL, FOREIGN KEY(review_id) REFERENCES reviews(id), FOREIGN KEY(org_id) REFERENCES organizations(id), FOREIGN KEY(user_id) REFERENCES users(id))".$suffix);
    $p->exec("CREATE TABLE IF NOT EXISTS review_incidents (id $id, org_id BIGINT NOT NULL, review_id BIGINT NOT NULL, user_id BIGINT NOT NULL, status VARCHAR(20) NOT NULL CHECK(status IN ('open','submitted','resolved')), evidence VARCHAR(2000) NOT NULL, protocol VARCHAR(180) NOT NULL, opened_at VARCHAR(19) NOT NULL, updated_at VARCHAR(19) NOT NULL, UNIQUE(org_id,review_id), FOREIGN KEY(review_id) REFERENCES reviews(id), FOREIGN KEY(org_id) REFERENCES organizations(id), FOREIGN KEY(user_id) REFERENCES users(id))".$suffix);
    $p->exec("CREATE TABLE IF NOT EXISTS review_provenance (review_id BIGINT PRIMARY KEY, org_id BIGINT NOT NULL, user_id BIGINT NOT NULL, attested_at VARCHAR(19) NOT NULL, FOREIGN KEY(review_id) REFERENCES reviews(id), FOREIGN KEY(org_id) REFERENCES organizations(id), FOREIGN KEY(user_id) REFERENCES users(id))".$suffix);
}
function monitor_visibility(string $s): string { return match($s){'visible'=>'Visível (observação manual)','absent'=>'Não localizada (observação manual)','unknown'=>'Inconclusiva',default=>'Não verificada'}; }
function monitor_status(string $s): string {return match($s){'open'=>'Em análise','submitted'=>'Encaminhado ao suporte','resolved'=>'Encerrado',default=>'Sem incidente'};}
function monitor_transition(string $from,string $to): bool {return in_array($to,match($from){'open'=>['submitted','resolved'],'submitted'=>['resolved'],'resolved'=>['open'],default=>[]},true);}
function monitor_attested(int $o,int $r): bool { return (bool)q('SELECT 1 FROM review_provenance WHERE org_id=? AND review_id=?',[$o,$r])->fetchColumn(); }
function monitor_latest(int $o,int $r): ?array { return q('SELECT * FROM review_observations WHERE org_id=? AND review_id=? ORDER BY id DESC LIMIT 1',[$o,$r])->fetch()?:null; }
function monitor_action(array $u,string $a): string {
    $o=(int)$u['org_id']; $uid=(int)$u['id']; $r=(int)field('id'); owned('reviews',$r,$o);
    if($a==='monitor_attest') {
        admin($u);
        if(field('attested')!=='1') throw new DomainException('Confirme a autoria independente e a experiência real.');
        if(monitor_attested($o,$r)) throw new DomainException('Autoria já declarada.');
        q('INSERT INTO review_provenance(review_id,org_id,user_id,attested_at) VALUES(?,?,?,?)',[$r,$o,$uid,now()]);
        return 'monitor';
    }
    if(!monitor_attested($o,$r)) throw new DomainException('A autoria independente precisa ser declarada por um administrador.');
    switch($a){
        case 'monitor_observe':
            $v=field('visibility'); if(!in_array($v,['visible','absent','unknown'],true)) throw new DomainException('Estado inválido.');
            q('INSERT INTO review_observations(org_id,review_id,user_id,visibility,note,observed_at) VALUES(?,?,?,?,?,?)',[$o,$r,$uid,$v,field('note',1000),now()]);
            return 'monitor';
        case 'monitor_incident':
            $last=monitor_latest($o,$r); if(!$last||$last['visibility']!=='absent') throw new DomainException('Registre uma observação de ausência antes de abrir um incidente.');
            if(field('confirmed')!=='1') throw new DomainException('Confirme que há documentação legítima e consentimento para seu uso.');
            q('INSERT INTO review_incidents(org_id,review_id,user_id,status,evidence,protocol,opened_at,updated_at) VALUES(?,?,?,\'open\',?,\'\',?,?)',[$o,$r,$uid,required('evidence',2000),now(),now()]);
            return 'incidents';
        case 'monitor_update':
            $i=q('SELECT * FROM review_incidents WHERE org_id=? AND review_id=?',[$o,$r])->fetch();
            $s=field('status'); if(!$i||!monitor_transition($i['status'],$s)) throw new DomainException('Transição de incidente inválida.');
            $protocol=$s==='submitted'?required('protocol',180):$i['protocol'];
            if(!q('UPDATE review_incidents SET status=?,protocol=?,updated_at=? WHERE id=? AND org_id=? AND status=?',[$s,$protocol,now(),$i['id'],$o,$i['status']])->rowCount()) throw new DomainException('O incidente foi alterado; atualize a página.');
            return 'incidents';
        default: throw new DomainException('Operação de monitoramento inválida.');
    }
}
