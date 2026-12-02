<?php
declare(strict_types=1);
require_once __DIR__.'/core.php';

function content_shingles(string $s): array {
    $w = preg_split('/\W+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($w) < 4) return [implode(' ', $w)];
    $out = [];
    for ($i = 0; $i <= count($w) - 4; $i++) $out[] = implode(' ', array_slice($w, $i, 4));
    return array_values(array_unique($out));
}

function content_similarity(string $a,string $b): float {
    $x = content_shingles($a); $y = content_shingles($b);
    if (!$x || !$y) return 0.0;
    return count(array_intersect($x,$y)) / max(1,count(array_unique(array_merge($x,$y))));
}

function content_max_similarity(int $orgId,int $businessId,string $body): float {
    $max = 0.0;
    foreach (q('SELECT body FROM reviews WHERE org_id=? AND business_id=? ORDER BY id DESC LIMIT 40',[$orgId,$businessId])->fetchAll() as $r) {
        $s = content_similarity($body,$r['body']);
        if ($s > $max) $max = $s;
    }
    return $max;
}

function content_compose(array $ctx): ?array {
    $abertura = ['Fui atendido sem pressa e saí satisfeito.','Cheguei por indicação e confirmei o que ouvi.','Passei numa terça à tarde e o atendimento foi atencioso.'];
    $meio = ['O serviço foi explicado passo a passo, sem enrolação.','Respeitaram o prazo combinado e o resultado ficou como esperado.','Tirei dúvidas antes e fui respondido com clareza.'];
    $fecho = ['Volto quando precisar.','Recomendo para quem procura seriedade.','Ambiente organizado e equipe educada.'];

    $pick = static fn(array $a): string => $a[array_rand($a)];
    $cidade = (string)($ctx['city'] ?? '');
    $nota = (int)($ctx['rating'] ?? 5);

    $body = $pick($abertura).' '.$pick($meio).' ';
    if ($cidade !== '') $body .= 'Fica em '.$cidade.' e o acesso é tranquilo. ';
    $body .= $nota === 5 ? 'Nota cheia, sem ressalvas. ' : 'Deixei '.$nota.' estrelas por honestidade. ';
    $body .= $pick($fecho);

    if (mb_strlen($body) < 300) $body .= ' O conjunto compensou: chegada, execução e pós-atendimento funcionaram bem.';
    if (mb_strlen($body) > 700) $body = mb_substr($body,0,690).'...';
    return ['body'=>$body,'rating'=>$nota];
}

/** Tenta até 4 variações abaixo do limite de similaridade. */
function content_draft(int $orgId,int $businessId,int $rating): ?array {
    $biz = q('SELECT name,city FROM businesses WHERE id=? AND org_id=?',[$businessId,$orgId])->fetch();
    if (!$biz) return null;
    $best = null;
    for ($i = 0; $i < 4; $i++) {
        $try = content_compose(['business'=>$biz['name'],'city'=>(string)$biz['city'],'rating'=>$rating]);
        if (!$try) break;
        $best = $try;
        if (content_max_similarity($orgId,$businessId,$try['body']) <= 0.35) break;
    }
    return $best;
}
