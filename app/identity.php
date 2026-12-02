<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/geo.php';
require_once __DIR__.'/fingerprint.php';
require_once __DIR__.'/canvas.php';
require_once __DIR__.'/warmup.php';

function identity_score(array $p,array $hist,?array $geo,bool $fpConsistent): array {
    $d = [];
    $d['perfil'] = ($p['avatar_url'] !== '' ? 15 : 0)
                 + ($p['bio'] !== '' && strlen($p['bio']) >= 40 ? 10 : 0)
                 + (str_contains(trim($p['display_name']),' ') ? 5 : 0)
                 + ($p['email'] !== '' ? 5 : 0);
    $local = 0;
    foreach (array_slice($hist,0,3) as $h) $local += 10;
    $outras = array_filter(array_map(static fn(array $h): string => (string)$h['city'],$hist),
        static fn(string $c): bool => $c !== '' && $c !== ($p['business_city'] ?? ''));
    if ($outras) $local += 5;
    $d['historico'] = min(35,$local);
    $d['geo'] = 0;
    if ($geo) { if ((int)$geo['ip_match'] === 1) $d['geo'] += 15; if ((int)$geo['gps_match'] === 1) $d['geo'] += 15; }
    $total = (int)array_sum($d);
    if (!$fpConsistent) $total = min($total,60);
    return ['total'=>$total,'breakdown'=>$d,'capado'=>!$fpConsistent];
}

function identity_level(int $score): string { return match(true){ $score >= 75 => 'apto', $score >= 50 => 'atencao', default => 'insuficiente' }; }

function identity_recalculate(array $u,int $profileId): array {
    $o = (int)$u['org_id'];
    $p = owned('identity_profiles',$profileId,$o);
    $p['business_city'] = (string)q('SELECT city FROM businesses WHERE id=? AND org_id=?',[(int)$p['business_id'],$o])->fetchColumn();

    $hist = q('SELECT * FROM profile_history WHERE org_id=? AND profile_id=? ORDER BY reviewed_at DESC',[$o,$profileId])->fetchAll();
    $geo = q('SELECT * FROM geo_checks WHERE org_id=? AND profile_id=? ORDER BY id DESC LIMIT 1',[$o,$profileId])->fetch() ?: null;
    $fp = fingerprint_get($profileId,$o);
    $fpOk = $fp ? fingerprint_consistent($fp)['ok'] : false;

    $res = identity_score($p,$hist,$geo,$fpOk);
    $status = $p['status'] === 'blocked' ? 'blocked' : ($res['total'] >= 75 && $fpOk ? 'verified' : 'ready');
    $verifiedAt = $status === 'verified' ? ($p['verified_at'] ?: now()) : $p['verified_at'];

    q('UPDATE identity_profiles SET score=?,status=?,verified_at=? WHERE id=? AND org_id=?',[$res['total'],$status,$verifiedAt,$profileId,$o]);
    return $res + ['status'=>$status,'fingerprint_ok'=>$fpOk];
}

function identity_action(array $u,string $a): string {
    $o = (int)$u['org_id'];

    if ($a === 'identity_create') {
        $b = (int)field('business_id');
        $biz = owned('businesses',$b,$o);
        $dev = device_generate($o,(string)$biz['region_code']);
        $canvas = canvas_render(bin2hex(random_bytes(16)));

        $p = db(); $p->beginTransaction();
        try {
            q('INSERT INTO identity_profiles(org_id,business_id,label,display_name,bio,avatar_url,email,google_account,created_at) VALUES(?,?,?,?,?,?,?,?,?)',
              [$o,$b,required('label',80),required('display_name',180),field('bio',600),field('avatar_url',500),
               strtolower(field('email',254)),strtolower(field('google_account',254)),now()]);
            $pid = (int)$p->lastInsertId();

            q('INSERT INTO fingerprints(profile_id,org_id,user_agent,platform,viewport_w,viewport_h,screen_w,screen_h,color_depth,pixel_ratio,canvas_hash,canvas_data,webgl_vendor,webgl_renderer,timezone,language,hardware_concurrency,device_memory,consistent,collected,created_at)
               VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,0,?)',
              [$pid,$o,$dev['user_agent'],$dev['platform'],$dev['viewport'][0],$dev['viewport'][1],
               $dev['screen'][0],$dev['screen'][1],$dev['color_depth'],$dev['pixel_ratio'],
               hash('sha256',$canvas),$canvas,$dev['webgl_vendor'],$dev['webgl_renderer'],
               $dev['timezone'],$dev['language'],$dev['cores'],$dev['memory'],now()]);
            warm_seed($o,$pid);
            $p->commit();
        } catch (Throwable $e) { $p->rollBack(); throw $e; }

        identity_recalculate($u,$pid);
        return 'identities';
    }

    $pid = (int)field('profile_id');
    $p = owned('identity_profiles',$pid,$o);

    switch ($a) {
        case 'identity_history':
            $rating = field('rating');
            if (!in_array($rating,['1','2','3','4','5'],true)) throw new DomainException('Nota inválida.');
            $biz = owned('businesses',(int)$p['business_id'],$o);
            q('INSERT INTO profile_history(org_id,profile_id,place_name,city,region_code,rating,reviewed_at,evidence_url) VALUES(?,?,?,?,?,?,?,?)',
              [$o,$pid,required('place_name',180),required('city',120),strtoupper(field('region_code',8)) ?: (string)$biz['region_code'],(int)$rating,now(),field('evidence_url',500)]);
            identity_recalculate($u,$pid);
            return 'identities';

        case 'identity_geo':
            $lat = field('gps_lat',20); $lng = field('gps_lng',20);
            if ($lat !== '' && !is_numeric($lat)) throw new DomainException('Latitude inválida.');
            if ($lng !== '' && !is_numeric($lng)) throw new DomainException('Longitude inválida.');
            if (($lat === '') !== ($lng === '')) throw new DomainException('Informe latitude e longitude juntas.');
            geo_check($u,$pid,(int)$p['business_id'],$lat === '' ? null : (float)$lat,$lng === '' ? null : (float)$lng,(int)field('gps_accuracy',6));
            identity_recalculate($u,$pid);
            return 'identities';

        case 'identity_warm':
            warm_advance($o,$pid);
            identity_recalculate($u,$pid);
            return 'identities';

        case 'identity_block':
            q('UPDATE identity_profiles SET status=? WHERE id=? AND org_id=?',[$p['status'] === 'blocked' ? 'ready' : 'blocked',$pid,$o]);
            identity_recalculate($u,$pid);
            return 'identities';

        case 'identity_delete':
            if (q('SELECT 1 FROM profile_history WHERE profile_id=? AND org_id=? LIMIT 1',[$pid,$o])->fetchColumn())
                throw new DomainException('Perfil com histórico registrado não pode ser excluído.');
            q('DELETE FROM review_watch WHERE org_id=? AND review_id IN (SELECT id FROM reviews WHERE org_id=? AND profile_id=?)',[$o,$o,$pid]);
            q('DELETE FROM geo_checks WHERE profile_id=? AND org_id=?',[$pid,$o]);
            q('DELETE FROM profile_sessions WHERE profile_id=? AND org_id=?',[$pid,$o]);
            q('DELETE FROM profile_warmup WHERE profile_id=? AND org_id=?',[$pid,$o]);
            q('DELETE FROM fingerprints WHERE profile_id=? AND org_id=?',[$pid,$o]);
            q('DELETE FROM identity_profiles WHERE id=? AND org_id=?',[$pid,$o]);
            return 'identities';

        default: throw new DomainException('Operação de identidade inválida.');
    }
}

function fingerprint_capture(array $u): void {
    $pid = (int)field('profile_id');
    $o = (int)$u['org_id'];
    owned('identity_profiles',$pid,$o);

    $obs = strtolower(substr(field('canvas_hash',64),0,64));
    $f = [
        'user_agent'=>substr(required('user_agent',400),0,400),
        'platform'=>substr(field('platform',60),0,60),
        'viewport_w'=>max(1,(int)field('viewport_w',6)),
        'viewport_h'=>max(1,(int)field('viewport_h',6)),
        'screen_w'=>max(1,(int)field('screen_w',6)),
        'screen_h'=>max(1,(int)field('screen_h',6)),
        'color_depth'=>(int)field('color_depth',3),
        'pixel_ratio'=>(float)field('pixel_ratio',8),
        'canvas_hash'=>$obs,
        'observed_canvas_hash'=>$obs,
        'webgl_vendor'=>substr(field('webgl_vendor',120),0,120),
        'webgl_renderer'=>substr(field('webgl_renderer',200),0,200),
        'timezone'=>substr(field('timezone',64),0,64),
        'language'=>substr(field('language',35),0,35),
        'hardware_concurrency'=>(int)field('hardware_concurrency',4),
        'device_memory'=>(int)field('device_memory',4),
    ];
    $v = fingerprint_consistent($f);

    q('UPDATE fingerprints SET user_agent=?,platform=?,viewport_w=?,viewport_h=?,screen_w=?,screen_h=?,color_depth=?,pixel_ratio=?,observed_canvas_hash=?,webgl_vendor=?,webgl_renderer=?,timezone=?,language=?,hardware_concurrency=?,device_memory=?,consistent=?,collected=1 WHERE profile_id=? AND org_id=?',
      [$f['user_agent'],$f['platform'],$f['viewport_w'],$f['viewport_h'],$f['screen_w'],$f['screen_h'],$f['color_depth'],$f['pixel_ratio'],$f['observed_canvas_hash'],$f['webgl_vendor'],$f['webgl_renderer'],$f['timezone'],$f['language'],$f['hardware_concurrency'],$f['device_memory'],(int)$v['ok'],$pid,$o]);

    identity_recalculate($u,$pid);
    header('Content-Type: application/json'); header('Cache-Control: no-store');
    echo json_encode(['ok'=>$v['ok'],'issues'=>$v['issues']]);
    exit;
}
