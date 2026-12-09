<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
require_once __DIR__ . '/../../lib/api.php';
/**
 * Halaman Program Pembiasaan - dibuka lewat '?page=program-pembiasaan'
 * Data: GET /api/public/program-pembiasaan (enam program, urut Senin-Sabtu).
 */
$program = sikesa_program();       // Panggil GET /api/public/program-pembiasaan (6 hari tetap Senin-Sabtu; null = API mati)
$HARI = ['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => "Jum'at", 'sabtu' => 'Sabtu']; // Peta label hari

layout_start([ // Bungkus dengan template utama + css/pages/program.css
    'title'       => 'Program Pembiasaan - SD Negeri Kedungsari 1',
    'current'     => 'program', // Tandai menu "Program" aktif di navbar
    'description' => 'Program pembiasaan harian SD Negeri Kedungsari 1, Senin sampai Sabtu',
    'css'         => 'program', // Muat CSS khusus halaman Program Pembiasaan
]);
?>
<main>
    <?php ui_hero('Program Pembiasaan', 'Membentuk karakter lewat kebiasaan baik setiap hari<br>SD NEGERI KEDUNGSARI 1'); ?> <!-- Banner judul atas -->

    <section class="section section--leaf" id="program">
        <h2 class="title">Enam Hari, Enam Kebiasaan</h2>

        <?php if ($program === null): ?> <!-- Keadaan 1: API gagal dihubungi -->
            <div class="status status--gagal" role="alert">
                <p>Program pembiasaan gagal dimuat. Periksa koneksi internet lalu coba lagi.</p>
                <a class="pill pill--solid" href="<?= page_url('program') ?>">Coba Lagi</a>
            </div>
        <?php elseif (!$program): ?> <!-- Keadaan 2: tabel program_pembiasaan kosong -->
            <p class="status">Belum ada data program pembiasaan.</p>
        <?php else: ?> <!-- Keadaan 3: tampilkan 6 kartu pembiasaan Senin-Sabtu -->
            <div class="program-grid">
                <?php foreach ($program as $p): ?>
                    <article class="program-card">
                        <span class="program-card__hari"><?= esc($HARI[$p['hari']] ?? ucfirst((string) $p['hari'])) ?></span> <!-- Badge hari -->
                        <?php if (!empty($p['ikon'])): ?>
                            <img class="program-card__ikon" src="<?= esc(sikesa_img($p['ikon'])) ?>" alt="" loading="lazy"> <!-- Ikon/foto program -->
                        <?php endif; ?>
                        <h3><?= esc($p['nama_program']) ?></h3> <!-- Nama program (mis. Senin Disiplin) -->
                        <?php if (!empty($p['deskripsi'])): ?><p><?= esc($p['deskripsi']) ?></p><?php endif; ?> <!-- Deskripsi kegiatan -->
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php layout_end(); ?>