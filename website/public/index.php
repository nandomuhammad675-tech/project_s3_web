<?php
/**
 * public/index.php - router tunggal website publik.
 *   .../public/                 -> views/home/index.php
 *   .../public/?page=guru       -> views/guru/index.php   (nama setelah page= = nama folder di views/; daftar resmi: page_map() di lib/bootstrap.php)
 * Alamat alias (?page=profil, berita, program, ekstra) dialihkan 301 ke alamat resmi.
 */
require __DIR__ . '/../lib/bootstrap.php'; // Muat semua fungsi bantu bersama (base_url, esc, page_url, layout)

// Tampilkan error hanya saat pengembangan (set SIKESA_DEBUG=1). Produksi: jangan bocorkan detail teknis.
$debug = getenv('SIKESA_DEBUG') === '1'; // Cek apakah mode debug diaktifkan lewat env
ini_set('display_errors', $debug ? '1' : '0'); // Sembunyikan error PHP mentah saat produksi
error_reporting(E_ALL); // Tetap catat semua jenis error di log server

$page = strtolower((string) preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($_GET['page'] ?? ''))); // Ambil & bersihkan ?page= (anti path traversal "../")
if ($page === '') { $page = 'home'; } // Jika tanpa ?page=, buka halaman Beranda (home)

$alias = page_alias(); // Ambil peta alias URL lama/pendek (mis. profil -> guru, berita -> kegiatan)
if (isset($alias[$page])) { // Jika user mengakses nama alias
    $q = $_GET; unset($q['page']); // Pertahankan parameter lain (mis. ?hal=2)
    header('Location: ' . page_url($page, $q), true, 301); // Redirect permanen 301 ke alamat resmi
    exit;
}

$halaman = array_merge(['home'], array_values(array_filter(page_map()))); // Daftar putih halaman resmi yang boleh dibuka
$file    = __DIR__ . '/../views/' . $page . '/index.php'; // Lokasi file view halaman tujuan

if (!in_array($page, $halaman, true) || !is_file($file)) { // Jika halaman tidak ada di daftar putih / file tidak ditemukan
    http_response_code(404); // Kirim status 404 Not Found
    require __DIR__ . '/../views/errors/404.php'; // Tampilkan halaman 404 yang rapi
    exit;
}

try {
    require $file; // Muat dan tampilkan file halaman tujuan (views/<page>/index.php)
} catch (Throwable $e) { // Tangkap semua error tak terduga agar tidak tampil blank/stack trace
    error_log('[SI-KESA website] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine()); // Catat error di log server
    while (ob_get_level() > 0) { ob_end_clean(); } // Bersihkan HTML setengah jadi dari output buffer
    http_response_code(500); // Kirim status 500
    require __DIR__ . '/../views/errors/500.php'; // Tampilkan halaman error 500 yang rapi
}
