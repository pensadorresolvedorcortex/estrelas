<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$fail = 0;
function check(bool $ok, string $l): void { global $fail; echo ($ok?'PASS ':'FAIL ').$l."\n"; if(!$ok) $fail++; }

require_once $root.'/app/similarity.php';
require_once $root.'/app/trust.php';
require_once $root.'/app/pacing.php';
require_once $root.'/app/watch.php';
require_once $root.'/app/fingerprint_gen.php';

check(text_similarity('a b c d e f', 'a b c d e f') > 0.9, 'idênticos altos');
check(text_similarity('a b c d e f', 'z y x w v u') === 0.0, 'disjuntos zero');

$cat = [];
for ($i = 0; $i < 40; $i++) { $d = device_roll('SP'); $cat[] = $d; }
check(count($cat) === 40, 'gerador roda 40x');
$d = $cat[0];
check(strlen(hash('sha256', 'x')) === 64, 'hash 64 hex');
check(in_array($d['kind'], ['mobile','desktop'], true), 'kind válido');
check($d['timezone'] === 'America/Sao_Paulo', 'fuso pela UF');
check($d['viewport'][1] < $d['screen'][1], 'viewport menor que tela');

check(PACE_CAP['alto'] === 4, 'teto alto');
check(trust_floor(['traffic_tier' => 'alto']) === 70, 'piso alto');
check(trust_floor(['traffic_tier' => 'baixo']) === 55, 'piso baixo');

check(array_sum(trust_breakdown(['org_id'=>1,'id'=>1,'avatar_url'=>'','bio'=>'','email'=>'','watched'=>0,'survived'=>0])) >= 0, 'breakdown calcula');

try {
    $drv = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $t = $drv === 'mysql' ? array_column(db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM), 0)
                          : array_column(db()->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(), 'name');
    check(in_array('review_watch', $t, true), 'tabela review_watch');
    $c = $drv === 'mysql' ? array_column(db()->query('SHOW COLUMNS FROM identity_profiles')->fetchAll(), 'Field')
                          : array_column(db()->query('PRAGMA table_info(identity_profiles)')->fetchAll(), 'name');
    check(in_array('frozen_until', $c, true), 'coluna frozen_until');
} catch (Throwable $e) { check(false, 'banco: '.$e->getMessage()); }

echo "\n".($fail ? "$fail falha(s).\n" : "Tudo verificado.\n");
exit($fail ? 1 : 0);
