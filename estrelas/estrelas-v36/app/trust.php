<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/warmup.php';
require_once __DIR__.'/session.php';
require_once __DIR__.'/fingerprint_gen.php';

/** Componentes do score de confiança. Máximo 100. */
function trust_breakdown(array $p): array {
    $o = (int)$p['org_id'];
    $pid = (int)$p['id'];
    $b = [];

    $b['perfil'] = ($p['avatar_url'] !== '' ? 10 : 0)
                 + (strlen((string)$p['bio']) >= 40 ? 8 : 0)
                 + ($p['email'] !== '' ? 7 : 0);

    $hist = (int)q('SELECT COUNT(*) FROM profile_history WHERE org_id=? AND profile_id=?', [$o, $pid])->fetchColumn();
    $b['historico'] = min(20, $hist * 7);

    $age = session_age_days($o, $pid);
    $b['sessao'] = $age === null ? 0 : ($age <= 7 ? 15 : ($age <= 14 ? 8 : 0));

    $b['digital'] = 0;
    $fp = fingerprint_get($pid, $o);
    if ($fp && device_duplicates($o, (string)$fp['canvas_hash']) <= 1 && fingerprint_consistent($fp)['ok']) {
        $b['digital'] = 15;
    }

    $b['idade'] = min(15, warm_day($p) * 2);

    $w = (int)($p['watched'] ?? 0);
    $s = (int)($p['survived'] ?? 0);
    $b['sobrevivencia'] = $w >= 3 ? (int)round(10 * $s / $w) : 0;

    return $b;
}

function trust_score(array $p): int {
    return (int)array_sum(trust_breakdown($p));
}

function trust_floor(array $biz): int {
    return ($biz['traffic_tier'] ?? 'medio') === 'alto' ? 70 : 55;
}
