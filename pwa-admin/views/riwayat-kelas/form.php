<dialog class="dialog" id="dlg-rk" aria-labelledby="rk-form-title" style="width:min(600px,calc(100vw - 32px))">
  <form id="form-rk" class="dialog__body" novalidate>
    <h2 class="dialog__title" id="rk-form-title">Tempatkan Siswa</h2>
    <p class="dialog__lead" id="rk-form-lead">Centang satu atau banyak siswa yang belum punya kelas, lalu pilih kelas tujuan.</p>

    <div class="field" id="rk-single-siswa-wrap" hidden>
      <label for="rk-f-siswa">Siswa</label>
      <select class="input" id="rk-f-siswa"></select>
    </div>

    <div class="field" id="rk-multi-wrap">
      <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;margin-bottom:6px">
        <label for="rk-f-cari" style="margin:0">Pilih Siswa <span class="badge badge--aktif" id="rk-pilih-count" style="margin-left:6px">0 dipilih</span></label>
        <div style="display:flex;gap:6px">
          <button type="button" class="btn btn--soft" id="rk-pilih-semua" style="padding:4px 10px;font-size:.78rem">Pilih Semua</button>
          <button type="button" class="btn btn--outline" id="rk-batal-semua" style="padding:4px 10px;font-size:.78rem">Kosongkan</button>
        </div>
      </div>
      <div id="rk-cari-wrap" style="margin-bottom:8px">
        <input class="input" type="search" id="rk-f-cari" autocomplete="off" placeholder="Ketik NISN atau nama untuk menyaring..." aria-label="Saring daftar siswa">
      </div>
      <div id="rk-f-siswa-list" style="max-height:210px;overflow:auto;border:1px solid var(--line);border-radius:8px;background:#fff;padding:4px"></div>
      <div class="field__hint" id="rk-f-siswa-hint">Hanya siswa berstatus Baru atau Aktif yang belum punya kelas pada tahun ajaran aktif.</div>
      <div class="field__error" id="rk-f-siswa-err" hidden></div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="rk-f-tahun">Tahun Ajaran</label>
        <select class="input" id="rk-f-tahun" required aria-describedby="rk-f-tahun-err"></select>
        <div class="field__error" id="rk-f-tahun-err" hidden></div>
      </div>
      <div class="field">
        <label for="rk-f-kelas">Kelas</label>
        <select class="input" id="rk-f-kelas" required aria-describedby="rk-f-kelas-err"></select>
        <div class="field__error" id="rk-f-kelas-err" hidden></div>
      </div>
    </div>

    <div class="field" id="rk-absen-single-wrap">
      <label for="rk-f-absen">Nomor Absen <span class="opt">(opsional)</span></label>
      <input class="input" type="number" id="rk-f-absen" min="1" max="255" step="1" inputmode="numeric" placeholder="Contoh: 1 (kosongkan bila belum diisi)" aria-describedby="rk-f-absen-err">
      <div class="field__error" id="rk-f-absen-err" hidden></div>
    </div>

    <div class="field" id="rk-absen-auto-wrap" hidden>
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:10px 12px;border-radius:8px;background:#fafbf5;border:1px solid #e3e8d2;margin:0;font-weight:400">
        <input type="checkbox" id="rk-f-auto-absen" checked>
        <span><b>Isi nomor absen otomatis</b> (urut abjad nama siswa, melanjutkan nomor absen terakhir di kelas)</span>
      </label>
    </div>

    <div class="notice notice--warn" id="rk-form-msg" role="alert" hidden></div>

    <div class="dialog__actions">
      <button type="button" class="btn btn--outline" id="rk-cancel">Batal</button>
      <button type="submit" class="btn btn--primary" id="rk-save">Simpan</button>
    </div>
  </form>
</dialog>
