<?php /** P3.6 Ārsta dienas skats – tikai vizuāli (iekodēti dati) */ ?>
<div class="msg warn demo-banner"><strong>DEMONSTRĀCIJA.</strong> Šie dati ir iekodēti un netiek nolasīti no datu bāzes.</div>
<h1>Mani pieraksti – <?= e(date('d.m.Y')) ?></h1>
<p class="muted">Ārsts: P. Ozols (terapeits), kabinets 101</p>
<div class="table-wrap">
<table>
  <thead><tr><th>Laiks</th><th>Pacients</th><th>Pakalpojums</th><th>Statuss</th><th>Darbība</th></tr></thead>
  <tbody>
    <tr><td>09:00–09:20</td><td>J. Bērziņš</td><td>Ģimenes ārsta konsultācija</td><td><span class="badge b-notikusi">Notikusi</span></td><td></td></tr>
    <tr><td>09:20–09:40</td><td>A. Liepa</td><td>Ģimenes ārsta konsultācija</td><td><span class="badge b-aktivs">Aktīvs</span></td><td><button class="btn" disabled>Notikusi</button> <button class="btn secondary" disabled>Neierašanās</button></td></tr>
    <tr><td>10:20–10:40</td><td>M. Kalns</td><td>Ģimenes ārsta konsultācija</td><td><span class="badge b-aktivs">Aktīvs</span></td><td><button class="btn" disabled>Notikusi</button> <button class="btn secondary" disabled>Neierašanās</button></td></tr>
  </tbody>
</table>
</div>
