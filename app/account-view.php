<?php
/** @var array $u */
$o = (int)$u['org_id'];
$rows = q("SELECT d.*, c.body, c.rating, c.business_id, b.name business, b.traffic_tier
           FROM dispatch_log d JOIN content_drafts c ON c.id=d.draft_id AND c.org_id=d.org_id
           JOIN businesses b ON b.id=c.business_id AND b.org_id=d.org_id
           WHERE d.org_id=? ORDER BY d.id DESC LIMIT 60",[$o])->fetchAll();
$profiles = q("SELECT p.*, w.step FROM identity_profiles p LEFT JOIN profile_warmup w ON w.profile_id=p.id AND w.org_id=p.org_id
               WHERE p.org_id=? AND p.status<>'blocked' ORDER BY p.id",[$o])->fetchAll();
?>
<?php section('Compor texto'); form_start('dispatch_plan'); ?>
<?php select_rows('business_id','Empresa',$businesses); ?>
<label>Nota<select name="rating"><?php for($i=5;$i>=1;$i--) echo '<option>'.$i.'</option>'; ?></select></label>
<?php submit('Gerar rascunho'); endsection(); ?>

<?php section('Fila'); ?>
<p class="muted">O disparo abre o navegador com a digital do perfil e o proxy. IP de saída é conferido antes de publicar.</p>
<?php table_start(['Empresa','Nota','Status','Detalhe','Ação']); ?>
<?php foreach ($rows as $r): ?>
  <tr><?php cell($r['business']); cell($r['rating']); cell($r['status']); cell($r['detail']); ?>
  <td>
  <?php if ($r['status'] !== 'sent'): ?>
    <form method="post"><?= csrf_input() ?><input type="hidden" name="action" value="dispatch_run">
    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <select name="profile_id" required><option value="">Perfil</option>
    <?php foreach ($profiles as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['label']) ?> (<?= e($p['step'] ?? '—') ?>)</option><?php endforeach; ?>
    </select><button class="primary">Enviar</button></form>
    <?php action_btn('dispatch_drop',(int)$r['id'],'Descartar'); ?>
  <?php endif; ?>
  </td></tr>
<?php endforeach; table_end(); endsection(); ?>
