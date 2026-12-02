<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

/** Congela a avaliação no ato. Hash encadeado: adulterar um bloco quebra os seguintes. */
function permanence_seal(int $orgId,int $reviewId,string $html,string $png,string $exitIp,string $fpHash): void {
    $dir = dirname(__DIR__).'/storage/proofs/'.$orgId;
    if (!is_dir($dir)) mkdir($dir, 0700, true);
    $pngPath = '';
    if ($png !== '') { $pngPath = $dir.'/'.$reviewId.'.png'; file_put_contents($pngPath, $png); }

    $sha = hash('sha256', $reviewId.'|'.$html.'|'.$exitIp.'|'.$fpHash.'|'.now());
    $prev = (string)q('SELECT chain FROM review_proofs WHERE org_id=? ORDER BY id DESC LIMIT 1',[$orgId])->fetchColumn();
    $chain = hash('sha256', ($prev ?: 'genesis').$sha);

    q('INSERT INTO review_proofs(org_id,review_id,html,sha,chain,exit_ip,fp_hash,png_path,sealed_at) VALUES(?,?,?,?,?,?,?,?,?)',
      [$orgId,$reviewId,substr($html,0,60000),$sha,$chain,$exitIp,$fpHash,$pngPath,now()]);
}

function permanence_verify(int $orgId): array {
    $prev = 'genesis'; $bad = [];
    foreach (q('SELECT id,sha,chain FROM review_proofs WHERE org_id=? ORDER BY id',[$orgId])->fetchAll() as $r) {
        if (!hash_equals(hash('sha256', $prev.$r['sha']), (string)$r['chain'])) $bad[] = (int)$r['id'];
        $prev = (string)$r['sha'];
    }
    return ['ok' => $bad === [], 'broken' => $bad];
}

function permanence_for(int $orgId,int $reviewId): ?array {
    return q('SELECT * FROM review_proofs WHERE org_id=? AND review_id=? ORDER BY id DESC LIMIT 1',[$orgId,$reviewId])->fetch() ?: null;
}
