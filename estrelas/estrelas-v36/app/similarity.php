<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

/** Jaccard sobre 4-gramas de palavras normalizadas. */
function text_shingles(string $s): array {
    $w = preg_split('/\W+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($w) < 4) return [implode(' ', $w)];
    $out = [];
    for ($i = 0; $i <= count($w) - 4; $i++) $out[] = implode(' ', array_slice($w, $i, 4));
    return array_values(array_unique($out));
}

function text_similarity(string $a, string $b): float {
    $x = text_shingles($a);
    $y = text_shingles($b);
    if (!$x || !$y) return 0.0;
    $inter = count(array_intersect($x, $y));
    $union = count(array_unique(array_merge($x, $y)));
    return $union ? $inter / $union : 0.0;
}

/** Maior similaridade contra as últimas N avaliações da empresa. */
function business_max_similarity(int $orgId, int $businessId, string $body, int $n = 20): float {
    $max = 0.0;
    $rows = q('SELECT body FROM content_drafts WHERE org_id=? AND business_id=? ORDER BY id DESC LIMIT '.$n,
              [$orgId, $businessId])->fetchAll();
    foreach ($rows as $r) {
        $s = text_similarity($body, (string)$r['body']);
        if ($s > $max) $max = $s;
    }
    return $max;
}
