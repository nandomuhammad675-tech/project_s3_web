<dialog class="dialog dialog--wide" id="dlg-impor" aria-labelledby="im-title" style="width:min(860px,calc(100vw - 32px))">
  <div class="dialog__body">
    <h2 class="dialog__title" id="im-title">Impor Data Siswa dari Excel</h2>
    <p class="dialog__lead">Anda dapat langsung memilih kelas tujuan pada tahun ajaran aktif agar puluhan siswa otomatis ditempatkan dan berstatus <b>Aktif</b> tanpa menempatkan satu per satu.</p>

    <div class="notice" style="background:#f4f6ea;border:1px solid #dfe5c8;margin-bottom:14px">
      <b>Format berkas (.xlsx):</b> baris pertama adalah judul kolom <code>NISN</code>, <code>Nama Siswa</code>, <code>Nama Wali</code>, <code>No. HP Wali</code>, serta kolom opsional <code>Kelas</code> (mis. <code>1A</code>) dan <code>No. Absen</code>.
      NISN wajib 10 digit dan unik. Jika kolom <code>Kelas</code> dikosongkan, siswa akan mengikuti pilihan <b>Kelas Tujuan</b> di bawah.
      <div style="margin-top:8px"><button type="button" class="btn btn--outline" id="im-template">Unduh Contoh Tabel (.xlsx)</button></div>
    </div>

    <div class="field-row" style="align-items:start;margin-bottom:14px">
      <div class="field" style="margin-bottom:0;min-width:0">
        <label for="im-kelas">Langsung Tempatkan ke Kelas <span class="opt" id="im-ta-label">(opsional · Tahun Ajaran Aktif)</span></label>
        <select class="input" id="im-kelas">
          <option value="">-- Jangan tempatkan dulu (Status Baru) --</option>
        </select>
        <div class="field__hint" id="im-kelas-hint">Kosongkan bila hanya ingin menyimpan siswa berstatus <b>Baru</b>, atau pilih kelas untuk langsung menempatkan semua baris (kecuali yang memiliki kolom <code>Kelas</code> sendiri di Excel).</div>
      </div>
      <div class="field" style="margin-bottom:0;min-width:0">
        <label for="im-file">Pilih berkas Excel (.xlsx / .xls)</label>
        <input class="input input--file" type="file" id="im-file" accept=".xlsx,.xls">
        <div class="field__hint">Maksimal 500 baris siswa per impor.</div>
      </div>
    </div>

    <div id="im-absen-wrap" style="margin-bottom:12px;padding:10px 12px;border-radius:8px;background:#fafbf5;border:1px solid #e3e8d2">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:.88rem;margin:0">
        <input type="checkbox" id="im-auto-absen" checked>
        <span><b>Isi nomor absen otomatis</b> (melanjutkan nomor absen terakhir di kelas jika kolom <code>No. Absen</code> kosong)</span>
      </label>
    </div>

    <div class="notice notice--warn" id="im-msg" role="alert" hidden></div>
    <div id="im-preview" hidden>
      <p id="im-ringkas" style="margin:8px 0;font-weight:600"></p>
      <div style="max-height:260px;overflow:auto;border:1px solid var(--line);border-radius:8px">
        <table class="table" style="width:100%;font-size:.84rem">
          <thead>
            <tr>
              <th>#</th>
              <th>NISN</th>
              <th>Nama Siswa</th>
              <th>Nama Wali</th>
              <th>No. HP Wali</th>
              <th>Kelas Tujuan</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody id="im-body"></tbody>
        </table>
      </div>
    </div>

    <div class="dialog__actions">
      <button type="button" class="btn btn--outline" id="im-tutup">Tutup</button>
      <button type="button" class="btn btn--primary" id="im-kirim" disabled>Impor</button>
    </div>
  </div>
</dialog>
