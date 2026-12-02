<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__.'/../app/core.php';
require __DIR__.'/../app/watch.php';
require __DIR__.'/../app/session.php';
require __DIR__.'/../app/google_bot.php';

$due = watch_due(5);
if (!$due) { echo "Nada vencido.\n"; exit(0); }

foreach ($due as $w) {
    try {
        $bot = new GoogleBot((int)$w['org_id']);
        $r = $bot->checkPresence((int)$w['profile_id'], (string)$w['review_url'], (string)$w['body']);
        watch_apply($w, $r['result'], $r['note'] ?? '');
        echo $w['id'].' '.$w['checkpoint'].' '.$r['result']."\n";
    } catch (Throwable $e) {
        watch_apply($w, 'unverifiable', $e->getMessage());
        echo $w['id'].' erro: '.$e->getMessage()."\n";
    }
}
