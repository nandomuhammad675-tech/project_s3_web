<?php
require_once __DIR__ . '/../../lib/bootstrap.php';
/** Hubungi Kami - 100% dinamis dari Pengaturan Admin (fallback ke site-info.php bila API tidak terjangkau). */
$k = site_info();
$namaSekolah = $k['nama'] ?: 'SD Negeri Kedungsari 1';
$telHref = $k['telepon'] !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $k['telepon']) : '';
$wa = preg_replace('/\D/', '', $k['whatsapp']);
if ($wa !== '' && $wa[0] === '0') { $wa = '62' . substr($wa, 1); }
$waHref = $wa !== '' ? 'https://wa.me/' . $wa : '';

$sosmed = [];
if (!empty($k['instagram'])) {
    $sosmed[] = ['Instagram', $k['instagram'], 'sosmed__ig', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.3" cy="6.7" r="1" fill="currentColor" stroke="none"/></svg>'];
}
if (!empty($k['facebook'])) {
    $sosmed[] = ['Facebook', $k['facebook'], 'sosmed__fb', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/></svg>'];
}
if (!empty($k['youtube'])) {
    $sosmed[] = ['YouTube', $k['youtube'], 'sosmed__ig', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23 7a3 3 0 0 0-2.1-2.1C19 4.4 12 4.4 12 4.4s-7 0-8.9.5A3 3 0 0 0 1 7a31 31 0 0 0 0 10 3 3 0 0 0 2.1 2.1c1.9.5 8.9.5 8.9.5s7 0 8.9-.5A3 3 0 0 0 23 17a31 31 0 0 0 0-10zM9.8 15.2V8.8L15.5 12z"/></svg>'];
}
if (!empty($k['tiktok'])) {
    $sosmed[] = ['TikTok', $k['tiktok'], 'sosmed__fb', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M19.6 6.7a4.8 4.8 0 0 1-3.8-4.7h-3.1v13.2a2.6 2.6 0 1 1-2.6-2.6c.3 0 .6 0 .8.1V9.5a5.8 5.8 0 1 0 4.9 5.7V8.7a7.9 7.9 0 0 0 4.6 1.5V7.1c-.3 0-.6-.2-.8-.4z"/></svg>'];
}

layout_start([
    'title'       => 'Hubungi Kami - ' . $namaSekolah,
    'current'     => 'kontak',
    'description' => 'Hubungi ' . $namaSekolah . ' - alamat, telepon, WhatsApp, email, media sosial, jam layanan, dan lokasi sekolah',
    'css'         => 'kontak',
]);
?>
<main>
    <?php ui_hero('Hubungi Kami', 'Kami siap membantu informasi sekolah dan pendaftaran'); ?>
    <section class="section section--leaf" id="kontak">
        <h2 class="title">Informasi Kontak</h2>
        <div class="kontak">
            <ul class="info-list">
                <?php if ($k['alamat'] !== ''): ?>
                <li class="info-item"><span class="info-item__label">Alamat</span><span><?= esc($k['alamat']) ?></span></li>
                <?php endif; if ($k['telepon'] !== ''): ?>
                <li class="info-item"><span class="info-item__label">Telepon</span><a href="<?= esc($telHref) ?>"><?= esc($k['telepon']) ?></a></li>
                <?php endif; if ($k['whatsapp'] !== ''): ?>
                <li class="info-item"><span class="info-item__label">WhatsApp</span><a href="<?= esc($waHref) ?>" target="_blank" rel="noopener noreferrer"><?= esc($k['whatsapp']) ?></a></li>
                <?php endif; if ($k['email'] !== ''): ?>
                <li class="info-item"><span class="info-item__label">Email</span><a href="mailto:<?= esc($k['email']) ?>"><?= esc($k['email']) ?></a></li>
                <?php endif; if (!empty($k['jam'])): ?>
                <li class="info-item"><span class="info-item__label">Jam Layanan</span><span><?= esc($k['jam']) ?></span></li>
                <?php endif; ?>
                <?php if ($sosmed): ?>
                <li class="info-item">
                    <span class="info-item__label">Media Sosial</span>
                    <span class="sosmed">
                        <?php foreach ($sosmed as [$nama, $url, $kelas, $ikon]): ?>
                            <a class="<?= $kelas ?>" href="<?= esc($url) ?>" target="_blank" rel="noopener noreferrer"><?= $ikon ?><span><?= esc($nama) ?></span></a>
                        <?php endforeach; ?>
                    </span>
                </li>
                <?php endif; ?>
            </ul>

            <?php if (!empty($k['peta_link'])): ?>
            <div class="aksi">
                <a class="pill" href="<?= esc($k['peta_link']) ?>" target="_blank" rel="noopener noreferrer">Buka di Google Maps</a>
            </div>
            <?php endif; ?>

            <?php if (!empty($k['peta'])): ?>
            <div class="peta">
                <iframe loading="lazy" title="Lokasi <?= esc($namaSekolah) ?>" src="<?= esc($k['peta']) ?>" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php layout_end(); ?>
