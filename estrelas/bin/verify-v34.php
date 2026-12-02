<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
$fail = 0;

function check(bool $ok, string $label): void {
    global $fail;
    echo ($ok ? 'PASS ' : 'FAIL ').$label."\n";
    if (!$ok) $fail++;
}

$php = array_merge(
    glob($root.'/app/*.php') ?: [],
    glob($root.'/bin/*.php') ?: [],
    glob($root.'/public/*.php') ?: []
);
foreach (array_unique($php) as $f) {
    $out = [];
    exec('php -l '.escapeshellarg($f).' 2>&1', $out, $rc);
    check($rc === 0, 'lint '.substr($f, strlen($root) + 1));
}

foreach (['public/assets/app.js', 'public/assets/fingerprint.js', 'public/assets/geo.js'] as $js) {
    if (!is_file($root.'/'.$js)) { check(false, 'ausente '.$js); continue; }
    $out = [];
    exec('node --check '.escapeshellarg($root.'/'.$js).' 2>&1', $out, $rc);
    check($rc === 0, 'sintaxe '.$js);
}

$expect = [
    'app/core.php' => ["connect-src 'self'", 'geolocation=(self)', 'identity_profiles'],
    'app/schema.php' => ['identity_migrate($p)'],
    'app/actions.php' => ['identity_action(', 'latitude,longitude,radius_m'],
    'public/index.php' => ["'identities'=>", 'identity-view.php', 'assets/geo.js'],
];
foreach ($expect as $rel => $needles) {
    $src = @file_get_contents($root.'/'.$rel) ?: '';
    foreach ($needles as $n) check(str_contains($src, $n), "patch $rel ← $n");
}

try {
    $drv = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $tables = $drv === 'mysql'
        ? array_column(db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM), 0)
        : array_column(db()->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(), 'name');
    foreach (['identity_profiles','profile_history','fingerprints','geo_checks','ip_cache','proxies'] as $t) {
        check(in_array($t, $tables, true), "tabela $t");
    }
} catch (Throwable $e) {
    check(false, 'banco: '.$e->getMessage());
}

require_once $root.'/app/identity.php';
foreach (['identity_score','fingerprint_consistent','geo_haversine','geo_point','geo_verdict'] as $fn) {
    check(function_exists($fn), "função $fn");
}

$p = geo_point(-23.55052, -46.633308, 500);
$d = geo_haversine(-23.55052, -46.633308, $p['lat'], $p['lng']);
check($d <= 520, sprintf('GPS dentro do raio (%.0f m)', $d));

$cat = fingerprint_catalog();
check(count($cat) >= 6, 'catálogo com 6 dispositivos');
foreach ($cat as $k => $dev) {
    $v = fingerprint_consistent($dev + ['canvas_hash' => str_repeat('a', 64)]);
    check($v['ok'], "catálogo coerente: $k".($v['ok'] ? '' : ' — '.implode(' ', $v['issues'])));
}

$bad = ['user_agent' => $cat['iphone15']['user_agent'], 'platform' => 'Win32',
        'viewport_w' => 393, 'viewport_h' => 852, 'screen_w' => 393, 'screen_h' => 852,
        'color_depth' => 24, 'pixel_ratio' => 1.0, 'canvas_hash' => str_repeat('a', 64),
        'webgl_vendor' => 'x', 'webgl_renderer' => 'y', 'timezone' => 'America/Sao_Paulo'];
check(!fingerprint_consistent($bad)['ok'], 'detecta iPhone com platform de Windows');

echo "\n".($fail ? "$fail falha(s).\n" : "Tudo verificado.\n");
exit($fail ? 1 : 0);
