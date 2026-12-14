<?php
$ico = fn(string $n, string $cls = '') => '<svg class="ico ' . $cls . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>';
?>
<div class="page__head page__head--row">
  <div>
    <h1>Jadwal Pelajaran</h1>
    <p>Susun jadwal seluruh kelas berdasarkan slot JP &amp; istirahat. Guru dan Wali Murid otomatis melihat jadwal dari sini.</p>
  </div>
  <a href="<?= e(url('slot-jam')) ?>" class="btn btn--outline"><?= $ico('calendar-cog', 'ico--sm') ?> Atur Jam Pelajaran (JP)</a>
</div>

<section class="table-card" aria-label="Pengaturan jadwal pelajaran">
  <div class="toolbar" style="border-bottom:1px solid var(--line-2,#ecebe4)">
    <div style="display:flex;gap:8px;flex-wrap:wrap" role="tablist">
      <button type="button" class="btn btn--primary btn--sm" id="jd-mode-kelas">Atur Jadwal per Kelas</button>
      <button type="button" class="btn btn--soft btn--sm" id="jd-mode-guru">Cek Jadwal Guru Mapel</button>
    </div>

    <div class="toolbar__group">
      <div class="select-wrap">
        <select class="input select" id="jd-tahun" aria-label="Tahun Ajaran"></select>
        <?= $ico('chevron', 'ico--sm select-wrap__arrow') ?>
      </div>
      <div class="select-wrap">
        <select class="input select" id="jd-semester" aria-label="Semester">
          <option value="ganjil">Semester Ganjil</option>
          <option value="genap">Semester Genap</option>
        </select>
        <?= $ico('chevron', 'ico--sm select-wrap__arrow') ?>
      </div>
      <div class="select-wrap" id="jd-wrap-kelas">
        <select class="input select" id="jd-kelas" aria-label="Pilih Kelas"></select>
        <?= $ico('chevron', 'ico--sm select-wrap__arrow') ?>
      </div>
      <div class="select-wrap" id="jd-wrap-guru" hidden>
        <select class="input select" id="jd-guru" aria-label="Pilih Guru Mapel"></select>
        <?= $ico('chevron', 'ico--sm select-wrap__arrow') ?>
      </div>
      <button type="button" class="btn btn--soft" id="jd-refresh"><?= $ico('refresh', 'ico--sm') ?> Muat Ulang</button>
    </div>
  </div>

  <div id="jd-info-bar" style="padding:12px 20px;background:#fcfbf8;border-bottom:1px solid var(--line-2,#ecebe4);font-size:13px;color:var(--ink-2)" hidden></div>

  <div class="table-wrap" style="overflow-x:auto">
    <table class="table" id="jd-matrix" style="min-width:860px">
      <thead>
        <tr>
          <th scope="col" style="width:150px">Jam / JP</th>
          <th scope="col">Senin</th>
          <th scope="col">Selasa</th>
          <th scope="col">Rabu</th>
          <th scope="col">Kamis</th>
          <th scope="col">Jumat</th>
          <th scope="col">Sabtu</th>
        </tr>
      </thead>
      <tbody id="jd-body">
        <tr class="is-skeleton"><td colspan="7"><span class="skeleton skeleton--row"></span></td></tr>
        <tr class="is-skeleton"><td colspan="7"><span class="skeleton skeleton--row"></span></td></tr>
      </tbody>
    </table>
  </div>

  <div class="state-box" id="jd-state" hidden></div>
</section>

<!-- Modal isi / ubah / kosongkan satu sel jadwal (Hari x JP) -->
<dialog class="dialog" id="dlg-sel" aria-labelledby="sel-title">
  <form id="form-sel" class="dialog__body" novalidate>
    <h2 class="dialog__title" id="sel-title">Atur Jadwal</h2>
    <p class="dialog__lead" id="sel-sub"></p>

    <div class="field">
      <label for="sel-mapel">Mata Pelajaran</label>
      <select class="input" id="sel-mapel">
        <option value="">— Kosongkan slot ini —</option>
      </select>
      <div class="field__hint" id="sel-mapel-hint">Hanya mata pelajaran yang berlaku untuk tingkat kelas ini yang ditampilkan.</div>
    </div>

    <div class="field" id="sel-wrap-guru" hidden>
      <label for="sel-guru">Guru Pengampu (Guru Mapel)</label>
      <select class="input" id="sel-guru"></select>
      <div class="field__hint">Sistem otomatis mencegah bentrok Guru Mapel di kelas lain pada hari &amp; JP yang sama.</div>
    </div>

    <div class="field">
      <label for="sel-ket">Keterangan <span class="opt">(opsional)</span></label>
      <input class="input" type="text" id="sel-ket" maxlength="100" placeholder="Contoh: Praktik lapangan / Lab">
    </div>

    <div class="notice notice--warn" id="sel-msg" role="alert" hidden></div>

    <div class="dialog__actions" style="justify-content:space-between">
      <button type="button" class="btn btn--soft" id="sel-kosongkan" hidden style="color:var(--red-600,#dc2626)">Kosongkan Slot</button>
      <div style="display:flex;gap:8px;margin-left:auto">
        <button type="button" class="btn btn--outline" id="sel-cancel">Batal</button>
        <button type="submit" class="btn btn--primary" id="sel-save">Simpan</button>
      </div>
    </div>
  </form>
</dialog>
