<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

/** Cada entrada é um pacote fechado: UA, tela, DPR, GPU, cores e memória da mesma máquina. */
function fingerprint_catalog(): array {
    return [
        'iphone15' => [
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1',
            'platform' => 'iPhone', 'viewport' => [393, 852], 'screen' => [393, 852],
            'color_depth' => 24, 'pixel_ratio' => 3.0,
            'webgl_vendor' => 'Apple Inc.', 'webgl_renderer' => 'Apple GPU',
            'language' => 'pt-BR', 'cores' => 6, 'memory' => 8, 'kind' => 'mobile',
        ],
        'galaxy_s24' => [
            'user_agent' => 'Mozilla/5.0 (Linux; Android 14; SM-S921B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36',
            'platform' => 'Linux armv8l', 'viewport' => [412, 915], 'screen' => [412, 915],
            'color_depth' => 24, 'pixel_ratio' => 2.625,
            'webgl_vendor' => 'ARM', 'webgl_renderer' => 'Mali-G715',
            'language' => 'pt-BR', 'cores' => 8, 'memory' => 8, 'kind' => 'mobile',
        ],
        'pixel_8a' => [
            'user_agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8a) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36',
            'platform' => 'Linux armv8l', 'viewport' => [412, 892], 'screen' => [412, 892],
            'color_depth' => 24, 'pixel_ratio' => 2.625,
            'webgl_vendor' => 'ARM', 'webgl_renderer' => 'Mali-G715-Immortalis',
            'language' => 'pt-BR', 'cores' => 9, 'memory' => 8, 'kind' => 'mobile',
        ],
        'win11_chrome' => [
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'platform' => 'Win32', 'viewport' => [1536, 864], 'screen' => [1920, 1080],
            'color_depth' => 24, 'pixel_ratio' => 1.25,
            'webgl_vendor' => 'Google Inc. (NVIDIA)',
            'webgl_renderer' => 'ANGLE (NVIDIA, NVIDIA GeForce GTX 1650 Direct3D11 vs_5_0 ps_5_0, D3D11)',
            'language' => 'pt-BR', 'cores' => 8, 'memory' => 8, 'kind' => 'desktop',
        ],
        'win10_edge' => [
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36 Edg/126.0.0.0',
            'platform' => 'Win32', 'viewport' => [1280, 720], 'screen' => [1366, 768],
            'color_depth' => 24, 'pixel_ratio' => 1.0,
            'webgl_vendor' => 'Google Inc. (Intel)',
            'webgl_renderer' => 'ANGLE (Intel, Intel(R) UHD Graphics 620 Direct3D11 vs_5_0 ps_5_0, D3D11)',
            'language' => 'pt-BR', 'cores' => 4, 'memory' => 8, 'kind' => 'desktop',
        ],
        'macbook_air' => [
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15',
            'platform' => 'MacIntel', 'viewport' => [1280, 720], 'screen' => [1440, 900],
            'color_depth' => 30, 'pixel_ratio' => 2.0,
            'webgl_vendor' => 'Apple Inc.', 'webgl_renderer' => 'Apple M2',
            'language' => 'pt-BR', 'cores' => 8, 'memory' => 8, 'kind' => 'desktop',
        ],
    ];
}

function fingerprint_timezone(string $regionCode): string {
    return match (strtoupper($regionCode)) {
        'AC' => 'America/Rio_Branco', 'AM' => 'America/Manaus', 'MT' => 'America/Cuiaba',
        'MS' => 'America/Campo_Grande', 'RO' => 'America/Porto_Velho', 'RR' => 'America/Boa_Vista',
        'AP' => 'America/Belem', 'PA' => 'America/Belem', 'TO' => 'America/Araguaina',
        'MA', 'PI', 'CE', 'RN', 'PB' => 'America/Fortaleza',
        'PE' => 'America/Recife', 'AL', 'SE' => 'America/Maceio', 'BA' => 'America/Bahia',
        default => 'America/Sao_Paulo',
    };
}

function fingerprint_pick(string $regionCode, bool $mobileOnly = false): array {
    $cat = fingerprint_catalog();
    if ($mobileOnly) {
        $cat = array_filter($cat, static fn(array $d): bool => $d['kind'] === 'mobile');
    }
    $key = array_rand($cat);
    $d = $cat[$key];
    $d['device'] = $key;
    $d['timezone'] = fingerprint_timezone($regionCode);
    return $d;
}

/** Consistência interna: iPhone com UA de Windows é incoerência óbvia. */
function fingerprint_consistent(array $f): array {
    $issues = [];
    $ua = (string)($f['user_agent'] ?? '');

    $family = match (true) {
        str_contains($ua, 'iPhone') => 'iPhone',
        str_contains($ua, 'Android') => 'android',
        str_contains($ua, 'Windows NT') => 'Win32',
        str_contains($ua, 'Macintosh') => 'MacIntel',
        default => 'unknown',
    };
    $platform = (string)($f['platform'] ?? '');

    if ($family === 'unknown') $issues[] = 'User-Agent não reconhecido.';
    if ($family === 'android' && !str_starts_with($platform, 'Linux')) {
        $issues[] = 'UA Android com platform inconsistente.';
    }
    if (in_array($family, ['iPhone', 'Win32', 'MacIntel'], true) && $platform !== $family) {
        $issues[] = 'User-Agent não corresponde ao platform.';
    }

    if (!in_array((int)($f['color_depth'] ?? 0), [24, 30], true)) $issues[] = 'colorDepth improvável.';

    $dpr = (float)($f['pixel_ratio'] ?? 0);
    if ($dpr < 1 || $dpr > 4) $issues[] = 'devicePixelRatio fora de faixa.';
    if ($family === 'iPhone' && $dpr < 2) $issues[] = 'iPhone com DPR baixo.';
    if ($family === 'Win32' && $dpr > 2) $issues[] = 'Windows com DPR de retina.';

    if ((int)($f['viewport_w'] ?? 0) > (int)($f['screen_w'] ?? 0)
        || (int)($f['viewport_h'] ?? 0) > (int)($f['screen_h'] ?? 0)) {
        $issues[] = 'Viewport maior que a tela.';
    }
    if (!in_array((string)($f['timezone'] ?? ''), timezone_identifiers_list(), true)) {
        $issues[] = 'Fuso horário inválido.';
    }
    if (strlen((string)($f['canvas_hash'] ?? '')) !== 64) $issues[] = 'Hash de canvas ausente ou malformado.';
    if (($f['webgl_vendor'] ?? '') === '' || ($f['webgl_renderer'] ?? '') === '') $issues[] = 'WebGL não coletado.';

    return ['ok' => $issues === [], 'issues' => $issues];
}

function fingerprint_get(int $profileId, int $orgId): ?array {
    return q('SELECT * FROM fingerprints WHERE profile_id=? AND org_id=?', [$profileId, $orgId])->fetch() ?: null;
}
