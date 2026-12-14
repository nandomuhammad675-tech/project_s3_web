<?php
$ico = fn(string $n, string $cls = '') => '<svg class="ico ' . $cls . '" aria-hidden="true"><use href="#i-' . $n . '"/></svg>';
?>
<div class="page__head">
  <h1>Pengaturan Website Publik</h1>
  <p>Kontrol penuh seluruh isi website sekolah secara dinamis: status perbaikan (maintenance), kontak &amp; sosmed, profil sekolah, dan PPDB lengkap.</p>
</div>

<div class="state-box" id="set-state" hidden></div>

<div class="set-tabs" role="tablist" id="set-tabs">
  <button type="button" class="set-tab is-active" data-tab="status" role="tab" aria-selected="true">Status &amp; Maintenance</button>
  <button type="button" class="set-tab" data-tab="kontak" role="tab" aria-selected="false">Identitas &amp; Kontak</button>
  <button type="button" class="set-tab" data-tab="profil" role="tab" aria-selected="false">Profil Sekolah &amp; Video</button>
  <button type="button" class="set-tab" data-tab="ppdb" role="tab" aria-selected="false">PPDB Lengkap</button>
</div>

<!-- ================= TAB 1: STATUS & MAINTENANCE ================= -->
<form class="set-panel" id="panel-status" data-panel="status" novalidate>
  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Mode Perbaikan (Nonaktifkan Website Sementara)</h2>
        <p>Aktifkan bila sedang ada perbaikan server atau pembaruan konten. Website publik akan menampilkan halaman perbaikan, sedangkan PWA Admin &amp; Guru tetap dapat diakses.</p>
      </div>
      <span class="badge badge--aktif" id="maint-badge">Website Aktif</span>
    </div>

    <div class="maint-box" id="maint-box">
      <div>
        <strong style="display:block;font-size:14px">Nonaktifkan Website Publik Sementara</strong>
        <span style="font-size:12px;color:var(--ink-2)">Pengunjung publik akan melihat halaman informasi perbaikan di bawah ini.</span>
      </div>
      <label class="switch-wrap">
        <input type="checkbox" id="f-website_maintenance">
        <span id="maint-switch-label">Nonaktif (Normal)</span>
      </label>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-website_maintenance_judul">Judul Halaman Perbaikan</label>
        <input class="input" type="text" id="f-website_maintenance_judul" maxlength="150" placeholder="Website Sedang Dalam Perbaikan">
      </div>
      <div class="field">
        <label for="f-website_maintenance_estimasi">Estimasi Selesai <span class="opt">(opsional)</span></label>
        <input class="input" type="text" id="f-website_maintenance_estimasi" maxlength="150" placeholder="Contoh: Diperkirakan selesai pukul 17.00 WIB">
      </div>
    </div>

    <div class="field">
      <label for="f-website_maintenance_pesan">Pesan untuk Pengunjung</label>
      <textarea class="input" id="f-website_maintenance_pesan" maxlength="2000" placeholder="Mohon maaf, website sedang dalam pemeliharaan sistem..."></textarea>
    </div>

    <div class="maint-box" id="app-maint-box" style="margin-top:20px">
      <div>
        <strong style="display:block;font-size:14px">Nonaktifkan Aplikasi Guru &amp; Wali Sementara</strong>
        <span style="font-size:12px;color:var(--ink-2)">Login dan akses PWA Guru serta aplikasi mobile (Guru dan Wali) ditolak. PWA Admin tidak terpengaruh.</span>
      </div>
      <label class="switch-wrap">
        <input type="checkbox" id="f-aplikasi_maintenance">
        <span id="app-maint-switch-label">Nonaktif (Normal)</span>
      </label>
    </div>

    <div class="field">
      <label for="f-aplikasi_maintenance_pesan">Pesan untuk Guru &amp; Wali</label>
      <textarea class="input" id="f-aplikasi_maintenance_pesan" maxlength="2000" placeholder="Aplikasi sedang dalam pemeliharaan. Silakan coba beberapa saat lagi."></textarea>
    </div>

    <div class="set-savebar">
      <span class="field__hint">Perubahan langsung berlaku pada website publik dan aplikasi Guru/Wali.</span>
      <button type="submit" class="btn btn--amber" data-save-tab="status">Simpan Status Website</button>
    </div>
  </section>
</form>

<!-- ================= TAB 2: IDENTITAS & KONTAK ================= -->
<form class="set-panel" id="panel-kontak" data-panel="kontak" hidden novalidate>
  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Identitas Sekolah</h2>
        <p>Tampil pada header, hero beranda, dan footer website publik.</p>
      </div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-sekolah_nama">Nama Sekolah</label>
        <input class="input" type="text" id="f-sekolah_nama" maxlength="120" placeholder="SD Negeri Kedungsari 1">
      </div>
      <div class="field">
        <label for="f-sekolah_tagline">Tagline / Slogan Beranda</label>
        <input class="input" type="text" id="f-sekolah_tagline" maxlength="250" placeholder="Cerdas • Kreatif • Beriman...">
      </div>
    </div>

    <div class="field">
      <label for="f-sekolah_deskripsi">Deskripsi Singkat Footer &amp; Meta</label>
      <textarea class="input" id="f-sekolah_deskripsi" maxlength="500"></textarea>
    </div>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Kontak, Media Sosial &amp; Peta Lokasi</h2>
        <p>Digunakan di footer semua halaman dan halaman Hubungi Kami. Kosongkan bidang opsional bila tidak ingin ditampilkan.</p>
      </div>
    </div>

    <div class="field">
      <label for="f-kontak_alamat">Alamat Lengkap Sekolah</label>
      <textarea class="input" id="f-kontak_alamat" maxlength="500"></textarea>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-kontak_telepon">Nomor Telepon</label>
        <input class="input" type="text" id="f-kontak_telepon" maxlength="50" placeholder="(0354) ...">
      </div>
      <div class="field">
        <label for="f-kontak_whatsapp">Nomor WhatsApp</label>
        <input class="input" type="text" id="f-kontak_whatsapp" maxlength="50" placeholder="0812-3456-7890">
      </div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-kontak_email">Email Sekolah</label>
        <input class="input" type="email" id="f-kontak_email" maxlength="120" placeholder="email@sekolah.sch.id">
      </div>
      <div class="field">
        <label for="f-kontak_jam_layanan">Jam Layanan</label>
        <input class="input" type="text" id="f-kontak_jam_layanan" maxlength="120" placeholder="Senin - Sabtu, 07.00 - 13.00 WIB">
      </div>
    </div>

    <p class="form-sep">Media Sosial</p>
    <div class="field-row">
      <div class="field">
        <label for="f-sosmed_instagram">Link Instagram</label>
        <input class="input" type="url" id="f-sosmed_instagram" placeholder="https://www.instagram.com/...">
      </div>
      <div class="field">
        <label for="f-sosmed_facebook">Link Facebook</label>
        <input class="input" type="url" id="f-sosmed_facebook" placeholder="https://www.facebook.com/...">
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="f-sosmed_youtube">Link YouTube <span class="opt">(opsional)</span></label>
        <input class="input" type="url" id="f-sosmed_youtube" placeholder="https://www.youtube.com/...">
      </div>
      <div class="field">
        <label for="f-sosmed_tiktok">Link TikTok <span class="opt">(opsional)</span></label>
        <input class="input" type="url" id="f-sosmed_tiktok" placeholder="https://www.tiktok.com/...">
      </div>
    </div>

    <p class="form-sep">Google Maps</p>
    <div class="field-row">
      <div class="field">
        <label for="f-kontak_peta_embed">URL Embed Peta (iframe)</label>
        <input class="input" type="url" id="f-kontak_peta_embed" placeholder="https://www.google.com/maps?q=...&output=embed">
      </div>
      <div class="field">
        <label for="f-kontak_peta_link">URL Tautan "Buka di Google Maps"</label>
        <input class="input" type="url" id="f-kontak_peta_link" placeholder="https://maps.google.com/...">
      </div>
    </div>

    <div class="set-savebar">
      <span class="field__hint">Seluruh informasi kontak &amp; footer website diperbarui sekaligus.</span>
      <button type="submit" class="btn btn--amber" data-save-tab="kontak">Simpan Identitas &amp; Kontak</button>
    </div>
  </section>
</form>

<!-- ================= TAB 3: PROFIL SEKOLAH ================= -->
<form class="set-panel" id="panel-profil" data-panel="profil" hidden novalidate>
  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Video Profil, Visi, Misi &amp; Sambutan</h2>
        <p>Tampil pada halaman Beranda dan halaman Profil Sekolah.</p>
      </div>
    </div>

    <div class="field">
      <label for="f-video_profil_url">URL Video Profil (YouTube)</label>
      <input class="input" type="url" id="f-video_profil_url" placeholder="https://www.youtube.com/watch?v=...">
      <div class="field__hint">Link YouTube biasa / youtu.be / shorts otomatis diubah menjadi embed. Kosongkan untuk menyembunyikan video.</div>
    </div>

    <div class="field">
      <label for="f-profil_visi">Visi Sekolah</label>
      <textarea class="input" id="f-profil_visi" maxlength="1000"></textarea>
    </div>

    <div class="field">
      <label>Daftar Misi Sekolah</label>
      <div class="dyn-list" id="list-profil_misi"></div>
      <button type="button" class="btn btn--soft btn--sm" data-add-list="profil_misi"><?= $ico('plus', 'ico--sm') ?> Tambah Butir Misi</button>
    </div>

    <div class="field">
      <label for="f-profil_sambutan">Sambutan Kepala Sekolah</label>
      <textarea class="input" id="f-profil_sambutan" style="min-height:130px" maxlength="5000"></textarea>
      <div class="field__hint">Pisahkan paragraf dengan satu baris kosong (tekan Enter 2 kali).</div>
    </div>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Sejarah Sekolah</h2>
        <p>Kelola bagian sejarah, akreditasi, atau informasi penting lain di halaman Profil.</p>
      </div>
    </div>
    <div class="dyn-list" id="list-profil_sejarah"></div>
    <button type="button" class="btn btn--soft btn--sm" data-add-list="profil_sejarah"><?= $ico('plus', 'ico--sm') ?> Tambah Bagian Sejarah</button>

    <div class="set-savebar">
      <span class="field__hint">Berlaku di halaman Beranda dan Profil Sekolah.</span>
      <button type="submit" class="btn btn--amber" data-save-tab="profil">Simpan Profil Sekolah</button>
    </div>
  </section>
</form>

<!-- ================= TAB 4: PPDB LENGKAP ================= -->
<form class="set-panel" id="panel-ppdb" data-panel="ppdb" hidden novalidate>
  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Status, Jadwal Buka/Tutup &amp; Formulir PPDB</h2>
        <p>Atur apakah PPDB belum dibuka, sedang dibuka, ditutup, atau otomatis mengikuti tanggal.</p>
      </div>
      <span class="badge" id="ppdb-efektif-badge">Memuat...</span>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-ppdb_status">Status PPDB</label>
        <select class="input" id="f-ppdb_status">
          <option value="belum_dibuka">Belum Dibuka (Tampilkan info jadwal belum dibuka)</option>
          <option value="dibuka">Sedang Dibuka (Formulir aktif)</option>
          <option value="ditutup">Sudah Ditutup</option>
          <option value="otomatis">Otomatis (Ikuti Tanggal Buka &amp; Tutup)</option>
        </select>
      </div>
      <div class="field">
        <label for="f-ppdb_tahun_ajaran">Tahun Ajaran PPDB</label>
        <input class="input" type="text" id="f-ppdb_tahun_ajaran" maxlength="30" placeholder="Contoh: 2026/2027">
      </div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-ppdb_tanggal_buka">Tanggal Buka Pendaftaran <span class="opt">(opsional)</span></label>
        <input class="input" type="date" id="f-ppdb_tanggal_buka">
      </div>
      <div class="field">
        <label for="f-ppdb_tanggal_tutup">Tanggal Tutup Pendaftaran <span class="opt">(opsional)</span></label>
        <input class="input" type="date" id="f-ppdb_tanggal_tutup">
      </div>
    </div>

    <div class="field">
      <label for="f-ppdb_form_url">URL Formulir PPDB (Google Form)</label>
      <input class="input" type="url" id="f-ppdb_form_url" placeholder="https://forms.gle/...">
      <div class="field__hint">Hanya ditampilkan saat status efektif PPDB adalah <strong>Sedang Dibuka</strong>.</div>
    </div>

    <div class="field-row">
      <div class="field">
        <label for="f-ppdb_pesan_belum_dibuka">Pesan Saat PPDB Belum Dibuka</label>
        <textarea class="input" id="f-ppdb_pesan_belum_dibuka" maxlength="1000"></textarea>
      </div>
      <div class="field">
        <label for="f-ppdb_pesan_ditutup">Pesan Saat PPDB Ditutup</label>
        <textarea class="input" id="f-ppdb_pesan_ditutup" maxlength="1000"></textarea>
      </div>
    </div>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Jadwal Tahapan PPDB</h2>
        <p>Tambahkan tahapan (mis. Pendaftaran Online, Verifikasi Berkas, Pengumuman, Daftar Ulang). Bila kosong saat belum dibuka, halaman menampilkan status "Jadwal PPDB belum dibuka".</p>
      </div>
    </div>
    <div class="dyn-list" id="list-ppdb_jadwal"></div>
    <button type="button" class="btn btn--soft btn--sm" data-add-list="ppdb_jadwal"><?= $ico('plus', 'ico--sm') ?> Tambah Tahap Jadwal</button>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Kartu Ringkasan Informasi PPDB</h2>
        <p>Mengatur judul seksi dan kartu ringkasan (Jadwal, Persyaratan, Formulir Online, Proses Mudah, dll.) di halaman PPDB website publik.</p>
      </div>
    </div>
    <div class="field">
      <label for="f-ppdb_informasi_judul">Judul Seksi Informasi</label>
      <input class="input" type="text" id="f-ppdb_informasi_judul" maxlength="120" placeholder="Informasi">
    </div>
    <div class="dyn-list" id="list-ppdb_informasi"></div>
    <div class="set-card__foot">
      <button type="button" class="btn btn--soft btn--sm" data-add-list="ppdb_informasi"><?= $ico('plus', 'ico--sm') ?> Tambah Kartu Informasi</button>
      <button type="submit" class="btn btn--amber btn--sm" data-save-tab="ppdb">Simpan Pengaturan PPDB</button>
    </div>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Persyaratan Pendaftaran</h2>
        <p>Mengatur judul seksi, daftar dokumen persyaratan, dan catatan peringatan di bawah daftar persyaratan pada halaman PPDB.</p>
      </div>
    </div>
    <div class="field">
      <label for="f-ppdb_persyaratan_judul">Judul Seksi Persyaratan</label>
      <input class="input" type="text" id="f-ppdb_persyaratan_judul" maxlength="120" placeholder="Persyaratan Pendaftaran">
    </div>
    <div class="dyn-list" id="list-ppdb_persyaratan"></div>
    <button type="button" class="btn btn--soft btn--sm" data-add-list="ppdb_persyaratan"><?= $ico('plus', 'ico--sm') ?> Tambah Persyaratan</button>

    <div class="field" style="margin-top:14px">
      <label for="f-ppdb_catatan_persyaratan">Catatan Peringatan di Bawah Persyaratan</label>
      <textarea class="input" id="f-ppdb_catatan_persyaratan" maxlength="1000" placeholder="Seluruh dokumen persyaratan di atas wajib disiapkan..."></textarea>
      <div class="field__hint">Tampil dengan ikon peringatan di bagian bawah kotak Persyaratan Pendaftaran. Kosongkan bila tidak ingin ditampilkan.</div>
    </div>
    <div class="set-savebar">
      <span class="field__hint">Simpan langsung setelah mengubah daftar persyaratan.</span>
      <button type="submit" class="btn btn--amber btn--sm" data-save-tab="ppdb">Simpan Pengaturan PPDB</button>
    </div>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Alur Pendaftaran &amp; Panduan NIK</h2>
        <p>Langkah-langkah pendaftaran dari awal sampai daftar ulang.</p>
      </div>
    </div>
    <div class="dyn-list" id="list-ppdb_alur"></div>
    <button type="button" class="btn btn--soft btn--sm" data-add-list="ppdb_alur"><?= $ico('plus', 'ico--sm') ?> Tambah Langkah Alur</button>

    <div class="field" style="margin-top:14px">
      <label for="f-ppdb_catatan_nik">Teks Panduan Data NIK</label>
      <textarea class="input" id="f-ppdb_catatan_nik" maxlength="1000"></textarea>
    </div>
  </section>

  <section class="card set-card">
    <div class="set-card__head">
      <div>
        <h2>Pertanyaan Umum (FAQ PPDB)</h2>
        <p>Daftar tanya-jawab yang membantu orang tua saat mendaftar.</p>
      </div>
    </div>
    <div class="dyn-list" id="list-ppdb_faq"></div>
    <button type="button" class="btn btn--soft btn--sm" data-add-list="ppdb_faq"><?= $ico('plus', 'ico--sm') ?> Tambah Pertanyaan (FAQ)</button>

    <div class="set-savebar">
      <span class="field__hint">Seluruh isi halaman PPDB diperbarui secara langsung.</span>
      <button type="submit" class="btn btn--amber" data-save-tab="ppdb">Simpan Pengaturan PPDB</button>
    </div>
  </section>
</form>

<div class="notice notice--warn" id="set-msg" role="alert" hidden></div>
<div class="set-meta" id="set-meta" aria-live="polite">
  <?= $ico('info', 'ico--sm') ?>
  <span id="set-meta-text">Memuat riwayat perubahan...</span>
</div>
