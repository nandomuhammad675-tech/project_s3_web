<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
require_once __DIR__ . '/../../lib/api.php';
/**
- Kegiatan & Prestasi. Daftar: /?page=kegiatan[&kategori=prestasi][&hal=2]. Detail: /?page=kegiatan&slug=e12
- Data: GET /api/public/event (hanya status_tampil = 1, terbaru di atas; urutan & halaman dari server).
 */
if (isset($_GET['slug'])) { require __DIR__ . '/detail.php'; return; } // Jika ada ?slug=..., alihkan ke halaman detail kegiatan

$kategoriAll = sikesa_kategori(); // Daftar 4 kategori resmi (kegiatan, event, prestasi, kolaborasi) dari lib/api.php
$kategori    = (string) ($_GET['kategori'] ?? ''); // Baca filter kategori aktif dari URL (?kategori=...)
if (!isset($kategoriAll[$kategori])) { $kategori = ''; } // Jika kategori di URL tidak dikenal, reset ke "Semua"
$perHalaman  = 6; // Jumlah kartu kegiatan per halaman (ubah angka ini untuk live edit paginasi!)
$hal         = max(1, (int) ($_GET['hal'] ?? 1)); // Nomor halaman aktif (minimal 1)

$data  = sikesa_event($kategori ?: null, $hal, $perHalaman);       // Panggil GET /api/public/event (null = API gagal/mati)
$items = $data['items'] ?? []; // Daftar kegiatan pada halaman ini
$total = (int) ($data['total'] ?? 0); // Total seluruh kegiatan sesuai filter
$totalHal = max(1, (int) ceil($total / $perHalaman)); // Hitung total halaman paginasi
if ($data !== null && $hal > $totalHal) { $hal = $totalHal; $data = sikesa_event($kategori ?: null, $hal, $perHalaman); $items = $data['items'] ?? []; } // Jika ?hal= melebihi batas, tarik halaman terakhir

$urlHal = static fn(int $h): string => page_url('berita', array_filter(['kategori' => $kategori, 'hal' => $h > 1 ? $h : null])); // Pembuat URL tombol paginasi (tetap bawa filter kategori)

layout_start([ // Bungkus dengan kerangka utama views/layouts/main.php
    'title'       => ($kategori ? $kategoriAll[$kategori] . ' - ' : '') . 'Kegiatan & Prestasi - SD Negeri Kedungsari 1',
    'current'     => 'berita', // Tandai menu "Berita" aktif di navbar
    'description' => 'Kegiatan, event, prestasi, dan kolaborasi terbaru SD Negeri Kedungsari 1',
    'css'         => [], // Pakai gaya kartu .kartu--post bersama dari style.css
]);
?>
<main>
    <?php ui_hero('Kegiatan & Prestasi', 'Informasi terbaru dan kabar terkini seputar kegiatan<br>SD NEGERI KEDUNGSARI 1'); ?> <!-- Banner judul atas -->

    <section class="section section--leaf" id="berita">
        <h2 class="title">Kegiatan &amp; Prestasi</h2>

        <nav class="filter" aria-label="Saring menurut kategori"> <!-- Baris tombol pil filter kategori -->
            <a class="pill<?= $kategori === '' ? ' pill--solid' : '' ?>" href="<?= esc(page_url('berita', [], 'berita')) ?>"<?= $kategori === '' ? ' aria-current="true"' : '' ?>>Semua</a> <!-- Tombol tampilkan semua kategori -->
            <?php foreach ($kategoriAll as $k => $label): ?> <!-- Loop tombol untuk tiap kategori -->
                <a class="pill<?= $kategori === $k ? ' pill--solid' : '' ?>" href="<?= esc(page_url('berita', ['kategori' => $k], 'berita')) ?>"<?= $kategori === $k ? ' aria-current="true"' : '' ?>><?= esc($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($data === null): ui_gagal('Daftar kegiatan', $urlHal($hal) . '#berita'); // Keadaan 1: API gagal/mati -> tampil tombol Coba Lagi
        elseif (!$items): ui_kosong($kategori ? 'Belum ada ' . strtolower($kategoriAll[$kategori]) . ' yang dipublikasikan.' : 'Belum ada kegiatan yang dipublikasikan.'); // Keadaan 2: API sukses tapi data kosong
        else: ?> <!-- Keadaan 3: ada data -> tampilkan grid kartu -->
            <div class="grid grid--2 grid--center"> <!-- Grid 2 kolom rata tengah -->
                <?php foreach ($items as $b): ?> <!-- Loop setiap item event -->
                    <article class="kartu kartu--post">
                        <a class="kartu__link" href="<?= esc(page_url('berita', ['slug' => $b['slug']])) ?>"> <!-- Klik kartu -> buka detail.php -->
                            <img class="kartu__img" src="<?= esc(sikesa_img($b['foto'])) ?>" alt="" loading="lazy" width="600" height="400"> <!-- Foto banner -->
                            <div class="kartu__body">
                                <?php if ($b['kategori'] !== ''): ?><span class="badge"><?= esc($kategoriAll[$b['kategori']] ?? ucfirst($b['kategori'])) ?></span><?php endif; ?> <!-- Badge kategori -->
                                <h3><?= esc($b['judul']) ?></h3> <!-- Judul event (anti-XSS pakai esc()) -->
                                <?php if ($b['ringkas'] !== ''): ?><p><?= esc($b['ringkas']) ?></p><?php endif; ?> <!-- Cuplikan deskripsi -->
                                <?php if ($b['tanggal'] !== ''): ?><time datetime="<?= esc($b['tanggal']) ?>"><?= esc(tanggal_id($b['tanggal'])) ?></time><?php endif; ?> <!-- Tanggal format Indonesia -->
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php ui_pager($hal, $totalHal, $urlHal, 'Halaman kegiatan', 'berita'); ?> <!-- Navigasi tombol halaman 1, 2, ... -->
        <?php endif; ?>
    </section>
</main>
<?php layout_end(); ?>