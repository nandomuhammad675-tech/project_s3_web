<?php
/**
 * views/layouts/main.php - SATU-SATUNYA tempat kerangka halaman (head, navbar, footer) ditulis.
 * Dipanggil oleh layout_end() di lib/bootstrap.php. Variabel: $opt (opsi halaman), $content (isi halaman).
 */
$title   = $opt['title'] ?? 'SD Negeri Kedungsari 1'; // Judul tab browser
$current = $opt['current'] ?? ''; // Kunci menu yang sedang aktif (dipakai site-nav.php)
$desc    = $opt['description'] ?? 'Website resmi SD Negeri Kedungsari 1 - Cerdas, Berkarakter, Berprestasi'; // Meta deskripsi SEO
$css     = array_filter((array) ($opt['css'] ?? [])); // Daftar file CSS tambahan khusus halaman ini
$js      = array_filter((array) ($opt['js'] ?? [])); // Daftar file JS tambahan khusus halaman ini
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"> <!-- Encoding karakter UTF-8 -->
    <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- Wajib agar tampilan responsif di HP -->
    <title><?= esc($title) ?></title> <!-- Judul halaman (pakai esc() anti-XSS) -->
    <meta name="description" content="<?= esc($desc) ?>"> <!-- Deskripsi singkat untuk mesin pencari -->
    <link rel="icon" href="<?= asset('icon/logo_sekolah.png') ?>"> <!-- Favicon logo sekolah di tab browser -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"> <!-- Font utama Poppins -->
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>"> <!-- CSS bersama seluruh halaman (warna :root, navbar, footer) -->
<?php foreach ($css as $c): ?> <!-- Muat CSS khusus halaman (mis. assets/css/pages/home.css) -->
    <link rel="stylesheet" href="<?= asset('css/pages/' . $c . '.css') ?>">
<?php endforeach; ?>
</head>
<body data-placeholder="<?= esc(asset('img/placeholder.svg')) ?>"> <!-- Gambar cadangan jika ada <img> gagal dimuat -->
<a class="skip-link" href="#konten">Lewati ke isi halaman</a> <!-- Tautan aksesibilitas keyboard -->

<?php require __DIR__ . '/../partials/site-nav.php'; ?> <!-- Navbar hijau atas (1 sumber untuk semua halaman) -->

<div id="konten" tabindex="-1"> <!-- Wadah utama isi halaman -->
<?= $content ?> <!-- Cetak isi <main>...</main> hasil rekaman layout_start()..layout_end() -->
</div>

<?php require __DIR__ . '/../partials/site-footer.php'; ?> <!-- Footer hijau bawah (1 sumber untuk semua halaman) -->

<script src="<?= asset('js/main.js') ?>" defer></script> <!-- JS bersama (menu mobile, fallback gambar, animasi hero) -->
<?php foreach ($js as $j): ?> <!-- Muat JS khusus halaman (mis. assets/js/home.js) -->
<script src="<?= asset('js/' . $j . '.js') ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
