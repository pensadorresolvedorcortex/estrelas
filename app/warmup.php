<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/session.php';

const WARM_STEPS = ['created','browsing','saved','photo','first_review','mature'];
const WARM_MIN_DAYS = ['created'=>1,'browsing'=>1,'saved'=>2,'photo'=>2,'first_review'=>3];

function warm_day(array $p): int {
    $t = strtotime((string)($p['created_at'] ?? '') . ' UTC');
    return $t ? (int)floor((time() - $t) / 86400) : 0;
}

function warm_state(int $orgId,int $profileId): ?array {
    return q('SELECT * FROM profile_warmup WHERE profile_id=? AND org_id=?',[$profileId,$orgId])->fetch() ?: null;
}

function warm_seed(int $orgId,int $profileId): void {
    if (warm_state($orgId,$profileId)) return;
    q('INSERT INTO profile_warmup(profile_id,org_id,step,started_at,last_at) VALUES(?,?,\'created\',?,?)',[$profileId,$orgId,now(),now()]);
}

function warm_gate(array $p): array {
    $o = (int)$p['org_id']; $pid = (int)$p['id'];
    $w = warm_state($o,$pid);
    if (!$w) return ['ok'=>false,'reasons'=>['aquecimento não iniciado']];
    if ($w['step'] === 'mature') return ['ok'=>true,'reasons'=>[]];

    $need = WARM_MIN_DAYS[$w['step']] ?? 1;
    $last = strtotime($w['last_at'].' UTC') ?: 0;
    $days = (int)floor((time() - $last) / 86400);
    if ($days < $need) return ['ok'=>false,'reasons'=>['etapa '.$w['step'].' precisa de '.$need.' dia(s); decorrido '.$days]];

    return ['ok'=>false,'reasons'=>['pronto para avançar de '.$w['step'].' — execute o aquecimento']];
}

/** Avança uma etapa se o prazo venceu. */
function warm_advance(int $orgId,int $profileId): string {
    $w = warm_state($orgId,$profileId);
    if (!$w) { warm_seed($orgId,$profileId); return 'created'; }
    $i = array_search($w['step'], WARM_STEPS, true);
    if ($i === false || $i >= count(WARM_STEPS) - 1) return (string)$w['step'];

    $need = WARM_MIN_DAYS[$w['step']] ?? 1;
    if ((time() - (strtotime($w['last_at'].' UTC') ?: 0)) < $need * 86400) return (string)$w['step'];

    $next = WARM_STEPS[$i + 1];
    q('UPDATE profile_warmup SET step=?,last_at=? WHERE profile_id=? AND org_id=?',[$next,now(),$profileId,$orgId]);
    session_touch($orgId,$profileId,true);
    return $next;
}

function warm_label(string $s): string {
    return match($s){
        'created'=>'criado','browsing'=>'navegando','saved'=>'lugares salvos',
        'photo'=>'foto enviada','first_review'=>'primeira avaliação','mature'=>'maduro',default=>$s
    };
}
