<?php
/** Footer bersama. Butuh: page_url(), base_url(), esc(). Data kontak dari partials/site-info.php. */
$info = site_info(); // Ambil alamat, telepon, email, sosmed, & peta dari 1 sumber (site-info.php)
?>
<footer class="footer"> <!-- Footer hijau gradasi (diatur di style.css .footer) -->
    <div class="footer__inner"> <!-- Grid 4 kolom: Brand, Informasi Sekolah, Sosmed, Kontak & Peta -->
        <div class="footer__brand"> <!-- Kolom 1: Logo & deskripsi singkat sekolah -->
            <div class="footer__logo">
                <img src="<?= asset('icon/logo_sekolah.png') ?>" alt="Logo">
                <strong>SD NEGERI KEDUNGSARI 1</strong>
            </div>
            <p>Situs resmi SD Negeri Kedungsari 1 untuk informasi akademik dan kegiatan sekolah.</p>
        </div>

        <div class="footer__col"> <!-- Kolom 2: Daftar tautan cepat ke semua halaman website -->
            <h4>Informasi Sekolah</h4>
            <ul>
                <li><a href="<?= page_url('profil') ?>#visi-misi">Visi &amp; Misi</a></li>
                <li><a href="<?= page_url('ppdb') ?>">Pendaftaran Siswa Baru</a></li>
                <li><a href="<?= page_url('berita') ?>">Kegiatan &amp; Prestasi</a></li>
                <li><a href="<?= page_url('program') ?>">Program Pembiasaan</a></li>
                <li><a href="<?= page_url('ekstra') ?>">Ekstrakurikuler</a></li>
                <li><a href="<?= page_url('mading') ?>">Mading Karya Siswa</a></li>
                <li><a href="<?= page_url('profil') ?>#guru">Guru &amp; Karyawan</a></li>
                <li><a href="<?= page_url('kontak') ?>">Hubungi Kami</a></li>
            </ul>
        </div>

        <div class="footer__col"> <!-- Kolom 3: Tautan media sosial dari site-info.php -->
            <h4>Sosial media</h4>
            <ul>
                <li><a href="<?= esc($info['instagram']) ?>" target="_blank" rel="noopener">Instagram</a></li>
                <li><a href="<?= esc($info['facebook']) ?>" target="_blank" rel="noopener">Facebook</a></li>
            </ul>
        </div>

        <div class="footer__col footer__contact"> <!-- Kolom 4: Alamat, telepon, email, & embed Google Maps -->
            <h4>Kontak &amp; Lokasi</h4>
            <ul>
                <li><?= esc($info['alamat']) ?></li>
                <li><?= esc($info['telepon']) ?></li>
                <li><?= esc($info['email']) ?></li>
            </ul>
            <iframe class="footer__map" loading="lazy" title="Lokasi sekolah" src="<?= esc($info['peta']) ?>"></iframe> <!-- Peta sekolah (lazy load biar cepat) -->
        </div>
    </div>
    <div class="footer__copy">&copy; <?= date('Y') ?> SD Negeri Kedungsari 1. Semua hak dilindungi.</div> <!-- Baris hak cipta tahun otomatis -->
</footer>
