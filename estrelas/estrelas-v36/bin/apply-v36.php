<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
$fail = 0;

const MANAGED = ['app/schema.php', 'app/identity.php', 'app/dispatch.php',
                 'app/content.php', 'app/google_bot.php', 'public/index.php'];

function patch(string $rel, string $marker, string $from, string $to, string $label): void {
    global $root, $fail;
    $path = $root.'/'.$rel;
    if (!is_file($path)) { echo "FAIL   $label — ausente\n"; $fail++; return; }
    $src = file_get_contents($path);
    if ($src === false) { echo "FAIL   $label — ilegível\n"; $fail++; return; }
    if (str_contains($src, $marker)) { echo "SKIP   $label — já aplicado\n"; return; }
    if (substr_count($src, $from) !== 1) {
        echo "FAIL   $label — âncora ambígua\n"; $fail++; return;
    }
    if (!is_file($path.'.v36bak')) copy($path, $path.'.v36bak');
    if (file_put_contents($path, str_replace($from, $to, $src)) === false) {
        echo "FAIL   $label — escrita\n"; $fail++; return;
    }
    echo "OK     $label\n";
}

if (in_array('--revert', $argv, true)) {
    $n = 0;
    foreach (MANAGED as $rel) {
        if (is_file($root.'/'.$rel.'.v36bak') && rename($root.'/'.$rel.'.v36bak', $root.'/'.$rel)) {
            echo "REVERT $rel\n"; $n++;
        }
    }
    exit($n ? 0 : 1);
}

if (!str_contains((string)@file_get_contents($root.'/app/dispatch.php'), 'claimed_at')) {
    echo "ABORT: V3.5.2 não detectada.\n"; exit(2);
}

// Schema.
patch('app/schema.php', 'schema-v36.php', 'require_once __DIR__.\'/schema-v35.php\';',
    "require_once __DIR__.'/schema-v35.php';\nrequire_once __DIR__.'/schema-v36.php';",
    'schema: require v3.6');
patch('app/schema.php', 'trust_migrate($p)', ' warmup_migrate($p);',
    " warmup_migrate($p);\n trust_migrate($p);", 'schema: migração v3.6');

// Perfil nasce com dispositivo gerado e único.
patch('app/identity.php', 'device_generate', '$dev = fingerprint_pick((string)$biz[\'region_code\']);',
    '$dev = device_generate($o, (string)$biz[\'region_code\']);', 'create: gerador de dispositivo');

patch('app/identity.php', 'dev[\'canvas_hash\']', 'str_repeat(\'0\', 64), $dev[\'webgl_vendor\']',
    '$dev[\'canvas_hash\'], $dev[\'webgl_vendor\']', 'create: canvas sintético único');

// Coleta guarda o hash observado sem sobrescrever o sintético.
patch('app/identity.php', 'observed_canvas_hash', 'canvas_hash=?,webgl_vendor=?',
    'observed_canvas_hash=?,webgl_vendor=?', 'capture: não sobrescrever canvas');

patch('app/identity.php', '\'canvas_hash\' => strtolower', '\'canvas_hash\' => strtolower(substr(field(\'canvas_hash\', 64), 0, 64)),',
    '\'observed_canvas_hash\' => strtolower(substr(field(\'canvas_hash\', 64), 0, 64)),',
    'capture: renomear campo');

// Pré-voo substitui o portão antigo.
patch('app/dispatch.php', 'preflight', trim(<<<'TXT'
        $gate = warm_gate($p);
        if (!$gate['ok']) {
            q("UPDATE dispatch_log SET status='blocked', detail=? WHERE id=? AND org_id=?",
              [implode(', ', $gate['reasons']), $id, $o]);
            return 'dispatch';
        }
TXT), trim(<<<'TXT'
        $gate = preflight($p, $biz);
        if (!$gate['ok']) {
            q("UPDATE dispatch_log SET status='blocked', detail=? WHERE id=? AND org_id=?",
              [implode(', ', $gate['reasons']), $id, $o]);
            return 'dispatch';
        }
TXT), 'dispatch: pré-voo');

patch('app/dispatch.php', 'preflight.php', 'require_once __DIR__.\'/ProxyManager.php\';',
    "require_once __DIR__.'/ProxyManager.php';\nrequire_once __DIR__.'/preflight.php';",
    'dispatch: require do pré-voo');

// Empresa precisa de tier.
patch('public/index.php', 'traffic_tier', "input('radius_m','Raio de tolerância (m)','number');submit();endsection();}",
    "input('radius_m','Raio de tolerância (m)','number');echo '<label>Tráfego<select name=\"traffic_tier\"><option value=\"baixo\">Baixo</option><option value=\"medio\" selected>Médio</option><option value=\"alto\">Alto</option></select></label>';submit();endsection();}",
    'index: campo de tráfego');

patch('app/actions.php', 'traffic_tier', "\$radius=(int)field('radius_m',6); if(\$radius<50||\$radius>20000) \$radius=800;",
    "\$radius=(int)field('radius_m',6); if(\$radius<50||\$radius>20000) \$radius=800; \$tier=field('traffic_tier',8); if(!in_array(\$tier,['baixo','medio','alto'],true)) \$tier='medio';",
    'actions: validar tier');

patch('app/actions.php', 'traffic_tier)', 'strtoupper(field(\'country\',2))?:\'BR\',$lat===\'\'?null:(float)$lat,$lng===\'\'?null:(float)$lng,$radius]);',
    'strtoupper(field(\'country\',2))?:\'BR\',$lat===\'\'?null:(float)$lat,$lng===\'\'?null:(float)$lng,$radius,$tier]);',
    'actions: gravar tier');

patch('app/actions.php', 'radius_m) VALUES', 'review_url,address,city,region_code,country,latitude,longitude,radius_m) VALUES(?,?,?,?,?,?,?,?,?,?)',
    'review_url,address,city,region_code,country,latitude,longitude,radius_m,traffic_tier) VALUES(?,?,?,?,?,?,?,?,?,?,?)',
    'actions: coluna tier');

// Similaridade na composição.
patch('app/content.php', 'business_max_similarity', trim(<<<'TXT'
    $made = content_compose($ctx) ?? content_compose($ctx, false);
TXT), trim(<<<'TXT'
    $made = null;
    for ($i = 0; $i < 3; $i++) {
        $try = content_compose($ctx) ?? content_compose($ctx, false);
        if (!$try) break;
        if (business_max_similarity($o, $businessId, $try['body']) <= 0.55) { $made = $try; break; }
        $made = $try;
    }
TXT), 'content: guarda de similaridade');

patch('app/content.php', 'similarity.php', 'require_once __DIR__.\'/core.php\';',
    "require_once __DIR__.'/core.php';\nrequire_once __DIR__.'/similarity.php';",
    'content: require similaridade');

// Avaliação entra no vigia.
patch('app/dispatch.php', 'watch_schedule', trim(<<<'TXT'
            } catch (Throwable $e) {
                error_log('review auto: '.$e->getMessage());
            }
TXT), trim(<<<'TXT'
                $rid = (int)db()->lastInsertId();
                watch_schedule($o, $rid);
            } catch (Throwable $e) {
                error_log('review auto: '.$e->getMessage());
            }
TXT), 'dispatch: agendar vigia');

patch('app/dispatch.php', 'watch.php', 'require_once __DIR__.\'/preflight.php\';',
    "require_once __DIR__.'/preflight.php';\nrequire_once __DIR__.'/watch.php';",
    'dispatch: require vigia');

// Ação humana de verificação.
patch('app/dispatch.php', 'watch_apply', trim(<<<'TXT'
    if ($a === 'dispatch_drop') {
TXT), trim(<<<'TXT'
    if ($a === 'watch_now') {
        $wid = (int)field('id');
        $w = q('SELECT w.*, r.body, r.business_id, b.review_url
                FROM review_watch w JOIN reviews r ON r.id=w.review_id AND r.org_id=w.org_id
                JOIN businesses b ON b.id=r.business_id
                WHERE w.id=? AND w.org_id=?', [$wid, $o])->fetch();
        if (!$w) throw new DomainException('Marco não encontrado.');
        require_once __DIR__.'/google_bot.php';
        $r = (new GoogleBot($o))->checkPresence((int)$w['profile_id'], (string)$w['review_url'], (string)$w['body']);
        watch_apply($w, $r['result'], $r['note'] ?? '');
        return 'health';
    }

    if ($a === 'dispatch_drop') {
TXT), 'dispatch: verificar agora');

// Página de saúde.
patch('public/index.php', "'health'=>", "'dispatch'=>'Disparo',",
    "'dispatch'=>'Disparo','health'=>'Saúde',", 'index: página saúde');
patch('public/index.php', "'⇥','◉'", "'⇥','◉'", "'⇥','◉'", 'noop');
patch('public/index.php', 'health-view.php', "case 'dispatch': require __DIR__.'/../app/account-view.php'; break;",
    "case 'dispatch': require __DIR__.'/../app/account-view.php'; break;\ncase 'health': require __DIR__.'/../app/health-view.php'; break;",
    'index: caso saúde');
patch('public/index.php', 'preflight.php', 'require __DIR__.\'/../app/dispatch.php\';',
    "require __DIR__.'/../app/dispatch.php'; require __DIR__.'/../app/health-view.php';",
    'index: require saúde');

echo "\n".($fail ? "$fail falha(s).\n" : "V3.6 aplicada.\n");
exit($fail ? 1 : 0);
