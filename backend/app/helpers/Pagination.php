<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\HttpException;
use App\Core\Request;

final class Pagination // Helper baca parameter paginasi (?page, ?per_page), query angka, & escape pencarian LIKE
{
    /** @return array{page:int, per_page:int, limit:int, offset:int} dari ?page= dan ?per_page= */
    public static function dari(Request $req, int $default = 50, int $max = 200): array // Hitung limit & offset SQL (ubah default=50 / max=200 di sini jika live edit)
    {
        $page    = max(1, (int) $req->query('page', 1)); // Nomor halaman minimal 1 (cegah 0/negatif)
        $perPage = min($max, max(1, (int) $req->query('per_page', $default))); // Jumlah item per halaman dijepit antara 1 s.d. $max
        return ['page' => $page, 'per_page' => $perPage, 'limit' => $perPage, 'offset' => ($page - 1) * $perPage]; // Hitung offset SQL = (page - 1) * per_page
    }

    public static function hasil(array $items, int $total, array $p): array // Bungkus hasil daftar ke format standar {items, page, per_page, total}
    {
        return ['items' => $items, 'page' => $p['page'], 'per_page' => $p['per_page'], 'total' => $total];
    }

    /** Parameter query berupa angka (mis. ?id_kelas=3). Tidak ada => null; bukan angka => 400. */
    public static function angka(Request $req, string $nama): ?int // Ambil parameter query angka bulat positif; salah format => lempar HTTP 400
    {
        $v = $req->query($nama); // Baca nilai query string berdasarkan nama parameter
        if ($v === null || $v === '') { // Tidak dikirim/kosong => dianggap tidak memfilter (null)
            return null;
        }
        if (!is_string($v) || !ctype_digit($v)) { // Wajib digit 0-9 murni (tolak huruf/negatif/desimal)
            throw HttpException::badRequest('Parameter ' . $nama . ' harus berupa angka.'); // Tolak 400 Bad Request
        }
        return (int) $v; // Konversi aman ke integer
    }

    /** Teks untuk LIKE: karakter % dan _ dinetralkan agar tidak menjadi wildcard dari input pengguna. */
    public static function like(string $q): string // Bungkus kata kunci dengan %...% sambil escape %, _, \ agar aman dipakai di SQL LIKE
    {
        return '%' . addcslashes($q, '%_\\') . '%';
    }
}
