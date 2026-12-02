<?php
/** @var array $u */
$o = (int)$u['org_id'];
$m = new ProxyManager($o);
$s = $m->stats();
$rows = q('SELECT * FROM proxies WHERE org_id=? ORDER BY id DESC', [$o])->fetchAll();
?>
<?php section('Adicionar proxy residencial'); ?>
<p class="muted">O IP só corresponde à região de verdade com proxy residencial na saída.
Sem proxy, a checagem marca divergência — o que é o comportamento correto.
Cooldown de 1 hora por proxy.</p>
<?php form_start('proxy_add'); ?>
<label>IP<input name="ip" required maxlength="45" inputmode="decimal"></label>
<label>Porta<input name="port" type="number" min="1" max="65535" required></label>
<label>Usuário<input name="username" maxlength="120" autocomplete="off"></label>
<label>Senha<input name="password" type="password" maxlength="120" autocomplete="new-password"></label>
<label>Região (ex.: São Paulo, SP)<input name="region" required maxlength="120"></label>
<?php submit('Adicionar'); endsection(); ?>

<?php section('Pool'); ?>
<p class="muted"><?= (int)$s['total'] ?> cadastrados · <?= (int)$s['ativos'] ?> ativos</p>
<?php if (!$rows): ?><p class="muted">Nenhum proxy cadastrado.</p><?php endif; ?>
<?php if ($rows): table_start(['IP', 'Porta', 'Região', 'Estado', 'Último uso (UTC)', 'Ações']); ?>
<?php foreach ($rows as $r): ?>
  <tr>
    <?php cell($r['ip']); cell($r['port']); cell($r['region']); cell((int)$r['is_active'] === 1 ? 'Ativo' : 'Inativo');
          cell($r['last_used_at'] ?: '—'); ?>
    <td class="actions">
      <?php action_btn('proxy_toggle', (int)$r['id'], (int)$r['is_active'] === 1 ? 'Desativar' : 'Ativar'); ?>
      <?php action_btn('proxy_purge', (int)$r['id'], 'Remover'); ?>
    </td>
  </tr>
<?php endforeach; table_end(); endif; endsection(); ?>
