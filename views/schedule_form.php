<?php
/** P2.4 Ārsta darba grafika izveide: saglabā grafiku un izveido brīvos laikus */
$f = $form;
$days = (array) ($f['nedelas_dienas'] ?? []);
$names = [1 => 'P', 2 => 'O', 3 => 'T', 4 => 'C', 5 => 'Pk', 6 => 'S', 7 => 'Sv'];
?>
<h1>Ārstu grafiki</h1>

<?php if ($ok): ?><div class="msg ok" role="status"><?= e($ok) ?></div><?php endif; ?>
<?php if ($error): ?>
  <div class="msg err" role="alert">
    <strong><?= e($error) ?></strong>
    <?php if ($errors): ?><ul><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </div>
<?php endif; ?>

<section class="card">
  <h2>Jauns grafiks</h2>
  <form method="post" action="/admin/schedules" class="grid">
    <?= form_fields() ?>
    <label>Ārsts
      <select name="arsts_id">
        <option value="">– izvēlieties –</option>
        <?php foreach ($doctors as $d): ?>
          <option value="<?= (int) $d['id'] ?>" <?= (string) $d['id'] === (string) ($f['arsts_id'] ?? '') ? 'selected' : '' ?>><?= e($d['vards'] . ' ' . $d['uzvards']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Kabinets
      <select name="kabinets_id">
        <option value="">– izvēlieties –</option>
        <?php foreach ($rooms as $r): ?>
          <option value="<?= (int) $r['id'] ?>" <?= (string) $r['id'] === (string) ($f['kabinets_id'] ?? '') ? 'selected' : '' ?>><?= e($r['nosaukums']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Datums no <input type="date" name="datums_no" value="<?= e($f['datums_no'] ?? '') ?>"></label>
    <label>Datums līdz <input type="date" name="datums_lidz" value="<?= e($f['datums_lidz'] ?? '') ?>"></label>
    <label>Darba laika sākums <input type="time" name="laiks_no" value="<?= e($f['laiks_no'] ?? '') ?>"></label>
    <label>Darba laika beigas <input type="time" name="laiks_lidz" value="<?= e($f['laiks_lidz'] ?? '') ?>"></label>
    <label>Pieņemšanas intervāls (min) <input type="text" name="intervals_min" value="<?= e($f['intervals_min'] ?? '') ?>" size="4"></label>
    <label>Pārtraukums no <input type="time" name="partraukums_no" value="<?= e($f['partraukums_no'] ?? '') ?>"></label>
    <label>Pārtraukums līdz <input type="time" name="partraukums_lidz" value="<?= e($f['partraukums_lidz'] ?? '') ?>"></label>
    <fieldset class="days">
      <legend>Nedēļas dienas (ja nav atzīmēta neviena – visas dienas diapazonā)</legend>
      <?php foreach ($names as $n => $label): ?>
        <label><input type="checkbox" name="nedelas_dienas[]" value="<?= $n ?>" <?= in_array((string) $n, array_map('strval', $days), true) ? 'checked' : '' ?>> <?= e($label) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <div><button class="btn" type="submit">Saglabāt</button></div>
  </form>
</section>

<section class="card">
  <h2>Pēdējie grafiki</h2>
  <?php if (!$schedules): ?>
    <p class="muted">Grafiku nav.</p>
  <?php else: ?>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Nr.</th><th>Ārsts</th><th>Kab.</th><th>Datumi</th><th>Laiks</th><th>Interv.</th><th>Pārtr.</th><th>Laiki (brīvi / kopā)</th></tr></thead>
    <tbody>
    <?php foreach ($schedules as $g): ?>
      <tr>
        <td><?= (int) $g['id'] ?></td>
        <td><?= e($g['vards'] . ' ' . $g['uzvards']) ?></td>
        <td><?= e($g['kabinets']) ?></td>
        <td><?= e(date('d.m.Y', strtotime($g['datums_no']))) ?><?= $g['datums_no'] !== $g['datums_lidz'] ? '–' . e(date('d.m.Y', strtotime($g['datums_lidz']))) : '' ?></td>
        <td><?= e(fmt_time($g['laiks_no'])) ?>–<?= e(fmt_time($g['laiks_lidz'])) ?></td>
        <td><?= (int) $g['intervals_min'] ?></td>
        <td><?= $g['partraukums_no'] ? e(fmt_time($g['partraukums_no']) . '–' . fmt_time($g['partraukums_lidz'])) : '–' ?></td>
        <td><?= (int) $g['brivi'] ?> / <?= (int) $g['laiku_skaits'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</section>
