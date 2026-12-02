<?php
/** @var array $u */
require_once __DIR__.'/permanence.php';
$o = (int)$u['org_id'];
$pv = permanence_verify($o);
$watch = q("SELECT w.*, r.body, r.business_id, b.name business FROM review_watch w
            JOIN reviews r ON r.id=w.review_id AND r.org_id=w.org_id
            JOIN businesses b ON b.id=r.business_id AND b.org_id=r.org_id
            WHERE w.org_id=? AND w.result='pending' ORDER BY w.due_at LIMIT 40",[$o])->fetchAll();
$proofs = q('SELECT p.*, b.name business FROM review_proofs p JOIN reviews r ON r.id=p.review_id AND r.org_id=p.org_id
             JOIN businesses b ON b.id=r.business_id WHERE p.org_id=? ORDER BY p.id DESC LIMIT 20',[$o])->fetchAll();
?>
<?php section('Integridade da prova'); ?>
<p class="<?= $pv['ok'] ? 'muted' : 'notice' ?>">
  <?= $pv['ok'] ? 'Cadeia de hash íntegra.' : 'Cadeia quebrada nos blocos: '.e(implode(', ',$pv['broken'])) ?>
</p>
<?php endsection(); ?>

<?php section('Marcos pendentes'); ?>
<?php if (!$watch): ?><p class="muted">Nenhum marco vencido.</p><?php endif; ?>
<?php foreach ($watch as $w): ?>
  <p><?= e($w['business']) ?> · <?= e($w['checkpoint']) ?> · vence <?= e($w['due_at']) ?> UTC</p>
  <?php action_btn('watch_now',(int)$w['id'],'Verificar agora'); ?>
<?php endforeach; ?>
<?php endsection(); ?>

<?php section('Recibos selados'); ?>
<?php if (!$proofs): ?><p class="muted">Nenhum recibo.</p><?php endif; ?>
<?php foreach ($proofs as $p): ?>
  <p class="muted"><?= e($p['business']) ?> · selado <?= e($p['sealed_at']) ?> · saída <?= e($p['exit_ip'] ?: '—') ?>
     · hash <code><?= e(substr($p['chain'],0,16)) ?>…</code>
     <?php if ($p['png_path'] !== '' && is_file($p['png_path'])): ?> · screenshot salvo<?php endif; ?></p>
<?php endforeach; ?>
<?php endsection(); ?>
