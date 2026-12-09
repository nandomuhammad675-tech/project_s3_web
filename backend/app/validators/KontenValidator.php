<?php
declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validasi;

/** Validasi konten website. Semua metode: $baru true = kolom wajib/semua disertakan; false = hanya yang dikirim (ubah parsial). */
final class KontenValidator // Validasi input CMS/konten website publik (ekskul, event, galeri, mading, program pembiasaan, gambar & URL)
{
    public const KATEGORI_EVENT = ['kegiatan', 'event', 'prestasi', 'kolaborasi']; // 4 kategori event yang diizinkan (ubah di sini jika tambah kategori)

    /**
     * Gambar: path hasil POST /api/admin/upload ("assets/img/<jenis>/<nama>-<n>.jpg|png|webp"; isi gambar ada di database dan
     * salinannya di folder website public/). Tautan/URL gambar tidak diterima.
     */
    public static function gambar(Validasi $v, string $k, string $label, bool $wajib): ?string // Validasi path gambar (maks 255 karakter & wajib lolos whitelist FileHelper::POLA_PATH)
    {
        $s = $v->string($k, $label, $wajib, 255); // Panjang path maksimal 255 karakter
        if ($s === null) {
            return null;
        }
        if (!preg_match(\App\Helpers\FileHelper::POLA_PATH, $s)) { // Tolak URL eksternal / path ilegal; hanya terima hasil upload resmi
            $v->error($k, $label . ' harus berupa gambar yang diunggah.');
            return null;
        }
        return $s;
    }

    /** URL http/https (menolak javascript:, data:, dll). */
    public static function url(Validasi $v, string $k, string $label): ?string // Validasi tautan opsional (maks 500 karakter, wajib http/https untuk cegah XSS)
    {
        $s = $v->string($k, $label, false, 500);
        if ($s === null) {
            return null;
        }
        if (!preg_match('#^https?://#i', $s) || filter_var($s, FILTER_VALIDATE_URL) === false) { // Wajib awalan http:// atau https:// & struktur URL valid
            $v->error($k, $label . ' harus berupa URL http atau https yang valid.');
            return null;
        }
        return $s;
    }

    public static function ekskul(Validasi $v, bool $baru): array // Validasi konten Ekstrakurikuler (nama wajib maks 50; deskripsi maks 5000 & ikon opsional)
    {
        $d = [];
        if ($baru || $v->ada('nama_ekskul')) { // Wajib 1-50 karakter
            $d['nama_ekskul'] = $v->string('nama_ekskul', 'Nama ekstrakurikuler', true, 50);
        }
        if ($baru || $v->ada('deskripsi')) { // Opsional 1-5000 karakter
            $d['deskripsi'] = $v->string('deskripsi', 'Deskripsi', false, 5000);
        }
        if ($baru || $v->ada('ikon')) { // Opsional path gambar hasil upload
            $d['ikon'] = self::gambar($v, 'ikon', 'Ikon', false);
        }
        return $d;
    }

    public static function event(Validasi $v, bool $baru): array // Validasi konten Event/Berita Sekolah
    {
        $d = [];
        if ($baru || $v->ada('nama_event')) { // Wajib 1-100 karakter
            $d['nama_event'] = $v->string('nama_event', 'Nama kegiatan', true, 100);
        }
        if ($baru || $v->ada('kategori')) { // Wajib salah satu dari KATEGORI_EVENT (kegiatan/event/prestasi/kolaborasi)
            $d['kategori'] = $v->enum('kategori', 'Kategori', self::KATEGORI_EVENT, true);
        }
        if ($baru || $v->ada('tanggal')) { // Opsional tanggal format YYYY-MM-DD
            $d['tanggal'] = $v->tanggal('tanggal', 'Tanggal', false);
        }
        if ($baru || $v->ada('deskripsi')) { // Opsional 1-5000 karakter
            $d['deskripsi'] = $v->string('deskripsi', 'Deskripsi', false, 5000);
        }
        if ($baru || $v->ada('banner')) { // Opsional path gambar hasil upload
            $d['banner'] = self::gambar($v, 'banner', 'Banner', false);
        }
        if ($baru) { // Saat baru: default status_tampil = true (langsung tampil di website)
            $d['status_tampil'] = $v->bool('status_tampil', 'Status tampil', true);
        } elseif ($v->ada('status_tampil')) { // Saat edit: ubah hanya jika field status_tampil dikirim
            $d['status_tampil'] = $v->bool('status_tampil', 'Status tampil', null);
        }
        return $d;
    }

    /** Galeri: id_event boleh null (galeri mandiri). */
    public static function galeri(Validasi $v, bool $baru): array // Validasi foto Galeri (file_gambar wajib; id_event & keterangan opsional)
    {
        $d = [];
        if ($baru || $v->ada('id_event')) { // Opsional ID event terkait (null = foto galeri berdiri sendiri)
            $d['id_event'] = $v->bilangan('id_event', 'Event', false, 1, 4294967295);
        }
        if ($baru || $v->ada('file_gambar')) { // Wajib path gambar hasil upload
            $d['file_gambar'] = self::gambar($v, 'file_gambar', 'Gambar', true);
        }
        if ($baru || $v->ada('keterangan')) { // Opsional caption foto maks 255 karakter
            $d['keterangan'] = $v->string('keterangan', 'Keterangan', false, 255);
        }
        return $d;
    }

    public static function mading(Validasi $v, bool $baru): array // Validasi karya Mading Sekolah
    {
        $d = [];
        if ($baru || $v->ada('judul_karya')) { // Wajib 1-100 karakter
            $d['judul_karya'] = $v->string('judul_karya', 'Judul karya', true, 100);
        }
        if ($baru || $v->ada('kategori')) { // Opsional teks bebas maks 50 karakter (mis. Puisi, Cerpen, Gambar)
            $d['kategori'] = $v->string('kategori', 'Kategori', false, 50);
        }
        if ($baru || $v->ada('deskripsi')) { // Opsional teks maks 5000 karakter
            $d['deskripsi'] = $v->string('deskripsi', 'Deskripsi', false, 5000);
        }
        if ($baru || $v->ada('nama_penulis')) { // Opsional nama siswa penulis maks 100 karakter
            $d['nama_penulis'] = $v->string('nama_penulis', 'Nama penulis', false, 100);
        }
        if ($baru || $v->ada('file_gambar')) { // Wajib path gambar karya hasil upload
            $d['file_gambar'] = self::gambar($v, 'file_gambar', 'Gambar', true);
        }
        if ($baru) { // Saat baru: default status_tampil = true
            $d['status_tampil'] = $v->bool('status_tampil', 'Status tampil', true);
        } elseif ($v->ada('status_tampil')) { // Saat edit: ubah hanya jika dikirim
            $d['status_tampil'] = $v->bool('status_tampil', 'Status tampil', null);
        }
        return $d;
    }

    /** Program pembiasaan: hari tetap, hanya nama/deskripsi/ikon yang dapat diubah. */
    public static function program(Validasi $v): array // Validasi edit Program Pembiasaan (hanya mendukung update parsial)
    {
        $d = [];
        if ($v->ada('nama_program')) { // Jika dikirim: wajib tidak kosong, maks 50 karakter
            $d['nama_program'] = $v->string('nama_program', 'Nama program', true, 50);
        }
        if ($v->ada('deskripsi')) { // Opsional teks maks 255 karakter
            $d['deskripsi'] = $v->string('deskripsi', 'Deskripsi', false, 255);
        }
        if ($v->ada('ikon')) { // Opsional path gambar ikon hasil upload
            $d['ikon'] = self::gambar($v, 'ikon', 'Ikon', false);
        }
        return $d;
    }
}
