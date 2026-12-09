<?php
// Halaman Program Pembiasaan Senin-Sabtu (dikendalikan program-pembiasaan.js); helper ikon SVG
$ico = fn(string $n, string $cls = '') => '<svg class="ico ' . $cls . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>';
?>
<div class="page__head">
  <h1>Program Pembiasaan</h1>
  <p>Program rutin sekolah dari Senin hingga Sabtu.</p>
</div>

<!-- Grid 6 kartu program (#pb-grid diawali kerangka skeleton, lalu diisi dinamis oleh JS) -->
<section class="pb-grid" id="pb-grid" aria-label="Daftar program pembiasaan" aria-live="polite">
  <?php for ($i = 0; $i < 6; $i++): ?>
  <div class="pb-card pb-card--skeleton"><span class="skeleton skeleton--row"></span></div>
  <?php endfor; ?>
</section>

<!-- Wadah status error/kosong (#pb-state) & muat modal ubah program -->
<div class="state-box" id="pb-state" hidden></div>

<?php require __DIR__ . '/form.php'; ?>