<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

function session_touch(int $orgId,int $profileId,bool $loginOk): void {
    $has = q('SELECT 1 FROM profile_sessions WHERE profile_id=? AND org_id=?',[$profileId,$orgId])->fetchColumn();
    if ($has) { q('UPDATE profile_sessions SET captured_at=?,login_ok=? WHERE profile_id=? AND org_id=?',[now(),(int)$loginOk,$profileId,$orgId]); return; }
    q('INSERT INTO profile_sessions(profile_id,org_id,captured_at,login_ok) VALUES(?,?,?,?)',[$profileId,$orgId,now(),(int)$loginOk]);
}

function session_age_days(int $orgId,int $profileId): ?int {
    $t = q('SELECT captured_at FROM profile_sessions WHERE profile_id=? AND org_id=?',[$profileId,$orgId])->fetchColumn();
    if (!$t) return null;
    return (int)floor((time() - strtotime($t.' UTC')) / 86400);
}
