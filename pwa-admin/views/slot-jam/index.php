<?php
$ico = fn(string $n, string $cls = '') => '<svg class="ico ' . $cls . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>';
?>
<div class="page__head page__head--row">
  <div>
    <h1>Jam Pelajaran (JP) &amp; Istirahat</h1>
    <p>Atur patokan jam pelajaran (JP 1 s.d. JP terakhir) beserta jam istirahat yang digunakan untuk seluruh jadwal kelas.</p>
  </div>
  <button type="button" class="btn btn--amber" id="btn-tambah"><?= $ico('plus', 'ico--sm') ?> Tambah Slot Jam</button>
</div>

<section class="table-card" aria-label="Daftar slot jam pelajaran">
  <div class="toolbar">
    <div style="font-size:13px;color:var(--ink-2)">Urutan &amp; jam di sini otomatis menjadi kerangka tabel <strong>Jadwal Pelajaran</strong> di Admin, Guru, dan Mobile Wali.</div>
    <button type="button" class="btn btn--soft" id="sj-reset"><?= $ico('refresh', 'ico--sm') ?> Muat Ulang</button>
  </div>

  <div class="table-wrap">
    <table class="table" id="sj-table">
      <thead>
        <tr>
          <th scope="col" style="width:90px">Urutan</th>
          <th scope="col">Nama Slot</th>
          <th scope="col" style="width:140px">Jenis</th>
          <th scope="col" style="width:180px">Waktu</th>
          <th scope="col" style="width:120px">Status</th>
          <th scope="col" style="width:120px">Aksi</th>
        </tr>
      </thead>
      <tbody id="sj-body">
        <tr class="is-skeleton"><td colspan="6"><span class="skeleton skeleton--row"></span></td></tr>
        <tr class="is-skeleton"><td colspan="6"><span class="skeleton skeleton--row"></span></td></tr>
      </tbody>
    </table>
  </div>

  <div class="state-box" id="sj-state" hidden></div>
</section>

<dialog class="dialog" id="dlg-slot" aria-labelledby="sj-form-title">
  <form id="form-slot" class="dialog__body" novalidate>
    <h2 class="dialog__title" id="sj-form-title">Tambah Slot Jam</h2>
    <p class="dialog__lead">Tentukan urutan, nama (mis. JP 1 atau Istirahat 1), jenis, dan rentang jam.</p>

    <div class="field-row">
      <div class="field">
        <label for="sj-urutan">Urutan</label>
        <input class="input" type="number" id="sj-urutan" min="1" max="30" required>
        <div class="field__error" id="sj-urutan-err" hidden></div>
      </div>
      <div class="field">
        <label for="sj-jenis">Jenis Slot</label>
        <select class="input" id="sj-jenis">
          <option value="pelajaran">Jam Pelajaran (JP)</option>
          <option value="istirahat">Istirahat</option>
        </select>
      </div>
    </div>

    <div class="field">
      <label for="sj-nama">Nama Slot</label>
      <input class="input" type="text" id="sj-nama" maxlength="30" required placeholder="Contoh: JP 1 atau Istirahat 1">
      <div class="field__error" id="sj-nama-err" hidden></div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="sj-mulai">Jam Mulai</label>
        <input class="input" type="time" id="sj-mulai" required>
        <div class="field__error" id="sj-mulai-err" hidden></div>
      </div>
      <div class="field">
        <label for="sj-selesai">Jam Selesai</label>
        <input class="input" type="time" id="sj-selesai" required>
        <div class="field__error" id="sj-selesai-err" hidden></div>
      </div>
    </div>

    <div class="field">
      <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
        <input type="checkbox" id="sj-aktif" checked>
        <span>Aktif (tampil pada tabel jadwal)</span>
      </label>
    </div>

    <div class="notice notice--warn" id="sj-form-msg" role="alert" hidden></div>

    <div class="dialog__actions">
      <button type="button" class="btn btn--outline" id="sj-cancel">Batal</button>
      <button type="submit" class="btn btn--primary" id="sj-save">Simpan</button>
    </div>
  </form>
</dialog>

<?php $delId = 'dlg-hapus'; require __DIR__ . '/../partials/modal-confirm-delete.php'; ?>
