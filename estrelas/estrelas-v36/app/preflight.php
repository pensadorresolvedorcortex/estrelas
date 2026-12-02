<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/trust.php';
require_once __DIR__.'/pacing.php';
require_once __DIR__.'/fingerprint_gen.php';

/** Oito bloqueios antes de abrir o navegador. */
function preflight(array $p, array $biz): array {
    $o = (int)$p['org_id'];
    $pid = (int)$p['id'];
    $why = [];

    if (!empty($p['frozen_until']) && strtotime($p['frozen_until'].' UTC') > time()) {
        $why[] = 'congelado até '.$p['frozen_until'];
    }
    if (($p['status'] ?? '') === 'blocked') $why[] = 'perfil bloqueado';

    $fp = fingerprint_get($pid, $o);
    if (!$fp) {
        $why[] = 'sem impressão digital';
    } else {
        $dup = device_duplicates($o, (string)$fp['canvas_hash']);
        if ($dup > 1) $why[] = 'canvas compartilhado com '.($dup - 1).' perfil(is)';
        $v = fingerprint_consistent($fp);
        if (!$v['ok']) $why[] = 'digital incoerente';
    }

    $age = session_age_days($o, $pid);
    if ($age === null) $why[] = 'sem sessão capturada';
    elseif ($age > 14) $why[] = 'sessão com '.$age.' dias';

    $t = trust_score($p);
    $need = trust_floor($biz);
    if ($t < $need) $why[] = 'confiança '.$t.' abaixo de '.$need;

    $pace = pace_gate($o, $biz);
    if (!$pace['ok']) $why = array_merge($why, $pace['reasons']);

    return ['ok' => $why === [], 'reasons' => $why, 'trust' => $t, 'need' => $need];
}
