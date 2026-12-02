<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/preflight.php';
require_once __DIR__.'/content.php';
require_once __DIR__.'/watch.php';
require_once __DIR__.'/warmup.php';
require_once __DIR__.'/permanence.php';
require_once __DIR__.'/ProxyManager.php';
require_once __DIR__.'/google_bot.php';

function dispatch_action(array $u,string $a): string {
    $o = (int)$u['org_id'];

    if ($a === 'dispatch_plan') {
        $b = (int)field('business_id');
        owned('businesses',$b,$o);
        $rating = (int)field('rating');
        if ($rating < 1 || $rating > 5) throw new DomainException('Nota inválida.');

        $p = db(); $p->beginTransaction();
        try {
            $made = content_draft($o,$b,$rating);
            if (!$made) throw new DomainException('Não foi possível compor o texto.');
            q('INSERT INTO content_drafts(org_id,business_id,profile_id,rating,body,status,created_at) VALUES(?,?,?,?,?,\'draft\',?)',
              [$o,$b,0,$made['rating'],$made['body'],now()]);
            $did = (int)$p->lastInsertId();
            q('INSERT INTO dispatch_log(org_id,draft_id,profile_id,status,created_at) VALUES(?,?,?,\'pending\',?)',[$o,$did,0,now()]);
            $p->commit();
        } catch (Throwable $e) { $p->rollBack(); throw $e; }
        return 'dispatch';
    }

    if ($a === 'dispatch_drop') {
        $id = (int)field('id');
        $d = owned('dispatch_log',$id,$o);
        if ($d['status'] === 'sent') throw new DomainException('Envio já concluído.');
        q('DELETE FROM dispatch_log WHERE id=? AND org_id=?',[$id,$o]);
        return 'dispatch';
    }

    if ($a === 'watch_now') {
        $wid = (int)field('id');
        $w = q('SELECT w.*, r.body, r.profile_id, b.review_url FROM review_watch w
                JOIN reviews r ON r.id=w.review_id AND r.org_id=w.org_id
                JOIN businesses b ON b.id=r.business_id AND b.org_id=r.org_id
                WHERE w.id=? AND w.org_id=?',[$wid,$o])->fetch();
        if (!$w) throw new DomainException('Marco não encontrado.');
        $r = (new GoogleBot($o))->checkPresence((int)$w['profile_id'],(string)$w['review_url'],(string)$w['body']);
        watch_apply($w,$r['result'],$r['note'] ?? '');
        return 'health';
    }

    if ($a === 'dispatch_run') {
        $id = (int)field('id');
        $pid = (int)field('profile_id');
        $d = owned('dispatch_log',$id,$o);
        $draft = owned('content_drafts',(int)$d['draft_id'],$o);
        $profile = owned('identity_profiles',$pid,$o);
        $biz = owned('businesses',(int)$draft['business_id'],$o);

        if ($d['status'] === 'sent') throw new DomainException('Já enviado.');
        $gate = preflight($profile,$biz);
        if (!$gate['ok']) {
            q('UPDATE dispatch_log SET status=\'blocked\',detail=? WHERE id=? AND org_id=?',[substr(implode(', ',$gate['reasons']),0,500),$id,$o]);
            throw new DomainException('Bloqueado: '.implode(', ',$gate['reasons']));
        }
        q('UPDATE dispatch_log SET status=\'running\',claimed_at=?,profile_id=? WHERE id=? AND org_id=?',[now(),$pid,$id,$o]);
        q('UPDATE content_drafts SET profile_id=? WHERE id=? AND org_id=?',[$pid,(int)$draft['id'],$o]);

        $bot = new GoogleBot($o);
        $res = $bot->submitReview($pid,(string)$biz['review_url'],(int)$draft['rating'],(string)$draft['body']);

        if ($res['status'] !== 'success') {
            q('UPDATE dispatch_log SET status=\'failed\',detail=? WHERE id=? AND org_id=?',[substr($res['message'],0,500),$id,$o]);
            throw new DomainException('Falhou: '.$res['message']);
        }

        q('INSERT INTO reviews(org_id,business_id,source_id,reviewer,rating,body,reply,observed_at,profile_id) VALUES(?,?,?,?,?,?,\'\',?,?)',
          [$o,(int)$draft['business_id'],'auto:'.$draft['id'],$profile['display_name'],(int)$draft['rating'],(string)$draft['body'],now(),$pid]);
        $rid = (int)db()->lastInsertId();

        permanence_seal($o,$rid,(string)($res['html'] ?? ''),(string)($res['png'] ?? ''),(string)($res['exit_ip'] ?? ''),(string)($res['fp_hash'] ?? ''));
        watch_schedule($o,$rid);

        q('UPDATE dispatch_log SET status=\'sent\',detail=? WHERE id=? AND org_id=?',['exit '.(string)($res['exit_ip'] ?? ''),$id,$o]);
        q('UPDATE content_drafts SET status=\'sent\' WHERE id=? AND org_id=?',[(int)$draft['id'],$o]);
        q('UPDATE profile_warmup SET posts_done=posts_done+1,last_at=? WHERE profile_id=? AND org_id=?',[now(),$pid,$o]);
        return 'dispatch';
    }

    throw new DomainException('Operação de disparo inválida.');
}
