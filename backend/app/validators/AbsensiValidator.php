<?php
declare(strict_types=1);

namespace App\Validators;

use App\Core\HttpException;
use App\Helpers\Validasi;

final class AbsensiValidator // Validasi input absensi harian (batch multi-siswa, update status, & parameter query tanggal)
{
    public const STATUS = ['hadir', 'sakit', 'izin', 'alpa']; // 4 status absensi yang diizinkan (ubah di sini jika tambah status)

    /**
     * Body batch: {"tanggal":"YYYY-MM-DD","items":[{"id_siswa":1,"status":"hadir"}, ...]}
     * @return array{0:?string, 1:array<int, array{id_siswa:int, status:string}>}
     */
    public static function batch(Validasi $v, array $in): array // Validasi input absensi massal (1 tanggal + daftar siswa)
    {
        $tanggal = $v->tanggal('tanggal', 'Tanggal', true); // Wajib format YYYY-MM-DD & tanggal kalender valid
        $items   = $in['items'] ?? null; // Ambil daftar array siswa yang diabsen
        $hasil   = [];

        if (!is_array($items) || !$items) { // Wajib array tidak kosong
            $v->error('items', 'Daftar absensi (items) wajib diisi.');
            return [$tanggal, $hasil];
        }
        if (count($items) > 100) { // Batas maksimal 100 siswa per request (tempat live edit jika kuota diubah)
            $v->error('items', 'Maksimal 100 siswa per permintaan.');
            return [$tanggal, $hasil];
        }

        $terlihat = []; // Penanda id_siswa yang sudah muncul untuk cegah duplikat dalam 1 request
        foreach (array_values($items) as $i => $it) { // Validasi tiap objek item secara berurutan (indeks 0, 1, 2, ...)
            $kunci = 'items[' . $i . ']'; // Prefix nama field error agar klien tahu baris ke berapa yang salah
            if (!is_array($it)) { // Setiap elemen wajib objek/array {id_siswa, status}
                $v->error($kunci, 'Setiap item harus berupa objek {id_siswa, status}.');
                continue;
            }
            $id = $it['id_siswa'] ?? null;
            if (is_string($id) && ctype_digit($id)) { // Terima string angka (mis. "12" -> 12)
                $id = (int) $id;
            }
            if (!is_int($id) || $id < 1) { // id_siswa wajib bilangan bulat positif (>= 1)
                $v->error($kunci . '.id_siswa', 'id_siswa harus berupa angka positif.');
                continue;
            }
            $status = $it['status'] ?? null;
            if (!is_string($status) || !in_array($status, self::STATUS, true)) { // Status wajib salah satu dari: hadir, sakit, izin, alpa
                $v->error($kunci . '.status', 'Status harus salah satu dari: ' . implode(', ', self::STATUS) . '.');
                continue;
            }
            if (isset($terlihat[$id])) { // Cegah 1 siswa diinput dua kali dalam batch yang sama
                $v->error($kunci . '.id_siswa', 'Siswa ' . $id . ' muncul lebih dari sekali.');
                continue;
            }
            $terlihat[$id] = true; // Tandai siswa ini sudah tercatat
            $hasil[] = ['id_siswa' => $id, 'status' => $status]; // Simpan item yang lolos validasi
        }
        return [$tanggal, $hasil]; // Kembalikan tuple [tanggal, daftar_item_valid]
    }

    public static function status(Validasi $v): ?string // Validasi ubah status 1 baris absensi (wajib hadir/sakit/izin/alpa)
    {
        return $v->enum('status', 'Status', self::STATUS, true);
    }

    /** Parameter ?date=YYYY-MM-DD. Kosong = hari ini (zona waktu aplikasi). Salah format = 400. */
    public static function tanggalQuery(mixed $nilai): string // Validasi query string ?date=; kosong => tanggal hari ini, salah => HTTP 400
    {
        if ($nilai === null || $nilai === '') { // Default tanggal hari ini jika ?date tidak dikirim
            return date('Y-m-d');
        }
        if (!is_string($nilai) || !Validasi::adalahTanggal($nilai)) { // Tolak 400 Bad Request jika bukan YYYY-MM-DD valid
            throw HttpException::badRequest('Parameter date harus berformat YYYY-MM-DD.');
        }
        return $nilai;
    }
}
