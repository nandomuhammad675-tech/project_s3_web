<?php
$ico = fn(string $n, string $cls = '') => '<svg class="ico ' . $cls . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>';
?>
<div class="page__head page__head--row">
  <div>
    <h1>Tahun Ajaran</h1>
    <p>Kelola tahun ajaran <?= e($config['schoolName']) ?>.</p>
  </div>
  <button type="button" class="btn btn--amber" id="btn-tambah"><?= $ico('plus', 'ico--sm') ?> Tambah Tahun Ajaran</button>
</div>

<div class="card ta-banner" id="ta-aktif-banner" hidden style="margin-bottom:16px;padding:16px 20px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border-left:4px solid var(--olive-700,#455a2d)">
  <div>
    <div class="label-xs" style="text-transform:uppercase;letter-spacing:.04em;color:#6b7280;font-size:11px;font-weight:600">Periode Akademik Sedang Berjalan</div>
    <div id="ta-aktif-teks" style="font-size:16px;font-weight:700;margin-top:2px"></div>
  </div>
  <span class="badge badge--aktif" id="ta-aktif-sem-badge"></span>
</div>

<section class="table-card" aria-label="Daftar tahun ajaran">
  <div class="toolbar">
    <div class="toolbar__search" role="search">
      <?= $ico('search', 'ico--sm') ?>
      <input type="search" class="input" id="ta-search" placeholder="Cari tahun ajaran..." autocomplete="off" aria-label="Cari tahun ajaran">
    </div>
    <button type="button" class="btn btn--soft" id="ta-reset"><?= $ico('refresh', 'ico--sm') ?> Muat Ulang</button>
  </div>

  <div class="table-wrap">
    <table class="table table--ta" id="ta-table">
      <thead>
        <tr>
          <th scope="col" aria-sort="none"><button type="button" class="th-sort" data-sort="nama">Nama Tahun <span class="th-sort__arrow" aria-hidden="true"></span></button></th>
          <th scope="col">Semester Berjalan</th>
          <th scope="col">Status</th>
          <th scope="col">Tindakan</th>
          <th scope="col">Aksi</th>
        </tr>
      </thead>
      <tbody id="ta-body">
        <tr class="is-skeleton"><td colspan="5"><span class="skeleton skeleton--row"></span></td></tr>
        <tr class="is-skeleton"><td colspan="5"><span class="skeleton skeleton--row"></span></td></tr>
        <tr class="is-skeleton"><td colspan="5"><span class="skeleton skeleton--row"></span></td></tr>
      </tbody>
    </table>
  </div>

  <div class="state-box" id="ta-state" hidden></div>

  <div class="pager-bar" id="ta-footer" hidden>
    <span id="ta-count"></span>
    <nav class="pager" id="ta-pager" aria-label="Halaman daftar"></nav>
  </div>
</section>

<?php require __DIR__ . '/form.php'; ?>
<?php $delId = 'dlg-hapus'; require __DIR__ . '/../partials/modal-confirm-delete.php'; ?>