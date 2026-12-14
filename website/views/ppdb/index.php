<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
require_once __DIR__ . '/../../lib/api.php';
/**
 * Halaman PPDB Dinamis (Poin 9 & 10):
 * - Seluruh status, jadwal tahapan, kartu informasi, persyaratan, alur, panduan NIK, formulir, dan FAQ
 *   dikelola oleh Admin melalui Pengaturan Website -> PPDB Lengkap.
 * - Mendukung status: belum_dibuka ("Jadwal PPDB belum dibuka"), dibuka, dan ditutup.
 */
if (($_GET['step'] ?? '') === 'formulir') {
    header('Location: ' . page_url('ppdb') . '#daftar', true, 301);
    exit;
}

$current = 'ppdb';
$info    = site_info();
$namaSekolah = $info['nama'] ?: 'SD Negeri Kedungsari 1';
$ppdb    = sikesa_ppdb();
$statusEfektif = $ppdb['status_efektif'] ?? 'belum_dibuka';
$tahunPpdb     = $ppdb['tahun_ajaran'] ?? '';
$jadwal        = $ppdb['jadwal'] ?? [];

// Fallback default hanya bila API gagal dijangkau (bila API aktif, ikut persis isi dari Admin)
$informasiJudul = trim((string) ($ppdb['informasi_judul'] ?? '')) ?: 'Informasi';
$persyaratanJudul = trim((string) ($ppdb['persyaratan_judul'] ?? '')) ?: 'Persyaratan Pendaftaran';
$informasi = !empty($ppdb['api_ok'])
    ? (array) ($ppdb['informasi'] ?? [])
    : [
        ['ikon' => 'kalender', 'warna' => '', 'judul' => 'Jadwal',          'isi' => 'Informasi jadwal pembukaan dan penutupan PPDB'],
        ['ikon' => 'papan',    'warna' => '', 'judul' => 'Persyaratan',     'isi' => 'Dokumen dan data yang perlu disiapkan sebelum mendaftar'],
        ['ikon' => 'dokumen',  'warna' => '', 'judul' => 'Formulir Online', 'isi' => 'Isi formulir pendaftaran secara online dengan mudah'],
        ['ikon' => 'centang',  'warna' => '', 'judul' => 'Proses Mudah',    'isi' => 'Ikuti langkah-langkah pendaftaran yang sederhana'],
    ];
$persyaratan = $ppdb['persyaratan'] ?? [];
$catatanPersyaratan = $ppdb['catatan_persyaratan'] ?? '';
$alur = $ppdb['alur'] ?? [];
$catatanNik = $ppdb['catatan_nik'] ?? 'NIK wajib diisi dengan angka dan harus terdiri dari tepat 16 karakter.';
$faq = $ppdb['faq'] ?? [];

function ikon_info(string $nama): string {
    $icons = [
        'kalender' => '<rect x="4" y="5" width="16" height="15" rx="2.5"/><path d="M4 10h16M9 3v4M15 3v4"/>',
        'papan'    => '<rect x="5" y="4" width="14" height="17" rx="2.5"/><path d="M9 4V3h6v1M9 11h6M9 15h6"/>',
        'dokumen'  => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/>',
        'centang'  => '<circle cx="12" cy="12" r="8.5"/><path d="m8.5 12.3 2.5 2.5 4.5-5"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 10v6M12 7.5v.2"/>',
        'waktu'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'sekolah'  => '<path d="M3 10 12 4l9 6M5 10v9h14v-9M9 19v-5h6v5"/>',
        'telepon'  => '<path d="M5 3.5h3.2l1.6 4.2-2 1.3a11 11 0 0 0 6.2 6.2l1.3-2 4.2 1.6V18a2.5 2.5 0 0 1-2.7 2.5C9.9 20 4 14.1 3.5 6.2A2.5 2.5 0 0 1 5 3.5z"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . ($icons[$nama] ?? $icons['kalender']) . '</svg>';
}

function rentang_tgl(?string $mulai, ?string $selesai): string {
    $a = tanggal_id($mulai);
    $b = tanggal_id($selesai);
    if ($a && $b && $a !== $b) { return $a . ' – ' . $b; }
    return $a ?: ($b ?: 'Segera diumumkan');
}

$heroBtn1 = $statusEfektif === 'dibuka'
    ? ['Daftar Sekarang', '#daftar']
    : ['Lihat Jadwal PPDB', '#jadwal'];

layout_start([
    'title'       => 'PPDB - ' . $namaSekolah,
    'current'     => 'ppdb',
    'description' => 'Pendaftaran Peserta Didik Baru (PPDB) ' . $namaSekolah,
    'css'         => 'ppdb',
    'js'          => null,
]);
?>
<main>

    <?php ui_hero_slides(
        $tahunPpdb !== '' ? ('TAHUN AJARAN ' . $tahunPpdb) : '',
        ['PPDB'],
        [
            'Mulai langkah pendidikan putra-putri Anda bersama',
            $namaSekolah . '.',
            $statusEfektif === 'dibuka'
                ? 'Pendaftaran sedang dibuka. Isi formulir secara online, lalu lengkapi berkas saat daftar ulang.'
                : ($statusEfektif === 'ditutup'
                    ? 'Pendaftaran PPDB telah ditutup. Pantau informasi terbaru di halaman ini.'
                    : 'Jadwal pendaftaran PPDB belum dibuka. Simak informasi dan persyaratan di bawah ini.'),
        ],
        $heroBtn1,
        null,
        true,
        ['Pelajari Alur', '#alur']
    ); ?>

    <!-- ================= STATUS & JADWAL PPDB (POIN 9 & 10) ================= -->
    <section class="section section--tint" id="jadwal">
        <h2 class="title">Jadwal PPDB<?= $tahunPpdb !== '' ? ' ' . esc($tahunPpdb) : '' ?></h2>

        <div style="max-width:860px;margin:0 auto">
            <?php if ($statusEfektif === 'belum_dibuka'): ?>
                <div style="background:#fffbeb;border:1.5px solid #fcd34d;border-radius:16px;padding:24px 26px;text-align:center;margin-bottom:24px">
                    <span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:12px;font-weight:700;padding:5px 14px;border-radius:99px;margin-bottom:10px;letter-spacing:.03em">
                        JADWAL PPDB BELUM DIBUKA
                    </span>
                    <h3 style="margin:0 0 8px;font-size:20px;color:#78350f">Pendaftaran PPDB Belum Dibuka</h3>
                    <p style="margin:0 auto;max-width:620px;color:#78350f;font-size:14px;line-height:1.65">
                        <?= esc($ppdb['pesan_belum_dibuka'] ?? 'Jadwal pendaftaran PPDB belum dibuka. Silakan pantau halaman ini atau hubungi sekolah.') ?>
                    </p>
                    <?php if (!empty($ppdb['tanggal_buka'])): ?>
                        <p style="margin:12px 0 0;font-weight:600;color:#92400e;font-size:14px">
                            Rencana Pembukaan: <?= esc(tanggal_id($ppdb['tanggal_buka'])) ?>
                            <?php if (!empty($ppdb['tanggal_tutup'])): ?> s.d. <?= esc(tanggal_id($ppdb['tanggal_tutup'])) ?><?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php elseif ($statusEfektif === 'dibuka'): ?>
                <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:16px;padding:20px 24px;text-align:center;margin-bottom:24px">
                    <span style="display:inline-block;background:#dcfce7;color:#166534;font-size:12px;font-weight:700;padding:5px 14px;border-radius:99px;margin-bottom:8px">
                        PENDAFTARAN SEDANG DIBUKA
                    </span>
                    <?php if (!empty($ppdb['tanggal_buka']) || !empty($ppdb['tanggal_tutup'])): ?>
                        <p style="margin:4px 0 0;font-weight:600;color:#14532d;font-size:14px">
                            Periode Pendaftaran: <?= esc(rentang_tgl($ppdb['tanggal_buka'] ?? null, $ppdb['tanggal_tutup'] ?? null)) ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="background:#f3f4f6;border:1.5px solid #d1d5db;border-radius:16px;padding:22px 24px;text-align:center;margin-bottom:24px">
                    <span style="display:inline-block;background:#e5e7eb;color:#374151;font-size:12px;font-weight:700;padding:5px 14px;border-radius:99px;margin-bottom:8px">
                        PPDB TELAH DITUTUP
                    </span>
                    <p style="margin:6px auto 0;max-width:620px;color:#4b5563;font-size:14px;line-height:1.65">
                        <?= esc($ppdb['pesan_ditutup'] ?? 'Pendaftaran PPDB untuk tahun ajaran ini telah ditutup.') ?>
                    </p>
                </div>
            <?php endif; ?>

            <?php if (!empty($jadwal)): ?>
                <div style="display:grid;gap:12px">
                    <?php foreach ($jadwal as $idx => $j): ?>
                        <article style="background:#fff;border:1px solid #e5e4dc;border-radius:14px;padding:16px 20px;display:flex;align-items:flex-start;justify-content:space-between;gap:14px;flex-wrap:wrap">
                            <div style="display:flex;align-items:flex-start;gap:12px;flex:1;min-width:220px">
                                <span style="width:30px;height:30px;border-radius:50%;background:#455a2d;color:#fff;font-weight:700;font-size:13px;display:inline-grid;place-items:center;flex:none"><?= $idx + 1 ?></span>
                                <div>
                                    <h3 style="margin:0 0 4px;font-size:16px;color:#1f2937"><?= esc($j['tahap'] ?? '-') ?></h3>
                                    <?php if (!empty($j['keterangan'])): ?>
                                        <p style="margin:0;font-size:13px;color:#6b7280"><?= esc($j['keterangan']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="font-size:13px;font-weight:600;color:#455a2d;background:#f4f7ee;padding:6px 12px;border-radius:8px;white-space:nowrap">
                                <?= esc(rentang_tgl($j['tanggal_mulai'] ?? null, $j['tanggal_selesai'] ?? null)) ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($statusEfektif !== 'belum_dibuka'): ?>
                <p class="status">Jadwal tahapan PPDB belum diumumkan. Silakan hubungi pihak sekolah.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================= INFORMASI ================= -->
    <?php if (!empty($informasi)): ?>
    <section class="section section--leaf" id="informasi">
        <h2 class="title"><?= esc($informasiJudul) ?></h2>
        <div class="info-grid">
            <?php foreach ($informasi as $idx => $i):
                $wPilihan = strtolower(trim((string) ($i['warna'] ?? '')));
                $warna = in_array($wPilihan, ['green', 'cream'], true)
                    ? $wPilihan
                    : (($idx % 4 === 0 || $idx % 4 === 3) ? 'green' : 'cream');
            ?>
                <article class="info-card info-card--<?= $warna ?>">
                    <span class="info-card__icon"><?= ikon_info((string) ($i['ikon'] ?? 'kalender')) ?></span>
                    <h3><?= esc($i['judul'] ?? '') ?></h3>
                    <p><?= esc($i['isi'] ?? '') ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ================= PERSYARATAN ================= -->
    <section class="section section--leaf" id="persyaratan">
        <h2 class="title"><?= esc($persyaratanJudul) ?></h2>

        <div class="syarat">
            <?php if (!empty($persyaratan)): ?>
                <ul class="syarat__list">
                    <?php foreach ($persyaratan as $p): ?>
                        <li class="syarat__item">
                            <span class="syarat__check" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 12.5 4 4 8-9"/></svg>
                            </span>
                            <span><?= esc($p) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="status">Daftar persyaratan pendaftaran akan segera diumumkan. Silakan hubungi pihak sekolah.</p>
            <?php endif; ?>

            <?php if ($catatanPersyaratan !== ''): ?>
                <p class="catatan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3.5 2.5 20h19z"/><path d="M12 10v4.5M12 17.3v.2"/>
                    </svg>
                    <span><?= esc($catatanPersyaratan) ?></span>
                </p>
            <?php endif; ?>
        </div>
    </section>

    <!-- ================= ALUR ================= -->
    <?php if (!empty($alur)): ?>
    <section class="section section--leaf" id="alur">
        <h2 class="title">Alur Pendaftaran</h2>

        <div class="alur">
            <?php foreach ($alur as $n => $a): $no = $n + 1; ?>
                <article class="step step--<?= $no ?> <?= $no % 2 ? 'step--green' : 'step--cream' ?>">
                    <div class="step__head">
                        <span class="step__num"><?= $no ?></span>
                        <h3><?= esc($a['judul'] ?? '') ?></h3>
                    </div>
                    <p><?= esc($a['isi'] ?? '') ?></p>
                </article>
            <?php endforeach; ?>

            <?php if (count($alur) === 5): ?>
            <svg class="arrow arrow--1" viewBox="0 0 48 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h41M35 4l9 8-9 8"/></svg>
            <svg class="arrow arrow--2" viewBox="0 0 90 50" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 10h25q14 0 14 14v20M35 34l10 10 10-10"/></svg>
            <svg class="arrow arrow--3" viewBox="0 0 90 50" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M45 2v22q0 12-14 12H6M16 26 6 36l10 10"/></svg>
            <svg class="arrow arrow--4" viewBox="0 0 48 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M45 12H4M13 4 4 12l9 8"/></svg>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ================= PERHATIKAN NIK ================= -->
    <section class="section section--tint" id="nik">
        <div class="nik">
            <div class="nik__head">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3.5 2.5 20h19z"/><path d="M12 10v4.5M12 17.3v.2"/>
                </svg>
                <h2>Perhatikan Data NIK</h2>
            </div>

            <div class="nik__body">
                <p><?= esc($catatanNik) ?></p>

                <div class="nik__cmp">
                    <div class="nik__box nik__box--ok">
                        <b>BENAR</b>
                        <strong>1234567890123456</strong>
                        16 digit.
                    </div>
                    <div class="nik__box nik__box--bad">
                        <b>SALAH</b>
                        <strong>123456789012345</strong>
                        Hanya 15 digit.
                    </div>
                </div>

                <p class="nik__note">* Contoh NIK di atas bukan NIK nyata. Gunakan NIK sesuai dokumen resmi.</p>
            </div>
        </div>
    </section>

    <!-- ================= SIAP MENDAFTAR ================= -->
    <section class="cta" id="daftar">
        <?php if (!$ppdb['api_ok']): ?>
            <h2>Siap Mendaftar?</h2>
            <p>Informasi pendaftaran gagal dimuat. Periksa koneksi internet Anda lalu coba lagi.</p>
            <a class="btn-cta" href="<?= page_url('ppdb') ?>#daftar">Coba Lagi</a>
        <?php elseif ($statusEfektif === 'belum_dibuka'): ?>
            <h2>PPDB Belum Dibuka</h2>
            <p><?= esc($ppdb['pesan_belum_dibuka']) ?></p>
            <a class="btn-cta" href="<?= page_url('kontak') ?>">Hubungi Kami</a>
        <?php elseif ($statusEfektif === 'ditutup'): ?>
            <h2>Pendaftaran PPDB Ditutup</h2>
            <p><?= esc($ppdb['pesan_ditutup']) ?></p>
            <a class="btn-cta" href="<?= page_url('kontak') ?>">Hubungi Kami</a>
        <?php elseif ($ppdb['status'] === 'ada'): ?>
            <h2>Siap Mendaftar?</h2>
            <p>Pastikan data sudah disiapkan sebelum mengisi formulir.<br>Pendaftaran dilakukan melalui formulir online sekolah.</p>
            <a class="btn-cta" href="<?= esc($ppdb['url']) ?>" target="_blank" rel="noopener">
                Buka Formulir
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
            <?php if ($ppdb['embed']): ?>
                <div class="form-embed">
                    <iframe src="<?= esc($ppdb['embed']) ?>" title="Formulir PPDB <?= esc($namaSekolah) ?>" loading="lazy">Memuat formulir&hellip;</iframe>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <h2>Siap Mendaftar?</h2>
            <p>Formulir PPDB belum tersedia. Silakan hubungi sekolah.</p>
            <a class="btn-cta" href="<?= page_url('kontak') ?>">Hubungi Kami</a>
        <?php endif; ?>
    </section>

    <!-- ================= PERTANYAAN UMUM ================= -->
    <?php if (!empty($faq)): ?>
    <section class="section section--leaf" id="faq">
        <h2 class="title">Pertanyaan Umum</h2>

        <div class="faq">
            <?php foreach ($faq as $f): ?>
                <details>
                    <summary>
                        <?= esc($f['q'] ?? '') ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <p><?= esc($f['a'] ?? '') ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- ================= BANTUAN ================= -->
    <section class="section section--tint" id="bantuan">
        <div class="bantuan">
            <h3>Kesulitan Mengisi Formulir ?</h3>
            <p>Hubungi pihak sekolah untuk mendapatkan bantuan pengisian formulir.</p>
            <a class="btn-hubungi" href="<?= page_url('kontak') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 3.5h3.2l1.6 4.2-2 1.3a11 11 0 0 0 6.2 6.2l1.3-2 4.2 1.6V18a2.5 2.5 0 0 1-2.7 2.5C9.9 20 4 14.1 3.5 6.2A2.5 2.5 0 0 1 5 3.5z"/>
                </svg>
                Hubungi Kami
            </a>
        </div>
    </section>

</main>
<?php layout_end(); ?>
