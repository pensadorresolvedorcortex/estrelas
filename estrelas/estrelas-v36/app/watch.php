<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

const WATCH_STEPS = ['2h' => 7200, '12h' => 43200, '48h' => 172800, '7d' => 604800];

function watch_schedule(int $orgId, int $reviewId): void {
    foreach (WATCH_STEPS as $cp => $sec) {
        q("INSERT INTO review_watch(org_id,review_id,checkpoint,due_at,result) VALUES(?,?,?,?,'pending')",
          [$orgId, $reviewId, $cp, gmdate('Y-m-d H:i:s', time() + $sec)]);
    }
}

function watch_due(int $limit = 5): array {
    return q("SELECT w.*, r.body, r.profile_id, r.business_id, b.review_url
              FROM review_watch w
              JOIN reviews r ON r.id=w.review_id AND r.org_id=w.org_id
              JOIN businesses b ON b.id=r.business_id AND b.org_id=r.org_id
              WHERE w.result='pending' AND w.due_at<=? ORDER BY w.due_at LIMIT $limit", [now()])->fetchAll();
}

/** Consequências por marco. */
function watch_apply(array $w, string $result, string $note = ''): void {
    q('UPDATE review_watch SET result=?, checked_at=?, note=? WHERE id=?',
      [$result, now(), substr($note, 0, 300), (int)$w['id']]);

    $o = (int)$w['org_id'];
    $pid = (int)$w['profile_id'];

    if ($w['checkpoint'] === '2h') {
        q('UPDATE identity_profiles SET watched=watched+1 WHERE id=? AND org_id=?', [$pid, $o]);
    }
    if ($w['checkpoint'] === '48h' && $result === 'present') {
        q('UPDATE identity_profiles SET survived=survived+1 WHERE id=? AND org_id=?', [$pid, $o]);
    }
    if ($result === 'missing') {
        q('UPDATE identity_profiles SET frozen_until=? WHERE id=? AND org_id=?',
          [gmdate('Y-m-d H:i:s', time() + 172800), $pid, $o]);
    }
}

function watch_stats(int $orgId): array {
    $r = q("SELECT
              SUM(CASE WHEN result='present' THEN 1 ELSE 0 END) presentes,
              SUM(CASE WHEN result='missing' THEN 1 ELSE 0 END) ausentes,
              SUM(CASE WHEN result='pending' THEN 1 ELSE 0 END) pendentes
            FROM review_watch WHERE org_id=?", [$orgId])->fetch();
    return ['presentes' => (int)($r['presentes'] ?? 0),
            'ausentes' => (int)($r['ausentes'] ?? 0),
            'pendentes' => (int)($r['pendentes'] ?? 0)];
}
