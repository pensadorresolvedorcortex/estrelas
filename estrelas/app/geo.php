<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

const GEO_EARTH_M = 6371000.0;

function geo_haversine(float $lat1, float $lng1, float $lat2, float $lng2): float {
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * GEO_EARTH_M * asin(min(1.0, sqrt($a)));
}

/** Ponto uniforme dentro do disco de raio $radiusM. Corrige o rand() sem escala do original. */
function geo_point(float $lat, float $lng, int $radiusM): array {
    $r = $radiusM * sqrt(mt_rand() / mt_getrandmax());
    $t = 2 * M_PI * (mt_rand() / mt_getrandmax());
    $dLat = ($r * cos($t)) / 111320;
    $dLng = ($r * sin($t)) / (111320 * max(0.01, cos(deg2rad($lat))));
    return ['lat' => $lat + $dLat, 'lng' => $lng + $dLng];
}

function geo_public_ip(string $ip): bool {
    return filter_var($ip, FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

function geo_normalize(string $s): string {
    $map = ['á'=>'a','à'=>'a','ã'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','í'=>'i',
            'ó'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ü'=>'u','ç'=>'c'];
    return strtr(strtolower(trim($s)), $map);
}

/** Região por IP com cache de 30 dias. Sem INSERT OR REPLACE: portátil em SQLite e MySQL. */
function geo_ip_lookup(string $ip): ?array {
    if (!geo_public_ip($ip)) return null;

    $hit = q('SELECT * FROM ip_cache WHERE ip=? AND expires_at>?', [$ip, time()])->fetch();
    if ($hit) return $hit;

    $url = 'http://ip-api.com/json/'.rawurlencode($ip)
         .'?fields=status,city,region,countryCode,isp&lang=pt-BR';
    $ctx = stream_context_create(['http' => ['timeout' => 4, 'user_agent' => 'ReviewOS/3.4']]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) return null;

    $j = json_decode($raw, true);
    if (!is_array($j) || ($j['status'] ?? '') !== 'success') return null;

    $row = [
        'ip' => $ip,
        'city' => substr((string)($j['city'] ?? ''), 0, 120),
        'region' => substr((string)($j['region'] ?? ''), 0, 8),
        'country' => substr((string)($j['countryCode'] ?? ''), 0, 2),
        'isp' => substr((string)($j['isp'] ?? ''), 0, 180),
    ];
    q('DELETE FROM ip_cache WHERE ip=?', [$ip]);
    q('INSERT INTO ip_cache(ip,city,region,country,isp,expires_at) VALUES(?,?,?,?,?,?)',
      [$ip, $row['city'], $row['region'], $row['country'], $row['isp'], time() + 2592000]);
    return $row;
}

/** true = mesma região, false = divergente, null = sem dado (IP privado ou falha). */
function geo_region_match(array $biz, ?array $ip): ?bool {
    if (!$ip) return null;
    if (($biz['country'] ?? '') !== '' && $ip['country'] !== ''
        && strcasecmp($biz['country'], $ip['country']) !== 0) return false;
    if (($biz['region_code'] ?? '') !== '' && $ip['region'] !== ''
        && strcasecmp($biz['region_code'], $ip['region']) === 0) return true;
    if (($biz['city'] ?? '') !== '' && $ip['city'] !== ''
        && geo_normalize($biz['city']) === geo_normalize($ip['city'])) return true;
    return false;
}

function geo_verdict(?bool $ipMatch, ?bool $gpsMatch): string {
    if ($ipMatch === null && $gpsMatch === null) return 'unknown';
    if ($ipMatch === true && $gpsMatch === true) return 'match';
    if ($ipMatch === false && $gpsMatch === false) return 'mismatch';
    return 'partial';
}

/**
 * Registra a checagem. Sem coordenada informada, simula dentro do raio cadastrado.
 * @return array distância, veredito e origem do GPS
 */
function geo_check(array $u, int $profileId, int $businessId, ?float $lat, ?float $lng, int $accuracy = 0): array {
    $o = (int)$u['org_id'];
    $biz = owned('businesses', $businessId, $o);
    owned('identity_profiles', $profileId, $o);

    if ($biz['latitude'] === null || $biz['longitude'] === null) {
        throw new DomainException('Cadastre latitude e longitude da empresa antes de validar a região.');
    }
    if ($lat !== null && (abs($lat) > 90 || abs($lng ?? 0.0) > 180)) {
        throw new DomainException('Coordenada fora de faixa.');
    }

    $simulated = 0;
    if ($lat === null) {
        $p = geo_point((float)$biz['latitude'], (float)$biz['longitude'], (int)$biz['radius_m']);
        $lat = $p['lat'];
        $lng = $p['lng'];
        $accuracy = random_int(10, 50);
        $simulated = 1;
    }

    $dist = (int)round(geo_haversine((float)$biz['latitude'], (float)$biz['longitude'], $lat, (float)$lng));
    $gpsMatch = $dist <= (int)$biz['radius_m'];

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $lookup = geo_ip_lookup($ip);
    $ipMatch = geo_region_match($biz, $lookup);
    $verdict = geo_verdict($ipMatch, $gpsMatch);

    q('INSERT INTO geo_checks(org_id,profile_id,business_id,ip,ip_city,ip_region,ip_country,ip_isp,
        gps_lat,gps_lng,gps_accuracy,distance_m,ip_match,gps_match,simulated,verdict,checked_at)
       VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
      [$o, $profileId, $businessId, $ip,
       $lookup['city'] ?? '', $lookup['region'] ?? '', $lookup['country'] ?? '', $lookup['isp'] ?? '',
       $lat, $lng, $accuracy, $dist,
       $ipMatch === null ? 0 : (int)$ipMatch, (int)$gpsMatch, $simulated, $verdict, now()]);

    return ['distance_m' => $dist, 'radius_m' => (int)$biz['radius_m'],
            'ip_match' => $ipMatch, 'gps_match' => $gpsMatch,
            'verdict' => $verdict, 'ip' => $ip, 'simulated' => (bool)$simulated];
}
