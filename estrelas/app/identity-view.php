<?php
/** @var array $u */
$o = (int)$u['org_id'];
$profiles = q('SELECT p.*, b.name business, b.city biz_city, b.radius_m FROM identity_profiles p
               JOIN businesses b ON b.id=p.business_id AND b.org_id=p.org_id
               WHERE p.org_id=? ORDER BY p.id DESC', [$o])->fetchAll();
?>
<?php section('Novo perfil'); form_start('identity_create'); ?>
<?php select_rows('business_id', 'Empresa', $businesses); ?>
<label>Rótulo interno<input name="label" required maxlength="80"></label>
<label>Nome exibido<input name="display_name" required maxlength="180"></label>
<label>Bio pública (mín. 40 caracteres para pontuar)<textarea name="bio" maxlength="600"></textarea></label>
<label>URL da foto<input name="avatar_url" type="url" maxlength="500"></label>
<label>E-mail<input name="email" type="email" maxlength="254"></label>
<label>Conta Google vinculada<input name="google_account" type="email" maxlength="254"></label>
<?php submit('Criar perfil'); endsection(); ?>

<?php section('Perfis, histórico e geolocalização'); ?>
<p class="muted">Score = perfil (35) + histórico local (35) + geo (30). Teto de 60 se a impressão digital for incoerente.
Verificação é interna; não há vínculo OAuth com o Google.</p>

<?php if (!$profiles): ?><p class="muted">Nenhum perfil cadastrado.</p><?php endif; ?>

<?php foreach ($profiles as $p):
    $pid = (int)$p['id'];
    $fp = fingerprint_get($pid, $o);
    $hist = q('SELECT * FROM profile_history WHERE org_id=? AND profile_id=? ORDER BY id DESC', [$o, $pid])->fetchAll();
    $geo = q('SELECT * FROM geo_checks WHERE org_id=? AND profile_id=? ORDER BY id DESC LIMIT 1', [$o, $pid])->fetch();
    $v = $fp ? fingerprint_consistent($fp) : ['ok' => false, 'issues' => ['Sem impressão digital.']];
    $coletado = $fp && (int)$fp['collected'] === 1;
?>
<article class="card">
  <h3><?= e($p['label']) ?> · <?= e($p['display_name']) ?></h3>
  <p class="muted">
    <?= e($p['business']) ?><?= $p['biz_city'] !== '' ? ' — '.e($p['biz_city']) : '' ?> ·
    status <strong><?= e($p['status']) ?></strong> ·
    score <?= (int)$p['score'] ?>/100 (<?= e(identity_level((int)$p['score'])) ?>)
  </p>
  <p class="muted">Histórico <?= count($hist) ?> · Geo <?= $geo ? e($geo['verdict']) : 'não validada' ?></p>

  <h4>Impressão digital</h4>
  <?php if ($fp): ?>
    <p class="muted"><?= $coletado ? 'Coletada deste navegador' : 'Semente do catálogo — colete para validar' ?> ·
      <?= e($fp['platform']) ?> · <?= (int)$fp['screen_w'] ?>×<?= (int)$fp['screen_h'] ?> @<?= e($fp['pixel_ratio']) ?> ·
      <?= (int)$fp['color_depth'] ?> bits · <?= e($fp['timezone']) ?></p>
    <p class="muted">GPU: <?= e($fp['webgl_vendor']) ?> / <?= e($fp['webgl_renderer']) ?></p>
    <p class="muted">Canvas: <code><?= e(substr($fp['canvas_hash'], 0, 20)) ?>…</code></p>
    <?php if (!$v['ok']): ?><div class="notice"><?= e(implode(' ', $v['issues'])) ?></div><?php endif; ?>
  <?php endif; ?>
  <form method="post" class="inline"><?= csrf_input() ?>
    <input type="hidden" name="profile_id" value="<?= $pid ?>">
    <button data-fp type="button">Coletar digital deste navegador</button>
  </form>

  <h4>Histórico local (<?= count($hist) ?>)</h4>
  <?php foreach ($hist as $h): ?>
    <p><?= e($h['place_name']) ?> — <?= e($h['city']) ?> · <?= str_repeat('★', (int)$h['rating']) ?>
       <?php if ($h['evidence_url'] !== ''): ?><a href="<?= e($h['evidence_url']) ?>" rel="noopener noreferrer">prova</a><?php endif; ?></p>
  <?php endforeach; ?>
  <?php form_start('identity_history'); ?>
  <input type="hidden" name="profile_id" value="<?= $pid ?>">
  <label>Estabelecimento<input name="place_name" required maxlength="180"></label>
  <label>Cidade<input name="city" required maxlength="120"></label>
  <label>UF<input name="region_code" maxlength="8"></label>
  <label>Nota<select name="rating"><?php for ($i = 1; $i <= 5; $i++) echo "<option>$i</option>"; ?></select></label>
  <label>Prova (URL)<input name="evidence_url" type="url" maxlength="500"></label>
  <?php submit('Registrar histórico'); ?>

  <h4>Geolocalização</h4>
  <?php if ($geo): ?>
    <p class="muted">IP <?= e($geo['ip']) ?> (<?= e($geo['ip_city'] ?: 'sem região') ?>) ·
       GPS a <?= (int)($geo['distance_m'] ?? 0) ?> m do alvo, raio <?= (int)$p['radius_m'] ?> m ·
       <?= (int)$geo['simulated'] === 1 ? 'GPS simulado' : 'GPS real' ?> · <?= e($geo['verdict']) ?></p>
  <?php endif; ?>
  <?php form_start('identity_geo'); ?>
  <input type="hidden" name="profile_id" value="<?= $pid ?>">
  <label>Latitude (vazio = simulada)<input name="gps_lat" step="0.0000001" inputmode="decimal"></label>
  <label>Longitude<input name="gps_lng" step="0.0000001" inputmode="decimal"></label>
  <label>Precisão (m)<input name="gps_accuracy" type="number" min="0" value="20"></label>
  <button type="button" data-gps>Usar GPS real deste navegador</button>
  <?php submit('Validar região'); ?>

  <div class="actions">
    <?php action_btn('identity_block', $pid, $p['status'] === 'blocked' ? 'Desbloquear' : 'Bloquear'); ?>
    <?php action_btn('identity_delete', $pid, 'Excluir'); ?>
  </div>
</article>
<?php endforeach; endsection(); ?>
