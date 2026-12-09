<?php
/** Navbar bersama (dipanggil dari layouts/main.php). Butuh: $current (kunci menu aktif), page_url(), asset(). */
$menu = [ // Daftar teks & urutan menu navbar Website Publik (ubah teks atau urutan di sini untuk live edit!)
    'home'    => 'Beranda', // Tautan ke halaman Beranda
    'profil'  => 'Profil', // Tautan ke halaman Profil & Guru
    'berita'  => 'Berita', // Tautan ke halaman Kegiatan & Prestasi
    'program' => 'Program', // Tautan ke halaman Program Pembiasaan
    'ekstra'  => 'Ekstra', // Tautan ke halaman Ekstrakurikuler
    'galeri'  => 'Galeri', // Tautan ke halaman Galeri
    'mading'  => 'Mading', // Tautan ke halaman Mading Digital
    'kontak'  => 'Hubungi Kami', // Tautan ke halaman Kontak
];
?>
<header class="site-header" id="navbar"> <!-- Header hijau sticky di bagian atas -->
    <nav class="navbar" aria-label="Menu utama"> <!-- Wadah flexbox logo + daftar menu -->
        <a href="<?= esc(page_url('home')) ?>" class="navbar__brand"> <!-- Klik logo kembali ke Beranda -->
            <img src="<?= asset('icon/logo_sekolah.png') ?>" alt="" width="42" height="42"> <!-- Logo sekolah -->
            <span>SD NEGERI KEDUNGSARI 1</span> <!-- Nama sekolah di sebelah logo -->
        </a>

        <button class="navbar__toggle" id="navToggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="navMenu"> <!-- Tombol hamburger di layar HP -->
            <span></span><span></span><span></span> <!-- 3 garis ikon hamburger -->
        </button>

        <ul class="navbar__menu" id="navMenu"> <!-- Daftar menu navigasi -->
            <?php foreach ($menu as $key => $label): ?> <!-- Loop setiap item dari array $menu di atas -->
                <li><a href="<?= esc(page_url($key)) ?>"<?= $current === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= esc($label) ?></a></li> <!-- Tandai class is-active jika sedang dibuka -->
            <?php endforeach; ?>
            <li class="navbar__cta"><a href="<?= esc(page_url('ppdb')) ?>" class="btn-ppdb<?= $current === 'ppdb' ? ' is-active' : '' ?>"<?= $current === 'ppdb' ? ' aria-current="page"' : '' ?>>Daftar PPDB</a></li> <!-- Tombol oranye CTA Daftar PPDB -->
        </ul>
    </nav>
</header>
