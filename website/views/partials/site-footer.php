<?php
/** Footer bersama. Seluruh identitas, kontak, media sosial, dan peta dinamis dari Pengaturan Admin. */
$info = site_info();
$namaSekolah = $info['nama'] ?: 'SD Negeri Kedungsari 1';
?>
<footer class="footer">
    <div class="footer__inner">
        <div class="footer__brand">
            <div class="footer__logo">
                <img src="<?= asset('icon/logo_sekolah.png') ?>" alt="Logo">
                <strong><?= esc(strtoupper($namaSekolah)) ?></strong>
            </div>
            <p><?= esc($info['deskripsi'] ?: ('Situs resmi ' . $namaSekolah . ' untuk informasi akademik dan kegiatan sekolah.')) ?></p>
        </div>

        <div class="footer__col">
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

        <div class="footer__col">
            <h4>Sosial media</h4>
            <ul>
                <?php if (!empty($info['instagram'])): ?><li><a href="<?= esc($info['instagram']) ?>" target="_blank" rel="noopener">Instagram</a></li><?php endif; ?>
                <?php if (!empty($info['facebook'])): ?><li><a href="<?= esc($info['facebook']) ?>" target="_blank" rel="noopener">Facebook</a></li><?php endif; ?>
                <?php if (!empty($info['youtube'])): ?><li><a href="<?= esc($info['youtube']) ?>" target="_blank" rel="noopener">YouTube</a></li><?php endif; ?>
                <?php if (!empty($info['tiktok'])): ?><li><a href="<?= esc($info['tiktok']) ?>" target="_blank" rel="noopener">TikTok</a></li><?php endif; ?>
            </ul>
        </div>

        <div class="footer__col footer__contact">
            <h4>Kontak &amp; Lokasi</h4>
            <ul>
                <?php if (!empty($info['alamat'])): ?><li><?= esc($info['alamat']) ?></li><?php endif; ?>
                <?php if (!empty($info['telepon'])): ?><li><?= esc($info['telepon']) ?></li><?php endif; ?>
                <?php if (!empty($info['whatsapp'])): ?><li>WA: <?= esc($info['whatsapp']) ?></li><?php endif; ?>
                <?php if (!empty($info['email'])): ?><li><?= esc($info['email']) ?></li><?php endif; ?>
            </ul>
            <?php if (!empty($info['peta'])): ?>
                <iframe class="footer__map" loading="lazy" title="Lokasi sekolah" src="<?= esc($info['peta']) ?>"></iframe>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer__copy">&copy; <?= date('Y') ?> <?= esc($namaSekolah) ?>. Semua hak dilindungi.</div>
</footer>
