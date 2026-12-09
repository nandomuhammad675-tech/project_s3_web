<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
/**
 * Halaman Profil (Sejarah, Sambutan, Visi & Misi, Guru) - SD Negeri Kedungsari 1
 * SATU FILE. Letakkan di: website/views/guru/index.php
 */

$current = 'profil';

// ===== DATA =====
$data = [
    'title' => 'Profil - SD Negeri Kedungsari 1',

    // ---- Visi & Misi ----
    'visi' => 'Menumbuhkan kebaikan budi dan kecerdasan anak dalam kehangatan keluarga sekolah.',
    'misi' => [
        'Membangun iklim akademik yang mendalam dengan mengintegrasikan eksplorasi, kolaborasi, dan refleksi untuk mendukung pencapaian visi sekolah.',
        'Menyiapkan lulusan yang memiliki karakter yang kuat, kemampuan berpikir kritis, inovatif, serta memiliki daya saing yang tinggi melalui pendidikan yang mengutamakan pembelajaran mendalam.',
        'Menyelenggarakan pembelajaran berbasis teknologi dan informasi yang mendorong kolaborasi, kreativitas, dan penguasaan soft skill.',
        'Melaksanakan dan menjamin mutu layanan akademik standar nasional dan internasional yang mendukung pembelajaran mendalam.',
        'Memberikan layanan manajerial yang bermutu dan berkolaborasi dengan Dunia Usaha dan Dunia Industri (DUDI).',
    ],

    // ---- Guru ----
    'kepsek' => null,   // diisi dari database (Guru berjabatan "Kepala Sekolah")

    'guru'   => null,   // diisi dari database; tetap null bila API tidak terjangkau
];
require_once __DIR__ . '/../../lib/api.php'; // Muat penghubung API publik
$data = sikesa_guru($data); // Ambil daftar guru aktif + ekskul ampuannya dari GET /api/public/guru (pisahkan Kepala Sekolah & Guru)
extract($data); // Pecah key array ($visi, $misi, $kepsek, $guru, $title) jadi variabel lokal

layout_start([ // Bungkus dengan layout utama + css/pages/guru.css
    'title'       => $title ?? 'SD Negeri Kedungsari 1',
    'current'     => 'profil', // Tandai menu "Profil" aktif di navbar
    'description' => 'Website resmi SD Negeri Kedungsari 1 - Cerdas, Berkarakter, Berprestasi',
    'css'         => 'guru', // Muat CSS khusus halaman Profil/Guru
]);
?>
<main>

    <!-- ================= HERO (foto berganti otomatis + teks mengetik berulang) ================= -->
        <?php ui_hero('Profil', 'Mengenal lebih dekat<br>SD NEGERI KEDUNGSARI 1'); ?>

    <!-- ================= SEJARAH ================= -->
    <section class="section section--leaf" id="sejarah">
        <h2 class="title">Sejarah</h2>

        <article class="sejarah-card">
            <h3 class="title title--sm">Awal Berdirinya</h3>

            <h4>26 Januari 1953</h4>
            <p>SDN Kedungsari 1 merupakan salah satu sekolah jenjang SD berstatus Negeri yang berada di wilayah Kec. Tarokan, Kab. Kediri, Jawa Timur. SDN Kedungsari 1 didirikan pada tanggal 26 Januari 1953 dengan Nomor SK Pendirian yang berada dalam naungan Kementerian Pendidikan dan Kebudayaan. Dalam kegiatan pembelajaran, sekolah yang memiliki 234 siswa ini dibimbing oleh 15 guru yang profesional di bidangnya. Kepala Sekolah SDN Kedungsari 1 saat ini adalah Fipin Nur Widyarini. Operator yang bertanggung jawab adalah Achmad Yunus.</p>
            <p>Dengan adanya keberadaan SDN Kedungsari 1, diharapkan dapat memberikan kontribusi dalam mencerdaskan anak bangsa di wilayah Kec. Tarokan, Kab. Kediri.</p>

            <h4>Akreditasi dan Sertifikasi</h4>
            <p>Sekolah ini telah terakreditasi B dengan Nomor SK Akreditasi 1334/BAN-SM/SK/2019 pada tanggal 30 November 2019.</p>

            <h4>Peserta Didik</h4>
            <p>Pada saat artikel ini ditulis, SDN Kedungsari 1 memiliki total 234 siswa yang terdiri dari 129 siswa laki-laki dan 105 siswa perempuan, di mana jumlah siswa laki-laki lebih banyak dari siswa perempuan.</p>
        </article>
    </section>

    <!-- ================= SAMBUTAN KEPALA SEKOLAH ================= -->
    <section class="section section--tint" id="sambutan">
        <h2 class="title">Sambutan Kepala Sekolah</h2>

        <div class="sambutan">
            <div class="sambutan__photo">
                <img src="<?= $kepsek ? esc(sikesa_img($kepsek['foto'])) : asset('img/guru-default.svg') ?>" alt="<?= $kepsek ? esc($kepsek['nama']) : 'Kepala Sekolah' ?>">
            </div>

            <div class="sambutan__card">
                <blockquote>"<?= esc($visi) ?>"</blockquote>
                <p>Selamat datang di SD Negeri Kedungsari 1. Kami percaya bahwa pendidikan dasar adalah pondasi utama pembentukan jiwa. Setiap anak memiliki keunikan dan potensi tersendiri yang kami rawat dengan penuh ketulusan, rasa aman, dan kasih sayang.</p>
                <p>Melalui kerja sama erat bersama para orang tua, kami berkomitmen memberikan generasi yang berakhlak mulia, berwawasan luas, serta siap menyongsong masa depan dengan percaya diri.</p>

                <div class="sambutan__name">
                    <?php if ($kepsek): ?><strong><?= esc($kepsek['nama']) ?></strong><?php endif; ?>
                    <small><?= esc(($kepsek['jabatan'] ?? '') ?: 'Kepala Sekolah') ?> SDN Kedungsari 1</small>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= VISI & MISI ================= -->
    <section class="section" id="visi-misi">
        <h2 class="title">Visi &amp; Misi</h2>

        <div class="visimisi">
            <div class="visi">
                <h3>VISI</h3>
                <p>"<?= esc($visi) ?>"</p>
            </div>

            <div class="misi">
                <h3>MISI</h3>
                <ol>
                    <?php foreach ($misi as $m): ?>
                        <li><?= esc($m) ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </section>

    <!-- ================= GURU (hanya akun aktif, NIP/email/HP tidak pernah tampil di publik) ================= -->
    <section class="section section--leaf" id="guru">
        <?php if ($guru === null): ?> <!-- Keadaan 1: API gagal dihubungi -->
            <h2 class="title">Guru &amp; Karyawan</h2>
            <?php ui_gagal('Data guru', page_url('profil', [], 'guru')); ?>
        <?php elseif (!$kepsek && !$guru): ?> <!-- Keadaan 2: belum ada data guru di DB -->
            <h2 class="title">Guru &amp; Karyawan</h2>
            <?php ui_kosong('Belum ada data guru yang dipublikasikan.'); ?>
        <?php else: ?> <!-- Keadaan 3: tampilkan Kepala Sekolah di atas, lalu grid Guru-Guru di bawah -->
            <?php if ($kepsek): ?>
            <h2 class="title">Kepala Sekolah</h2>

            <figure class="guru guru--kepsek"> <!-- Kartu khusus Kepala Sekolah -->
                <img src="<?= sikesa_img($kepsek['foto']) ?>" alt="<?= esc($kepsek['nama']) ?>" loading="lazy">
                <figcaption>
                    <strong><?= esc($kepsek['nama']) ?></strong>
                    <?php if (!empty($kepsek['jabatan'])): ?><em><?= esc($kepsek['jabatan']) ?></em><?php endif; ?>
                    <?php if (!empty($kepsek['ekskul'])): ?><span>Guru Ekstra <?= esc(implode(', ', $kepsek['ekskul'])) ?></span><?php endif; ?>
                </figcaption>
            </figure>
            <?php endif; ?>

            <?php if ($guru): ?>
            <h2 class="title<?= $kepsek ? ' title--gap' : '' ?>">Guru - Guru</h2>

            <div class="guru-grid"> <!-- Grid kartu daftar guru aktif -->
                <?php foreach ($guru as $g): ?>
                    <figure class="guru">
                        <img src="<?= sikesa_img($g['foto']) ?>" alt="<?= esc($g['nama']) ?>" loading="lazy">
                        <figcaption>
                            <strong><?= esc($g['nama']) ?></strong> <!-- Nama guru -->
                            <?php if (!empty($g['jabatan'])): ?><em><?= esc($g['jabatan']) ?></em><?php endif; ?> <!-- Jabatan guru -->
                            <?php if (!empty($g['ekskul'])): ?><span>Guru Ekstra <?= esc(implode(', ', $g['ekskul'])) ?></span><?php endif; ?> <!-- Label pembina ekskul -->
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

</main>
<?php layout_end(); ?>