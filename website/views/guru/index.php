<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
require_once __DIR__ . '/../../lib/api.php';
/**
 * Halaman Profil (Sejarah, Sambutan, Visi & Misi, Guru) - dinamis dari Pengaturan Admin & Data Guru API.
 */
$current = 'profil';
$info    = site_info();
$profil  = sikesa_profil();
$namaSekolah = $info['nama'] ?: 'SD Negeri Kedungsari 1';

$data = [
    'title'  => 'Profil - ' . $namaSekolah,
    'visi'   => $profil['visi'],
    'misi'   => $profil['misi'],
    'kepsek' => null,
    'guru'   => null,
];
$data = sikesa_guru($data);
extract($data);

layout_start([
    'title'       => $title,
    'current'     => 'profil',
    'description' => $info['deskripsi'] ?: ('Profil resmi ' . $namaSekolah),
    'css'         => 'guru',
]);
?>
<main>

    <?php ui_hero('Profil', 'Mengenal lebih dekat<br>' . esc(strtoupper($namaSekolah))); ?>

    <!-- ================= SEJARAH ================= -->
    <section class="section section--leaf" id="sejarah">
        <h2 class="title">Sejarah</h2>

        <article class="sejarah-card">
            <h3 class="title title--sm">Profil &amp; Perjalanan Sekolah</h3>
            <?php foreach ($profil['sejarah'] as $blok): ?>
                <?php if (!empty($blok['judul'])): ?><h4><?= esc($blok['judul']) ?></h4><?php endif; ?>
                <?php foreach ((array) ($blok['isi'] ?? []) as $paragraf): ?>
                    <p><?= esc($paragraf) ?></p>
                <?php endforeach; ?>
            <?php endforeach; ?>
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
                <?php foreach ($profil['sambutan'] as $paragraf): ?>
                    <p><?= esc($paragraf) ?></p>
                <?php endforeach; ?>

                <div class="sambutan__name">
                    <?php if ($kepsek): ?><strong><?= esc($kepsek['nama']) ?></strong><?php endif; ?>
                    <small><?= esc(($kepsek['jabatan'] ?? '') ?: 'Kepala Sekolah') ?> <?= esc($namaSekolah) ?></small>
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

    <!-- ================= GURU ================= -->
    <section class="section section--leaf" id="guru">
        <?php if ($guru === null): ?>
            <h2 class="title">Guru &amp; Karyawan</h2>
            <?php ui_gagal('Data guru', page_url('profil', [], 'guru')); ?>
        <?php elseif (!$kepsek && !$guru): ?>
            <h2 class="title">Guru &amp; Karyawan</h2>
            <?php ui_kosong('Belum ada data guru yang dipublikasikan.'); ?>
        <?php else: ?>
            <?php if ($kepsek): ?>
            <h2 class="title">Kepala Sekolah</h2>

            <figure class="guru guru--kepsek">
                <img src="<?= sikesa_img($kepsek['foto']) ?>" alt="<?= esc($kepsek['nama']) ?>" loading="lazy">
                <figcaption>
                    <strong><?= esc($kepsek['nama']) ?></strong>
                    <?php if (!empty($kepsek['jabatan'])): ?><em><?= esc($kepsek['jabatan']) ?></em><?php endif; ?>
                    <?php if (!empty($kepsek['ekskul'])): ?><span>Guru Ekstra <?= esc(implode(', ', $kepsek['ekskul'])) ?></span><?php endif; ?>
                </figcaption>
            </figure>
            <?php endif; ?>

            <?php if ($guru): ?>
            <h2 class="title<?= $kepsek ? ' title--gap' : '' ?>">Guru &amp; Staf</h2>

            <div class="guru-grid">
                <?php foreach ($guru as $g): ?>
                    <figure class="guru">
                        <img src="<?= sikesa_img($g['foto']) ?>" alt="<?= esc($g['nama']) ?>" loading="lazy">
                        <figcaption>
                            <strong><?= esc($g['nama']) ?></strong>
                            <?php if (!empty($g['jabatan'])): ?><em><?= esc($g['jabatan']) ?></em><?php endif; ?>
                            <?php if (!empty($g['ekskul'])): ?><span>Guru Ekstra <?= esc(implode(', ', $g['ekskul'])) ?></span><?php endif; ?>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

</main>
<?php layout_end(); ?>
