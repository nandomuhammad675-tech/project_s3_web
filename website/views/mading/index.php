<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
require_once __DIR__ . '/../../lib/api.php';
/**
 * Halaman Mading (Karya Siswa) - dibuka lewat '?page=mading[&hal=2]'
 * Data: GET /api/public/mading (hanya karya status_tampil = 1). Tiga keadaan: ada / kosong / gagal memuat.
 * Desain kartu, saringan kategori, dan paginasi sama dengan Kegiatan & Prestasi (kartu .kartu--post di style.css).
 */
$perHalaman = 9; // Jumlah karya mading per halaman (grid 3x3)
$hal      = max(1, (int) ($_GET['hal'] ?? 1)); // Nomor halaman aktif
$kategori = trim((string) ($_GET['kategori'] ?? '')); // Baca filter kategori dinamis dari URL (?kategori=Puisi)
$mading   = sikesa_mading($hal, $perHalaman, $kategori);          // Panggil GET /api/public/mading (null = API mati)
$items    = $mading['items'] ?? []; // Daftar karya siswa di halaman ini
$totalHal = max(1, (int) ceil((int) ($mading['total'] ?? 0) / $perHalaman)); // Hitung total halaman
if ($mading !== null && $hal > $totalHal) { $hal = $totalHal; $mading = sikesa_mading($hal, $perHalaman, $kategori); $items = $mading['items'] ?? []; } // Clamp halaman
$kategoriAll = $mading['kategori_tersedia'] ?? [];               // Daftar kategori unik otomatis dari database (Puisi, Gambar, Poster, dst.)
if ($kategori !== '' && !in_array($kategori, $kategoriAll, true) && $mading !== null && !$items) { $kategori = ''; $mading = sikesa_mading($hal, $perHalaman); $items = $mading['items'] ?? []; $totalHal = max(1, (int) ceil((int) ($mading['total'] ?? 0) / $perHalaman)); } // Jika kategori di URL tidak ada, kembali ke Semua
$urlHal   = static fn(int $h): string => page_url('mading', array_filter(['kategori' => $kategori, 'hal' => $h > 1 ? $h : null])); // Generator URL paginasi

layout_start([ // Bungkus dengan template utama views/layouts/main.php
    'title'       => 'Mading Karya Siswa - SD Negeri Kedungsari 1',
    'current'     => 'mading', // Tandai menu "Mading" aktif di navbar
    'description' => 'Mading karya siswa SD Negeri Kedungsari 1 - gambar, tulisan, dan kreasi siswa',
]);
?>
<main>
    <?php ui_hero('Mading', 'Karya siswa-siswi yang membanggakan<br>SD NEGERI KEDUNGSARI 1'); ?> <!-- Banner judul atas -->

    <section class="section section--leaf" id="mading">
        <h2 class="title">Karya Siswa</h2>

        <?php if ($kategoriAll): ?> <!-- Tampilkan filter kategori hanya jika ada kategori di database -->
        <nav class="filter" aria-label="Saring menurut kategori"> <!-- Baris tombol pil filter kategori dinamis -->
            <a class="pill<?= $kategori === '' ? ' pill--solid' : '' ?>" href="<?= esc(page_url('mading', [], 'mading')) ?>"<?= $kategori === '' ? ' aria-current="true"' : '' ?>>Semua</a>
            <?php foreach ($kategoriAll as $k): ?>
                <a class="pill<?= $kategori === $k ? ' pill--solid' : '' ?>" href="<?= esc(page_url('mading', ['kategori' => $k], 'mading')) ?>"<?= $kategori === $k ? ' aria-current="true"' : '' ?>><?= esc($k) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if ($mading === null): ui_gagal('Data mading', $urlHal($hal) . '#mading'); // Keadaan 1: API gagal
        elseif (!$items): ui_kosong($kategori !== '' ? 'Belum ada karya pada kategori ' . $kategori . '.' : 'Belum ada karya yang dipublikasikan.'); // Keadaan 2: kosong
        else: ?> <!-- Keadaan 3: ada karya -> tampilkan grid 3 kolom -->
            <div class="grid grid--3 grid--center">
                <?php foreach ($items as $k): ?>
                    <article class="kartu kartu--post">
                        <img class="kartu__img" src="<?= esc(sikesa_img($k['file_gambar'] ?? '')) ?>" alt="<?= esc($k['judul_karya']) ?>" loading="lazy" width="600" height="400"> <!-- Foto karya -->
                        <div class="kartu__body">
                            <?php if (!empty($k['kategori'])): ?><span class="badge"><?= esc($k['kategori']) ?></span><?php endif; ?> <!-- Badge kategori -->
                            <h3><?= esc($k['judul_karya']) ?></h3> <!-- Judul karya -->
                            <?php if (!empty($k['nama_penulis'])): ?><p class="kartu__meta">Oleh <?= esc($k['nama_penulis']) ?></p><?php endif; ?> <!-- Nama siswa penulis -->
                            <?php if (!empty($k['deskripsi'])): ?><p><?= esc($k['deskripsi']) ?></p><?php endif; ?> <!-- Deskripsi singkat -->
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php ui_pager($hal, $totalHal, $urlHal, 'Halaman mading', 'mading'); ?> <!-- Navigasi paginasi -->
        <?php endif; ?>
    </section>
</main>
<?php layout_end(); ?>
