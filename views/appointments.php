<?php
/** P3.5, P3.6 Pierakstu apskate un atcelšana (pacients – savi pieraksti; administrators – visi) */
?>
<h1><?= $isAdmin ? 'Visi pieraksti' : 'Mani pieraksti' ?></h1>

<?php if (!empty($flash)): ?>
  <div class="msg <?= $flash[0] === 'ok' ? 'ok' : 'err' ?>" role="status"><?= e($flash[1]) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="msg err" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<?php if (!$rows): ?>
  <p class="muted">Pierakstu nav.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead>
    <tr>
      <th>Nr.</th><th>Datums un laiks</th><?php if ($isAdmin): ?><th>Pacients</th><?php endif; ?>
      <th>Ārsts</th><th>Pakalpojums</th><th>Kabinets</th><th>Statuss</th><th>Piezīmes</th><th>Darbība</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="st-<?= e($r['statuss']) ?>">
      <td><?= (int) $r['id'] ?></td>
      <td><?= e(fmt_dt($r['vizites_sakums'])) ?>–<?= e(fmt_time($r['vizites_beigas'])) ?></td>
      <?php if ($isAdmin): ?><td><?= e($r['pac_vards'] . ' ' . $r['pac_uzvards']) ?></td><?php endif; ?>
      <td><?= e($r['arsta_vards'] . ' ' . $r['arsta_uzvards']) ?></td>
      <td><?= e($r['pakalpojums']) ?></td>
      <td><?= e($r['kabinets']) ?></td>
      <td><span class="badge b-<?= e($r['statuss']) ?>"><?= e(status_label($r['statuss'])) ?></span>
          <?php if ($r['atcelsanas_iemesls']): ?><br><small>Iemesls: <?= e($r['atcelsanas_iemesls']) ?></small><?php endif; ?></td>
      <td><?= e($r['piezimes']) ?></td>
      <td>
        <?php if ($r['statuss'] === 'aktivs'): ?>
          <form method="post" action="/appointments/<?= (int) $r['id'] ?>/cancel"
                onsubmit="return confirm('Vai tiešām atcelt šo pierakstu?');">
            <?= form_fields() ?>
            <?php if ($isAdmin): ?>
              <input type="text" name="iemesls" placeholder="Atcelšanas iemesls" aria-label="Atcelšanas iemesls" size="18">
            <?php endif; ?>
            <button class="btn danger" type="submit">Atcelt</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
