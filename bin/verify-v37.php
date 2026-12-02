<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$fail = 0;
function check(bool $ok, string $label): void { global $fail; echo ($ok ? 'PASS ' : 'FAIL ').$label."\n"; if (!$ok) $fail++; }

$need = ['app/canvas.php','app/permanence.php','app/warmup.php','app/session.php','app/content.php',
         'app/dispatch.php','app/schema-v37.php','app/health-view.php','app/account-view.php','app/google_bot.php'];
foreach ($need as $rel) check(is_file($root.'/'.$rel), "arquivo $rel");

$php = array_merge(glob($root.'/app/*.php') ?: [], glob($root.'/bin/*.php') ?: [], glob($root.'/public/*.php') ?: []);
foreach (array_unique($php) as $f) { $o=[]; exec('php -l '.escapeshellarg($f).' 2>&1', $o, $rc); check($rc === 0, 'lint '.substr($f, strlen($root)+1)); }

$markers = [
  'app/google_bot.php' => ['addScriptOnNewDocument','checkPresence','webRequestAuthProvider'],
  'app/identity.php' => ['canvas_data','observed_canvas_hash','profile_warmup'],
  'app/core.php' => ['csp_nonce','maps.google.com.br'],
  'app/geo.php' => ['geo_uf_name','exit_ip'],
  'public/index.php' => ["'health'=>", 'dispatch_run', 'nonce='],
];
foreach ($markers as $rel => $ns) { $s = @file_get_contents($root.'/'.$rel) ?: ''; foreach ($ns as $n) check(str_contains($s, $n), "marcador $rel"); }

try {
    $d = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $t = $d === 'mysql' ? array_column(db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM), 0)
                        : array_column(db()->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(), 'name');
    foreach (['review_proofs','profile_warmup','content_drafts','dispatch_log','profile_sessions'] as $x) check(in_array($x, $t, true), "tabela $x");
    $cols = $d === 'mysql' ? array_column(db()->query('SHOW COLUMNS FROM reviews')->fetchAll(), 'Field')
                           : array_column(db()->query('PRAGMA table_info(reviews)')->fetchAll(), 'name');
    check(in_array('profile_id', $cols, true), 'coluna reviews.profile_id');
} catch (Throwable $e) { check(false, 'banco: '.$e->getMessage()); }

require_once $root.'/app/permanence.php';
foreach (['permanence_seal','permanence_verify','canvas_render','warm_gate','content_draft','dispatch_action'] as $fn) check(function_exists($fn), "funcao $fn");

echo "\n".($fail ? "$fail falha(s).\n" : "Pacote íntegro.\n");
exit($fail ? 1 : 0);
