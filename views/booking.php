<?php
/** P3.1–P3.3 Pieraksta izveide: pakalpojums → ārsts → datums → laiks → apstiprinājums */
?>
<h1>Jauns pieraksts</h1>

<?php if (!empty($done)): ?>
  <div class="msg ok" role="status">
    <strong>Pieraksts ir apstiprināts.</strong>
    <dl class="summary">
      <dt>Pakalpojums</dt><dd><?= e($done['pakalpojums']) ?></dd>
      <dt>Ārsts</dt><dd><?= e($done['arsta_vards'] . ' ' . $done['arsta_uzvards']) ?></dd>
      <dt>Datums un laiks</dt><dd><?= e(fmt_dt($done['vizites_sakums'])) ?>–<?= e(fmt_time($done['vizites_beigas'])) ?></dd>
      <dt>Kabinets</dt><dd><?= e($done['kabinets']) ?></dd>
    </dl>
    <p>Apstiprinājuma paziņojums nosūtīts (prototipā – ieraksts datnē logs/pazinojumi.log).</p>
  </div>
  <p><a class="btn" href="<?= e(url('/appointments')) ?>">Mani pieraksti</a>
     <a class="btn secondary" href="<?= e(url('/booking/new')) ?>">Jauns pieraksts</a></p>
<?php return; endif; ?>

<?php if (!empty($error)): ?>
  <div class="msg err" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<ol class="steps">
  <li class="<?= $serviceId ? 'done' : 'now' ?>">1. Pakalpojums</li>
  <li class="<?= $doctorId ? 'done' : ($serviceId ? 'now' : '') ?>">2. Ārsts</li>
  <li class="<?= $date !== '' ? 'done' : ($doctorId ? 'now' : '') ?>">3. Datums</li>
  <li class="<?= $slots !== null ? 'now' : '' ?>">4. Laiks</li>
  <li>5. Apstiprinājums</li>
</ol>

<section class="card">
  <h2>1. Izvēlieties pakalpojumu</h2>
  <form method="get" action="/booking/new">
    <input type="hidden" name="as" value="<?= e($asKey) ?>">
    <select name="pakalpojums" aria-label="Pakalpojums">
      <option value="">– izvēlieties –</option>
      <?php foreach ($services as $s): ?>
        <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === $serviceId ? 'selected' : '' ?>>
          <?= e($s['nosaukums']) ?> (<?= (int) $s['ilgums_min'] ?> min)
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Tālāk</button>
  </form>
</section>

<?php if ($serviceId && $doctors): ?>
<section class="card">
  <h2>2. Izvēlieties ārstu</h2>
  <ul class="list">
    <?php foreach ($doctors as $d): ?>
      <li class="<?= (int) $d['id'] === $doctorId ? 'sel' : '' ?>">
        <a href="<?= e(url('/booking/new', ['pakalpojums' => $serviceId, 'arsts' => $d['id']])) ?>">
          <?= e($d['vards'] . ' ' . $d['uzvards']) ?></a>
        – <?= e($d['specialitate']) ?>
        <span class="muted">· tuvākais brīvais laiks: <?= $d['tuvakais'] ? e(fmt_dt($d['tuvakais'])) : '–' ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($serviceId && $doctorId): ?>
<section class="card">
  <h2>3. Izvēlieties datumu</h2>
  <form method="get" action="/booking/new">
    <input type="hidden" name="as" value="<?= e($asKey) ?>">
    <input type="hidden" name="pakalpojums" value="<?= (int) $serviceId ?>">
    <input type="hidden" name="arsts" value="<?= (int) $doctorId ?>">
    <input type="date" name="datums" value="<?= e($date) ?>" aria-label="Datums">
    <button class="btn" type="submit">Rādīt brīvos laikus</button>
  </form>
</section>
<?php endif; ?>

<?php if ($slots !== null): ?>
<section class="card">
  <h2>4. Izvēlieties laiku un apstipriniet</h2>
  <?php if (!$slots): ?>
    <p class="msg warn">Izvēlētajā datumā nav brīvu laiku.</p>
  <?php endif; ?>
  <form method="post" action="/booking/confirm">
    <?= form_fields() ?>
    <input type="hidden" name="pakalpojums_id" value="<?= (int) $serviceId ?>">
    <input type="hidden" name="arsts_id" value="<?= (int) $doctorId ?>">
    <input type="hidden" name="datums" value="<?= e($date) ?>">
    <?php if ($slots): ?>
      <fieldset class="slots">
        <legend>Brīvie laiki (<?= e(date('d.m.Y', strtotime($date))) ?>)</legend>
        <?php foreach ($slots as $s): ?>
          <label class="slot">
            <input type="radio" name="laiks_id" value="<?= (int) $s['id'] ?>">
            <?= e(fmt_time($s['sakums'])) ?>–<?= e(fmt_time($s['beigas'])) ?> · kab. <?= e($s['kabinets']) ?>
          </label>
        <?php endforeach; ?>
      </fieldset>
    <?php endif; ?>
    <p>
      <label for="piezimes">Piezīmes (neobligāti, līdz 250 simboliem)</label><br>
      <textarea id="piezimes" name="piezimes" rows="3" cols="50"><?= e($notes ?? '') ?></textarea>
    </p>
    <button class="btn" type="submit">Apstiprināt</button>
  </form>
</section>
<?php endif; ?>
