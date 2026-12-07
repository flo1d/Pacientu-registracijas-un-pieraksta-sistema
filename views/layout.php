<?php /** @var string $content */ /** @var array $user */ /** @var string $asKey */ ?>
<!DOCTYPE html>
<html lang="lv">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pacientu reģistrācijas un pieraksta sistēma – prototips</title>
<link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="top">
  <div class="brand">Pacientu reģistrācijas un pieraksta sistēma <span class="tag">prototips</span></div>
  <nav>
    <?php if ($user['role'] === 'pacients'): ?>
      <a href="<?= e(url('/booking/new')) ?>">Jauns pieraksts</a>
      <a href="<?= e(url('/appointments')) ?>">Mani pieraksti</a>
    <?php elseif ($user['role'] === 'administrators'): ?>
      <a href="<?= e(url('/admin/schedules')) ?>">Grafiki</a>
      <a href="<?= e(url('/admin/appointments')) ?>">Visi pieraksti</a>
      <a href="<?= e(url('/admin/reports/workload')) ?>">Noslodzes pārskats <span class="demo-mark">demo</span></a>
    <?php else: ?>
      <a href="<?= e(url('/doctor/appointments')) ?>">Mani pieraksti (dienas skats) <span class="demo-mark">demo</span></a>
    <?php endif; ?>
    <a href="<?= e(url('/login')) ?>">Pieteikšanās <span class="demo-mark">demo</span></a>
  </nav>
  <div class="demo-user" title="Prototipā autorizācijas nav – lietotāju izvēlas šeit">
    Demonstrācijas lietotājs:
    <?php foreach (DEMO as $k => $u): ?>
      <a class="<?= $k === $asKey ? 'active' : '' ?>" href="<?= e('/?as=' . $k) ?>"><?= e($u['label']) ?></a>
    <?php endforeach; ?>
  </div>
</header>
<main>
<?= $content ?>
</main>
<footer>Mācību prototips · PRS.PPS / PRS.PPA · dati tiek glabāti MySQL datu bāzē</footer>
</body>
</html>
