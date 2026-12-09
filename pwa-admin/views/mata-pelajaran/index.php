<?php
// Halaman Data Mata Pelajaran (dikendalikan mata-pelajaran.js); helper ikon SVG
$ico = fn(string $n, string $cls = '') => '<svg class="ico ' . $cls . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>';
?>
<!-- Header halaman & tombol #btn-tambah untuk membuka modal Tambah Mata Pelajaran -->
<div class="page__head page__head--row">
  <div>
    <h1>Mata Pelajaran</h1>
    <p>Kelola mata pelajaran <?= e($config['schoolName']) ?>.</p>
  </div>
  <button type="button" class="btn btn--amber" id="btn-tambah"><?= $ico('plus', 'ico--sm') ?> Tambah Mata Pelajaran</button>
</div>

<!-- Kartu tabel mapel: pencarian (#mp-search), reset (#mp-reset), & urut kolom (data-sort="kode"|"nama") -->
<section class="table-card" aria-label="Daftar mata pelajaran">
  <div class="toolbar">
    <div class="toolbar__search" role="search">
      <?= $ico('search', 'ico--sm') ?>
      <input type="search" class="input" id="mp-search" placeholder="Cari mata pelajaran..." autocomplete="off" aria-label="Cari mata pelajaran">
    </div>
    <button type="button" class="btn btn--soft" id="mp-reset"><?= $ico('refresh', 'ico--sm') ?> Muat Ulang</button>
  </div>

  <div class="table-wrap">
    <table class="table table--master" id="mp-table">
      <thead>
        <tr>
          <th scope="col" aria-sort="none"><button type="button" class="th-sort" data-sort="kode">Kode <span class="th-sort__arrow" aria-hidden="true"></span></button></th>
          <th scope="col" aria-sort="none"><button type="button" class="th-sort" data-sort="nama">Nama Mata Pelajaran <span class="th-sort__arrow" aria-hidden="true"></span></button></th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="mp-body">
        <tr class="is-skeleton"><td colspan="3"><span class="skeleton skeleton--row"></span></td></tr>
        <tr class="is-skeleton"><td colspan="3"><span class="skeleton skeleton--row"></span></td></tr>
        <tr class="is-skeleton"><td colspan="3"><span class="skeleton skeleton--row"></span></td></tr>
      </tbody>
    </table>
  </div>

  <!-- Wadah status kosong/error (#mp-state) & paginasi (#mp-footer/#mp-count/#mp-pager) -->
  <div class="state-box" id="mp-state" hidden></div>

  <div class="pager-bar" id="mp-footer" hidden>
    <span id="mp-count"></span>
    <nav class="pager" id="mp-pager" aria-label="Halaman daftar"></nav>
  </div>
</section>

<!-- Muat modal form mapel & modal konfirmasi hapus (#dlg-hapus) -->
<?php require __DIR__ . '/form.php'; ?>
<?php $delId = 'dlg-hapus'; require __DIR__ . '/../partials/modal-confirm-delete.php'; ?>