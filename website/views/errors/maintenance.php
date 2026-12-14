<?php
/** Halaman Maintenance Website Publik (dikontrol Admin lewat Pengaturan Website). */
$info = site_info();
$namaSekolah = $info['nama'] ?: 'SD Negeri Kedungsari 1';
$judul = trim((string) ($pengaturan['website_maintenance_judul'] ?? '')) ?: 'Website Sedang Dalam Perbaikan';
$pesan = trim((string) ($pengaturan['website_maintenance_pesan'] ?? '')) ?: 'Mohon maaf, website sedang dalam pemeliharaan sistem. Silakan kembali beberapa saat lagi.';
$estimasi = trim((string) ($pengaturan['website_maintenance_estimasi'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($judul) ?> - <?= esc($namaSekolah) ?></title>
    <link rel="icon" href="<?= asset('icon/logo_sekolah.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#f7f6f0 0%,#e9eedd 100%);color:#1f2937}
        .box{max-width:560px;width:100%;background:#fff;border-radius:24px;padding:40px 32px;text-align:center;box-shadow:0 20px 50px rgba(45,62,25,.12);border:1px solid #e7e4dc}
        .logo{width:64px;height:64px;object-fit:contain;margin-bottom:14px}
        .badge{display:inline-block;background:#fef3c7;color:#92400e;font-size:12px;font-weight:600;padding:5px 14px;border-radius:99px;margin-bottom:14px}
        h1{margin:0 0 12px;font-size:24px;line-height:1.3;color:#35471f}
        p{margin:0 0 16px;font-size:14px;line-height:1.7;color:#4b5563}
        .est{background:#f7f6f0;border:1px solid #e7e4dc;border-radius:12px;padding:12px 16px;font-size:13px;font-weight:600;color:#35471f;margin-bottom:20px}
        .kontak{border-top:1px solid #ecebe4;padding-top:16px;margin-top:20px;font-size:12.5px;color:#6b7280}
        .kontak strong{color:#1f2937}
    </style>
</head>
<body>
    <main class="box">
        <img class="logo" src="<?= asset('icon/logo_sekolah.png') ?>" alt="<?= esc($namaSekolah) ?>">
        <div class="badge">Pemeliharaan Sistem</div>
        <h1><?= esc($judul) ?></h1>
        <p><?= nl2br(esc($pesan)) ?></p>
        <?php if ($estimasi !== ''): ?>
            <div class="est"><?= esc($estimasi) ?></div>
        <?php endif; ?>
        <div class="kontak">
            <strong><?= esc($namaSekolah) ?></strong>
            <?php if (!empty($info['alamat'])): ?><div><?= esc($info['alamat']) ?></div><?php endif; ?>
            <?php if (!empty($info['whatsapp']) || !empty($info['email'])): ?>
                <div style="margin-top:4px">
                    <?php if (!empty($info['whatsapp'])): ?>WA: <?= esc($info['whatsapp']) ?><?php endif; ?>
                    <?php if (!empty($info['whatsapp']) && !empty($info['email'])): ?> &middot; <?php endif; ?>
                    <?php if (!empty($info['email'])): ?>Email: <?= esc($info['email']) ?><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
