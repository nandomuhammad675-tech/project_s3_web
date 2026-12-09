<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Core\HttpException;

/**
 * Pengumpul kesalahan validasi input JSON. Semua kesalahan dikumpulkan lalu dilempar sekaligus
 * sebagai 422 dengan daftar per-field (selesai()).
 */
final class Validasi // Helper validasi input JSON: kumpulkan semua error per-field lalu lempar 422 sekaligus di selesai()
{
    private array $err = []; // Penampung pesan error per field, format: ['nama_field' => 'pesan error']

    public function __construct(private array $in) {} // Terima array input JSON dari body request

    public function ada(string $k): bool // Cek apakah key $k dikirim klien (termasuk nilai null) — dipakai saat PATCH/ubah parsial
    {
        return array_key_exists($k, $this->in);
    }

    public function error(string $k, string $pesan): void // Catat/timpa pesan error manual untuk field $k
    {
        $this->err[$k] = $pesan;
    }

    /** Teks (dipangkas spasi). Kosong/tidak ada => null (dan error bila wajib). */
    public function string(string $k, string $label, bool $wajib, int $max, int $min = 1): ?string // Validasi teks: trim spasi, cek wajib, tipe string, & panjang min..max karakter
    {
        $v = $this->in[$k] ?? null;
        if ($v === null || (is_string($v) && trim($v) === '')) { // Kosong/null/spasi saja
            if ($wajib) { // Catat error hanya jika field wajib diisi
                $this->err[$k] = $label . ' wajib diisi.';
            }
            return null;
        }
        if (!is_string($v)) { // Tolak jika klien mengirim tipe bukan string (mis. array/angka/bool)
            $this->err[$k] = $label . ' harus berupa teks.';
            return null;
        }
        $v = trim($v); // Pangkas spasi di awal & akhir teks
        $len = mb_strlen($v); // Hitung panjang karakter (mb_strlen mendukung karakter UTF-8)
        if ($len > $max) { // Cek batas maksimal karakter
            $this->err[$k] = $label . ' maksimal ' . $max . ' karakter.';
            return null;
        }
        if ($len < $min) { // Cek batas minimal karakter (default 1)
            $this->err[$k] = $label . ' minimal ' . $min . ' karakter.';
            return null;
        }
        return $v; // Kembalikan teks bersih hasil trim
    }

    /** Teks mentah TANPA dipangkas (untuk password). */
    public function rahasia(string $k, string $label, bool $wajib = true): ?string // Validasi password mentah (TIDAK di-trim agar spasi di password tetap sah)
    {
        $v = $this->in[$k] ?? null;
        if (!is_string($v) || $v === '') { // Harus string dan tidak kosong
            if ($wajib) {
                $this->err[$k] = $label . ' wajib diisi.';
            }
            return null;
        }
        return $v;
    }

    public function tanggal(string $k, string $label, bool $wajib): ?string // Validasi tanggal persis 10 karakter format YYYY-MM-DD & valid di kalender
    {
        $v = $this->string($k, $label, $wajib, 10, 10); // Panjang tepat 10 karakter (YYYY-MM-DD)
        if ($v !== null && !self::adalahTanggal($v)) { // Cek format & validitas tanggal (mis. tolak 2026-02-30)
            $this->err[$k] = $label . ' harus berformat YYYY-MM-DD dan berupa tanggal yang valid.';
            return null;
        }
        return $v;
    }

    public function email(string $k, string $label, bool $wajib, int $max = 100): ?string // Validasi format email (default maks 100 karakter)
    {
        $v = $this->string($k, $label, $wajib, $max);
        if ($v !== null && !filter_var($v, FILTER_VALIDATE_EMAIL)) { // Validasi struktur email memakai filter bawaan PHP
            $this->err[$k] = $label . ' tidak valid.';
            return null;
        }
        return $v;
    }

    public function telepon(string $k, string $label, bool $wajib, int $max): ?string // Validasi nomor telepon: 5..$max karakter, hanya angka/spasi/+/-/()
    {
        $v = $this->string($k, $label, $wajib, $max, 5); // Panjang minimal 5 karakter, maksimal $max
        if ($v !== null && !preg_match('/^[0-9+\-\s()]+$/', $v)) { // Hanya izinkan digit, spasi, +, -, dan tanda kurung
            $this->err[$k] = $label . ' hanya boleh berisi angka, spasi, +, -, dan tanda kurung.';
            return null;
        }
        return $v;
    }

    /** Bilangan bulat dalam rentang [min, max]. Menerima angka atau string angka. */
    public function bilangan(string $k, string $label, bool $wajib, int $min, int $max): ?int // Validasi bilangan bulat dalam rentang [$min, $max]
    {
        $v = $this->in[$k] ?? null;
        if ($v === null || $v === '') { // Kosong/null: error jika wajib
            if ($wajib) {
                $this->err[$k] = $label . ' wajib diisi.';
            }
            return null;
        }
        if (is_string($v) && ctype_digit($v)) { // Izinkan string angka bulat non-negatif (mis. "15" -> 15)
            $v = (int) $v;
        }
        if (!is_int($v) || $v < $min || $v > $max) { // Tolak jika bukan integer atau di luar rentang [$min, $max]
            $this->err[$k] = $label . ' harus berupa bilangan bulat antara ' . $min . ' dan ' . $max . '.';
            return null;
        }
        return $v;
    }

    public function enum(string $k, string $label, array $boleh, bool $wajib): ?string // Validasi pilihan tetap: nilai wajib ada di daftar $boleh
    {
        $v = $this->in[$k] ?? null;
        if ($v === null || $v === '') {
            if ($wajib) {
                $this->err[$k] = $label . ' wajib diisi.';
            }
            return null;
        }
        if (!is_string($v) || !in_array($v, $boleh, true)) { // Cek kecocokan persis (case-sensitive) dengan daftar $boleh
            $this->err[$k] = $label . ' harus salah satu dari: ' . implode(', ', $boleh) . '.';
            return null;
        }
        return $v;
    }

    /** Daftar id positif. Kunci tidak ada => null; ada tetapi kosong => []. */
    public function daftarId(string $k, string $label): ?array // Validasi array berisi daftar ID bulat positif (> 0), otomatis hapus duplikat
    {
        if (!$this->ada($k)) { // Key tidak dikirim => null (berbeda dari [] yang berarti kosongkan daftar)
            return null;
        }
        $v = $this->in[$k];
        if (!is_array($v)) { // Wajib berupa array JSON
            $this->err[$k] = $label . ' harus berupa daftar id.';
            return [];
        }
        $hasil = [];
        foreach ($v as $x) { // Periksa tiap elemen: wajib int > 0 atau string digit > 0
            if (is_int($x) && $x > 0) {
                $hasil[] = $x;
            } elseif (is_string($x) && ctype_digit($x) && (int) $x > 0) {
                $hasil[] = (int) $x;
            } else { // Ada elemen tidak valid => catat error dan hentikan
                $this->err[$k] = $label . ' harus berisi angka id yang valid.';
                return [];
            }
        }
        return array_values(array_unique($hasil)); // Hapus ID duplikat & rapikan indeks array (0, 1, 2, ...)
    }

    /** Boolean (true/false/1/0). Tidak dikirim atau null => $default. */
    public function bool(string $k, string $label, ?bool $default = null): ?bool // Validasi nilai boolean (terima true/false, 1/0, "1"/"0")
    {
        $v = $this->in[$k] ?? null;
        if ($v === null) { // Jika tidak dikirim atau null, pakai nilai $default
            return $default;
        }
        if (is_bool($v)) { // Sudah boolean murni
            return $v;
        }
        if ($v === 1 || $v === 0 || $v === '1' || $v === '0') { // Konversi angka/string 1 & 0 ke bool
            return (bool) (int) $v;
        }
        $this->err[$k] = $label . ' harus berupa true atau false.'; // Nilai selain boolean/0/1 => error
        return $default;
    }

    public function selesai(): void // Akhiri proses validasi: jika ada error => lempar HTTP 422 beserta rincian per-field
    {
        if ($this->err) {
            throw HttpException::unprocessable('Validasi gagal.', $this->err);
        }
    }

    public static function adalahTanggal(string $s): bool // Cek format regex YYYY-MM-DD dan kebenaran tanggal di kalender (checkdate)
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) { // Harus tepat 4 digit tahun, 2 digit bulan, 2 digit tanggal
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]); // Pastikan tanggal nyata di kalender (mis. 29 Feb hanya tahun kabisat)
    }
}
