<?php /** P1.2 Pieteikšanās – tikai vizuāli (iekodēts) */ ?>
<div class="msg warn demo-banner"><strong>DEMONSTRĀCIJA.</strong> Pieteikšanās šajā prototipā nav realizēta – lapa rāda tikai paredzēto izskatu. Lietotāju izvēlieties lapas augšējā rindā.</div>
<h1>Pieteikšanās</h1>
<section class="card narrow">
  <form onsubmit="return false;">
    <p><label>E-pasts<br><input type="email" value="janis@demo.lv" size="30" disabled></label></p>
    <p><label>Parole<br><input type="password" value="********" size="30" disabled></label></p>
    <p><button class="btn" type="button" disabled>Pieteikties</button></p>
    <p class="muted">Aizmirsāt paroli? · Reģistrēties</p>
  </form>
</section>
