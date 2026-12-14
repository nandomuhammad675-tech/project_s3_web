<dialog class="dialog dialog--wide" id="dlg-mapel" aria-labelledby="mp-form-title">
  <form id="form-mapel" class="dialog__body" novalidate>
    <h2 class="dialog__title" id="mp-form-title">Tambah Mata Pelajaran</h2>
    <p class="dialog__lead" id="mp-form-lead">Siapkan kategori, pengampu, dan tingkat kelas berlaku agar otomatis muncul pada pilihan jabatan Guru &amp; Jadwal.</p>

    <div class="field-row">
      <div class="field">
        <label for="mp-kode">Kode <span class="opt">(opsional)</span></label>
        <input class="input" type="text" id="mp-kode" name="kode" maxlength="10" autocomplete="off" placeholder="Contoh: MTK / PJOK" aria-describedby="mp-kode-hint mp-kode-err">
        <div class="field__hint" id="mp-kode-hint">Maksimal 10 karakter dan unik.</div>
        <div class="field__error" id="mp-kode-err" hidden></div>
      </div>

      <div class="field">
        <label for="mp-nama">Nama Mata Pelajaran</label>
        <input class="input" type="text" id="mp-nama" name="nama" maxlength="50" required autocomplete="off" placeholder="Contoh: Matematika / PJOK / Bahasa Inggris" aria-describedby="mp-nama-err">
        <div class="field__error" id="mp-nama-err" hidden></div>
      </div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="mp-kategori">Kategori Mata Pelajaran</label>
        <select class="input" id="mp-kategori" name="kategori" aria-describedby="mp-kategori-hint">
          <option value="wajib">Wajib / Inti (contoh: Pancasila, BIN, MTK)</option>
          <option value="pilihan">Pilihan / Di luar Inti (contoh: Bahasa Inggris)</option>
        </select>
        <div class="field__hint" id="mp-kategori-hint">Mapel pilihan bisa diatur hanya berlaku di tingkat kelas tertentu.</div>
      </div>

      <div class="field">
        <label for="mp-pengampu">Pengampu Mata Pelajaran</label>
        <select class="input" id="mp-pengampu" name="jenis_pengampu" aria-describedby="mp-pengampu-hint">
          <option value="guru_kelas">Guru Kelas (Wali Kelas)</option>
          <option value="guru_mapel">Guru Mapel (Khusus, mis. PJOK / PAI)</option>
        </select>
        <div class="field__hint" id="mp-pengampu-hint">Mapel bertipe <strong>Guru Mapel</strong> akan muncul di dropdown Jabatan Guru &amp; dinilai langsung oleh Guru Mapel.</div>
      </div>
    </div>

    <div class="field">
      <label>Tingkat Kelas Berlaku</label>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin:6px 0 8px" id="mp-tingkat-wrap">
        <?php for ($t = 1; $t <= 6; $t++): ?>
          <label style="display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border:1px solid var(--line,#d8d7cf);border-radius:8px;cursor:pointer;background:#fcfbf8;font-size:13px;font-weight:500">
            <input type="checkbox" name="tingkat" value="<?= $t ?>" checked>
            <span>Kelas <?= $t ?></span>
          </label>
        <?php endfor; ?>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn--soft btn--sm" id="mp-preset-all">Semua (1–6)</button>
        <button type="button" class="btn btn--soft btn--sm" id="mp-preset-atas">Kelas Atas (4–6)</button>
        <button type="button" class="btn btn--soft btn--sm" id="mp-preset-bawah">Kelas Bawah (1–3)</button>
      </div>
      <div class="field__error" id="mp-tingkat-err" hidden></div>
    </div>

    <div class="notice notice--warn" id="mp-form-msg" role="alert" hidden></div>

    <div class="dialog__actions">
      <button type="button" class="btn btn--outline" id="mp-cancel">Batal</button>
      <button type="submit" class="btn btn--primary" id="mp-save">Simpan</button>
    </div>
  </form>
</dialog>
