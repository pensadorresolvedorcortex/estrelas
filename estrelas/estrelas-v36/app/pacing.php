<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

const PACE_CAP = ['baixo' => 1, 'medio' => 2, 'alto' => 4];
const PACE_GAP_MIN = 90;

function pace_count(int $orgId, int $bizId): int {
    return (int)q("SELECT COUNT(*) FROM dispatch_log d
                   JOIN content_drafts c ON c.id=d.draft_id AND c.org_id=d.org_id
                   WHERE d.org_id=? AND c.business_id=? AND d.status='sent' AND d.created_at>=?",
                  [$orgId, $bizId, gmdate('Y-m-d').' 00:00:00'])->fetchColumn();
}

function pace_last_minutes(int $orgId, int $bizId): ?int {
    $t = q("SELECT d.created_at FROM dispatch_log d
            JOIN content_drafts c ON c.id=d.draft_id AND c.org_id=d.org_id
            WHERE d.org_id=? AND c.business_id=? AND d.status='sent'
            ORDER BY d.id DESC LIMIT 1", [$orgId, $bizId])->fetchColumn();
    if (!$t) return null;
    return (int)floor((time() - strtotime($t.' UTC')) / 60);
}

function pace_gate(int $orgId, array $biz): array {
    $why = [];
    $cap = PACE_CAP[$biz['traffic_tier'] ?? 'medio'] ?? 2;
    $used = pace_count($orgId, (int)$biz['id']);
    if ($used >= $cap) $why[] = 'empresa já recebeu '.$used.'/'.$cap.' hoje';

    $last = pace_last_minutes($orgId, (int)$biz['id']);
    if ($last !== null && $last < PACE_GAP_MIN) {
        $why[] = 'último envio há '.$last.' min (mínimo '.PACE_GAP_MIN.')';
    }
    return ['ok' => $why === [], 'reasons' => $why];
}
