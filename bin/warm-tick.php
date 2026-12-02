<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../app/core.php';
require __DIR__.'/../app/warmup.php';

foreach (q("SELECT * FROM profile_warmup WHERE step<>'mature' ORDER BY last_at LIMIT 30")->fetchAll() as $w) {
    $step = warm_advance((int)$w['org_id'], (int)$w['profile_id']);
    if ($step !== $w['step']) echo $w['profile_id'].' → '.$step."\n";
}
