<?php
declare(strict_types=1);
/**
 * Aplica os patches da V3.4. Idempotente, com backup .bak e rollback.
 * Uso: php bin/apply-v34.php [--revert]
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
$revert = in_array('--revert', $argv, true);
$fail = 0;

function patch(string $rel, string $marker, string $from, string $to, string $label): void {
    global $root, $fail;

    $path = $root.'/'.$rel;
    if (!is_file($path)) { echo "FAIL   $label — arquivo ausente\n"; $fail++; return; }

    $src = file_get_contents($path);
    if ($src === false) { echo "FAIL   $label — ilegível\n"; $fail++; return; }

    if (str_contains($src, $marker)) { echo "SKIP   $label — já aplicado\n"; return; }

    $n = substr_count($src, $from);
    if ($n !== 1) { echo "FAIL   $label — âncora com $n ocorrência(s)\n"; $fail++; return; }

    if (!is_file($path.'.bak')) copy($path, $path.'.bak');
    if (file_put_contents($path, str_replace($from, $to, $src)) === false) {
        echo "FAIL   $label — falha de escrita\n"; $fail++; return;
    }
    echo "OK     $label\n";
}

if ($revert) {
    $n = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $f) {
        if ($f->isFile() && str_ends_with($f->getFilename(), '.bak')) {
            $orig = substr($f->getPathname(), 0, -4);
            if (rename($f->getPathname(), $orig)) { echo 'REVERT '.substr($orig, strlen($root) + 1)."\n"; $n++; }
        }
    }
    echo "\n$n arquivo(s) restaurado(s).\n";
    exit($n ? 0 : 1);
}

// 1. Cabeçalhos: liberar fetch e geolocalização.
patch('app/core.php', "connect-src 'self'", trim(<<<'TXT'
img-src 'self' data:; font-src 'self'; form-action 'self';
TXT), trim(<<<'TXT'
img-src 'self' data: https:; font-src 'self'; connect-src 'self'; form-action 'self';
TXT), 'CSP: connect-src e imagens externas');

patch('app/core.php', 'geolocation=(self)', 'geolocation=()', 'geolocation=(self)',
    'Permissions-Policy: geolocalização');

// 2. owned() precisa conhecer identity_profiles.
patch('app/core.php', 'identity_profiles',
    "['businesses','clients','invites','reviews','users','campaigns']",
    "['businesses','clients','invites','reviews','users','campaigns','identity_profiles']",
    'owned(): whitelist de tabela');

// 3. Migração ligada ao schema.
patch('app/schema.php', 'schema-v34.php', 'require_once __DIR__.\'/monitor.php\';',
    "require_once __DIR__.'/monitor.php';\nrequire_once __DIR__.'/schema-v34.php';",
    'schema: require da migração');

patch('app/schema.php', 'identity_migrate($p)', ' monitor_migrate($p);',
    " monitor_migrate($p);\n identity_migrate($p);", 'schema: chamada da migração');

// 4. Actions: requires e roteamento.
patch('app/actions.php', 'identity.php', 'require_once __DIR__.\'/monitor.php\';',
    "require_once __DIR__.'/monitor.php';\nrequire_once __DIR__.'/identity.php';\nrequire_once __DIR__.'/proxy.php';",
    'actions: requires');

patch('app/actions.php', 'identity_action(', 'if(str_starts_with($action,\'monitor_\')) return monitor_action($u,$action);',
    "if(str_starts_with($action,'monitor_')) return monitor_action($u,$action);\n if(str_starts_with($action,'identity_')) return identity_action($u,$action);\n if(str_starts_with($action,'proxy_')) return proxy_action($u,$action);",
    'actions: roteamento');

// 5. Empresa com endereço e coordenadas.
patch('app/actions.php', 'latitude,longitude,radius_m', trim(<<<'TXT'
case 'business': admin($u); $url=required('review_url',1000); if(!review_url($url)) throw new DomainException('Informe um link HTTPS do Google.'); q('INSERT INTO businesses(org_id,name,review_url) VALUES(?,?,?)',[$o,required('name',180),$url]); return 'businesses';
TXT), trim(<<<'TXT'
case 'business': admin($u); $url=required('review_url',1000); if(!review_url($url)) throw new DomainException('Informe um link HTTPS do Google.'); $lat=field('latitude',20); $lng=field('longitude',20); if($lat!==''&&!is_numeric($lat)) throw new DomainException('Latitude inválida.'); if($lng!==''&&!is_numeric($lng)) throw new DomainException('Longitude inválida.'); if(($lat==='')!==($lng==='')) throw new DomainException('Informe latitude e longitude juntas.'); if($lat!==''&&(abs((float)$lat)>90||abs((float)$lng)>180)) throw new DomainException('Coordenada fora de faixa.'); $radius=(int)field('radius_m',6); if($radius<50||$radius>20000) $radius=800; q('INSERT INTO businesses(org_id,name,review_url,address,city,region_code,country,latitude,longitude,radius_m) VALUES(?,?,?,?,?,?,?,?,?,?)',[$o,required('name',180),$url,field('address',255),field('city',120),strtoupper(field('region_code',8)),strtoupper(field('country',2))?:'BR',$lat===''?null:(float)$lat,$lng===''?null:(float)$lng,$radius]); return 'businesses';
TXT), 'actions: empresa com geo');

// 6. index.php
patch('public/index.php', 'identity.php', trim(<<<'TXT'
require __DIR__.'/../app/core.php'; require __DIR__.'/../app/actions.php';
TXT), trim(<<<'TXT'
require __DIR__.'/../app/core.php'; require __DIR__.'/../app/actions.php'; require __DIR__.'/../app/identity.php'; require __DIR__.'/../app/proxy.php';
TXT), 'index: requires');

patch('public/index.php', "'identities'=>", "'reviews'=>'Avaliações',",
    "'reviews'=>'Avaliações','identities'=>'Identidades','proxies'=>'Proxies',", 'index: páginas novas');

patch('public/index.php', "'♟'", trim(<<<'TXT'
$icons=['◫','▦','◎','◈','↗','☆','◉','⚑','▥','♙','◇','≡','✧'];
TXT), trim(<<<'TXT'
$icons=['◫','▦','◎','◈','↗','☆','♟','⇄','◉','⚑','▥','♙','◇','≡','✧'];
TXT), 'index: ícones');

patch('public/index.php', 'identity_fingerprint', "if($_SERVER['REQUEST_METHOD']==='POST'){", trim(<<<'TXT'
if(($_POST['action']??'')==='identity_fingerprint'&&$u&&csrf_valid($_POST['csrf']??null)){ try{ fingerprint_capture($u); }catch(Throwable $ex){ header('Content-Type: application/json'); echo json_encode(['ok'=>false,'issues'=>[$ex->getMessage()]]); exit; } }
if($_SERVER['REQUEST_METHOD']==='POST'){
TXT), 'index: endpoint JSON');

patch('public/index.php', 'identity-view.php', "case 'monitor': case 'incidents': require __DIR__.'/../app/monitor-view.php'; break;", trim(<<<'TXT'
case 'identities': require __DIR__.'/../app/identity-view.php'; break;
case 'proxies': require __DIR__.'/../app/proxy-view.php'; break;
case 'monitor': case 'incidents': require __DIR__.'/../app/monitor-view.php'; break;
TXT), 'index: casos de página');

patch('public/index.php', 'radius_m', trim(<<<'TXT'
case 'businesses': if($u['role']==='admin'){section('Adicionar empresa');form_start('business');input('name','Nome da empresa');input('review_url','Link oficial de avaliação','url');submit();endsection();}
TXT), trim(<<<'TXT'
case 'businesses': if($u['role']==='admin'){section('Adicionar empresa');form_start('business');input('name','Nome da empresa');input('review_url','Link oficial de avaliação','url');input('address','Endereço');input('city','Cidade');input('region_code','UF (ex.: SP)');input('country','País (ex.: BR)');input('latitude','Latitude (ex.: -23.5505200)');input('longitude','Longitude (ex.: -46.6333080)');input('radius_m','Raio de tolerância (m)','number');submit();endsection();}
TXT), 'index: formulário de empresa');

patch('public/index.php', "['Nome','Cidade','Link']", trim(<<<'TXT'
table_start(['Nome','Link']);foreach($businesses as $r){echo '<tr>';cell($r['name']);cell($r['review_url']);echo '</tr>';}
TXT), trim(<<<'TXT'
table_start(['Nome','Cidade','Link']);foreach($businesses as $r){echo '<tr>';cell($r['name']);cell($r['city']);cell($r['review_url']);echo '</tr>';}
TXT), 'index: tabela de empresas');

patch('public/index.php', 'assets/geo.js', '<script src="assets/app.js" defer>