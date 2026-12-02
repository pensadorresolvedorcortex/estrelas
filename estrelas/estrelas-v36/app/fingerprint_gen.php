<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';
require_once __DIR__.'/fingerprint.php';

/** Tabelas de componentes plausíveis. Jitter dentro do que existe de verdade. */
function device_screens(): array {
    return [
        'mobile' => [[360, 800], [384, 854], [390, 844], [393, 852], [412, 915], [428, 926]],
        'desktop' => [[1366, 768], [1440, 900], [1536, 864], [1600, 900], [1920, 1080], [2560, 1440]],
    ];
}

function device_gpus(): array {
    return [
        ['Google Inc. (NVIDIA)', 'ANGLE (NVIDIA, NVIDIA GeForce GTX 1650 Direct3D11 vs_5_0 ps_5_0, D3D11)', 'desktop'],
        ['Google Inc. (NVIDIA)', 'ANGLE (NVIDIA, NVIDIA GeForce RTX 3060 Direct3D11 vs_5_0 ps_5_0, D3D11)', 'desktop'],
        ['Google Inc. (Intel)', 'ANGLE (Intel, Intel(R) UHD Graphics 620 Direct3D11 vs_5_0 ps_5_0, D3D11)', 'desktop'],
        ['Google Inc. (AMD)', 'ANGLE (AMD, AMD Radeon RX 580 Direct3D11 vs_5_0 ps_5_0, D3D11)', 'desktop'],
        ['Apple Inc.', 'Apple M2', 'desktop'],
        ['Apple Inc.', 'Apple GPU', 'mobile'],
        ['ARM', 'Mali-G715', 'mobile'],
        ['ARM', 'Mali-G715-Immortalis', 'mobile'],
        ['Qualcomm', 'Adreno (TM) 740', 'mobile'],
    ];
}

function device_agents(): array {
    return [
        'mobile' => [
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Linux; Android 14; SM-S921B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36',
            'Mozilla/5.0 (Linux; Android 14; Pixel 8a) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36',
        ],
        'desktop' => [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15',
        ],
    ];
}

function device_roll(string $regionCode): array {
    $gpu = device_gpus()[array_rand(device_gpus())];
    $kind = $gpu[2];

    $ua = device_agents()[$kind];
    $ua = $ua[array_rand($ua)];

    $screen = device_screens()[$kind];
    $screen = $screen[array_rand($screen)];

    $dpr = $kind === 'mobile'
        ? (float)([2.0, 2.625, 3.0][array_rand([2.0, 2.625, 3.0])])
        : (float)([1.0, 1.25, 1.5, 2.0][array_rand([1.0, 1.25, 1.5, 2.0])]);

    $platform = match (true) {
        str_contains($ua, 'iPhone') => 'iPhone',
        str_contains($ua, 'Android') => 'Linux armv8l',
        str_contains($ua, 'Macintosh') => 'MacIntel',
        default => 'Win32',
    };

    return [
        'user_agent' => $ua,
        'platform' => $platform,
        'kind' => $kind,
        'viewport' => [$screen[0], $screen[1] - random_int(60, 120)],
        'screen' => $screen,
        'color_depth' => 24,
        'pixel_ratio' => $dpr,
        'webgl_vendor' => $gpu[0],
        'webgl_renderer' => $gpu[1],
        'timezone' => fingerprint_timezone($regionCode),
        'language' => 'pt-BR',
        'cores' => $kind === 'mobile' ? random_int(6, 8) : random_int(4, 12),
        'memory' => 8,
    ];
}

/** Gera combinação única: canvas novo e tripla tela+DPR+GPU não repetida na organização. */
function device_generate(int $orgId, string $regionCode): array {
    for ($i = 0; $i < 60; $i++) {
        $d = device_roll($regionCode);
        $d['canvas_hash'] = hash('sha256', random_bytes(32));

        $triple = (int)q('SELECT COUNT(*) FROM fingerprints WHERE org_id=? AND screen_w=? AND screen_h=?
                          AND pixel_ratio=? AND webgl_renderer=?',
                         [$orgId, $d['screen'][0], $d['screen'][1], $d['pixel_ratio'], $d['webgl_renderer']])
                    ->fetchColumn();
        if ($triple === 0) return $d;
    }
    throw new DomainException('Não foi possível gerar dispositivo único. Reduza perfis por empresa.');
}

function device_duplicates(int $orgId, string $canvasHash): int {
    return (int)q('SELECT COUNT(*) FROM fingerprints WHERE org_id=? AND canvas_hash=?',
                  [$orgId, $canvasHash])->fetchColumn();
}
