<?php
/** @var array $u */
$o = (int)$u['org_id'];
$st = watch_stats($o);
$rows = q('SELECT p.*, b.name business FROM identity_profiles p
           JOIN businesses b ON b.id=p.business_id AND b.org_id=p.org_id
           WHERE p.org_id=? ORDER BY p.id DESC', [$o])->fetchAll();
$watching = q("SELECT w.*, p.label, b.name business FROM review_watch w
               JOIN identity_profiles p ON p.id=(SELECT profile_id FROM reviews WHERE id=w.review_id)
               JOIN reviews r ON r.id=w.review_id
               JOIN businesses b ON b.id=r.business_id
               WHERE w.org_id=? ORDER BY w.id DESC LIMIT 30", [$o])->fetchAll();
?>
<?php section('Sobrevivência'); ?>
<p class="muted"><?= (int)$st['presentes'] ?> presentes · <?= (int)$st['ausentes'] ?> ausentes ·
   <?= (int)$st['pendentes'] ?> em verificação. Ausência congela a conta por 48 h.</p>

<?php section('Confiança por conta'); ?>
<p class="muted">Piso 55; 70 para empresa de tráfego alto. Abaixo do piso o disparo é recusado.</p>

<?php foreach ($rows as $p):
    $b = trust_breakdown($p);
    $t = array_sum($b);
    $w = (int)$p['watched']; $s = (int)$p['survived'];
    $tx = $w ? round(100 * $s / max(1, $w)) : null;
?>
<article class="card">
  <h3><?= e($p['label']) ?> · <?= e($p['business']) ?></h3>
  <p class="muted">confiança <strong><?= (int)$t ?></strong>/100 ·
     sobrevivência <?= $tx === null ? 'sem amostra' : $tx.'% ('.$s.'/'.$w.')' ?> ·
     <?= $p['frozen_until'] && strtotime($p['frozen_until'].' UTC') > time() ? 'congelado até '.e($p['frozen_until']) : 'livre' ?></p>
  <p class="muted">perfil <?= (int)$b['perfil'] ?> · histórico <?= (int)$b['historico'] ?> ·
     sessão <?= (int)$b['sessao'] ?> · digital <?= (int)$b['digital'] ?> ·
     idade <?= (int)$b['idade'] ?> · sobrevivência <?= (int)$b['sobrevivencia'] ?></p>
</article>
<?php endforeach; endsection(); ?>

<?php section('Vigia'); ?>
<?php if ($watching): table_start(['Perfil', 'Empresa', 'Marco', 'Vencimento', 'Resultado']); ?>
<?php foreach ($watching as $r): ?>
  <tr><?php cell($r['label']); cell($r['business']); cell($r['checkpoint']);
        cell($r['due_at']); cell($r['result']); ?></tr>
<?php endforeach; table_end(); endif; endsection(); ?>
