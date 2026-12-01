<?php
declare(strict_types=1);

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Penulisan sel yang aman. Semua teks ditulis sebagai STRING eksplisit: nama/mapel yang diawali = + - @
 * tidak pernah dievaluasi sebagai rumus (mencegah formula injection) dan NISN tidak kehilangan nol di depan.
 */
final class SheetHelper
{
    public static function teks(Worksheet $s, int $kolom, int $baris, ?string $nilai): void
    {
        $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($kolom) . $baris, (string) $nilai, DataType::TYPE_STRING);
    }

    /** Angka; null => sel dikosongkan (tidak ditulis). */
    public static function angka(Worksheet $s, int $kolom, int $baris, ?int $nilai): void
    {
        if ($nilai === null) {
            return;
        }
        $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($kolom) . $baris, $nilai, DataType::TYPE_NUMERIC);
    }

    /** Baris judul kolom (tebal, abu-abu, berbingkai), dibekukan agar tetap terlihat saat menggulir. */
    public static function header(Worksheet $s, int $baris, array $judul): void
    {
        foreach ($judul as $i => $j) {
            self::teks($s, $i + 1, $baris, $j);
        }
        $rentang = 'A' . $baris . ':' . Coordinate::stringFromColumnIndex(count($judul)) . $baris;
        $s->getStyle($rentang)->getFont()->setBold(true);
        $s->getStyle($rentang)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
        $s->getStyle($rentang)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $s->getStyle($rentang)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $s->freezePane('A' . ($baris + 1));
    }

    /**
     * Lebar kolom dihitung dari isi tabel (mulai [$barisAwal], bawaan baris 4 = kepala kolom), BUKAN dari
     * judul panjang di baris 1-2. Jadi kolom No tetap sempit dan lebarnya sama di semua aplikasi Excel/HP.
     */
    public static function lebarOtomatis(Worksheet $s, int $jumlahKolom, int $barisAwal = 4): void
    {
        $barisAkhir = $s->getHighestRow();
        for ($i = 1; $i <= $jumlahKolom; $i++) {
            $huruf = Coordinate::stringFromColumnIndex($i);
            $maks = 0;
            for ($r = $barisAwal; $r <= $barisAkhir; $r++) {
                if (!$s->cellExists($huruf . $r)) {
                    continue;
                }
                $maks = max($maks, mb_strlen((string) $s->getCell($huruf . $r)->getValue()));
            }
            $lebar = max(6.0, min(60.0, $maks * 1.15 + 3));
            $s->getColumnDimension($huruf)->setAutoSize(false)->setWidth($lebar);
        }
    }

    public static function bingkai(Worksheet $s, int $kolomAkhir, int $barisAwal, int $barisAkhir): void
    {
        if ($barisAkhir < $barisAwal) {
            return;
        }
        $s->getStyle('A' . $barisAwal . ':' . Coordinate::stringFromColumnIndex($kolomAkhir) . $barisAkhir)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
    }

    /** "2035-01-03" => "03/01/2035"; null => "-". */
    public static function tanggal(?string $ymd): string
    {
        return $ymd === null ? '-' : date('d/m/Y', (int) strtotime($ymd));
    }

    public static function periode(array $meta): string
    {
        $p = $meta['periode_absensi'];
        return $p['awal'] === null ? '-' : self::tanggal($p['awal']) . ' - ' . self::tanggal($p['akhir']);
    }
}