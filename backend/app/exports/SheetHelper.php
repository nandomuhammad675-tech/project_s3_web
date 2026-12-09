<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Exports; // Namespace kelas-kelas pembentuk file Excel (.xlsx)

use PhpOffice\PhpSpreadsheet\Cell\Coordinate; // Konversi nomor kolom angka (1, 2, ...) ke huruf Excel (A, B, ...)
use PhpOffice\PhpSpreadsheet\Cell\DataType; // Penentu tipe data sel eksplisit (string/angka) agar tidak dianggap rumus
use PhpOffice\PhpSpreadsheet\Style\Alignment; // Pengatur perataan teks (rata tengah, wrap text) di sel Excel
use PhpOffice\PhpSpreadsheet\Style\Border; // Pengatur garis bingkai (border) tabel Excel
use PhpOffice\PhpSpreadsheet\Style\Fill; // Pengatur warna latar (fill/shading) sel Excel
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet; // Representasi satu tab/lembar kerja Excel di PhpSpreadsheet

/**
 * Penulisan sel yang aman. Semua teks ditulis sebagai STRING eksplisit: nama/mapel yang diawali = + - @
 * tidak pernah dievaluasi sebagai rumus (mencegah formula injection) dan NISN tidak kehilangan nol di depan.
 */
final class SheetHelper // Helper styling, penulisan sel aman, dan penamaan sheet PhpSpreadsheet
{
    public static function teks(Worksheet $s, int $kolom, int $baris, ?string $nilai): void // Tulis nilai teks eksplisit (TYPE_STRING) agar bebas formula injection & nol depan NISN utuh
    {
        $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($kolom) . $baris, (string) $nilai, DataType::TYPE_STRING); // Ubah (kolom, baris) ke koordinat mis. "B5" lalu tulis sebagai string
    }

    /** Angka; null => sel dikosongkan (tidak ditulis). */
    public static function angka(Worksheet $s, int $kolom, int $baris, ?int $nilai): void // Tulis nilai angka eksplisit (TYPE_NUMERIC) ke sel
    {
        if ($nilai === null) { // Jika nilai kosong/null, biarkan sel tetap kosong
            return;
        }
        $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($kolom) . $baris, $nilai, DataType::TYPE_NUMERIC); // Tulis angka murni agar bisa dihitung di Excel
    }

    /** Baris judul kolom (tebal, abu-abu, berbingkai), dibekukan agar tetap terlihat saat menggulir. */
    public static function header(Worksheet $s, int $baris, array $judul): void // Buat baris header kolom tabel sekaligus styling dan freeze pane
    {
        foreach ($judul as $i => $j) { // Tulis setiap judul kolom mulai kolom 1 (A), 2 (B), dst.
            self::teks($s, $i + 1, $baris, $j);
        }
        $rentang = 'A' . $baris . ':' . Coordinate::stringFromColumnIndex(count($judul)) . $baris; // Rentang sel header, mis. "A4:H4"
        $s->getStyle($rentang)->getFont()->setBold(true); // Tebalkan font judul kolom
        $s->getStyle($rentang)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB'); // Warna latar solid abu-abu muda (#E5E7EB)
        $s->getStyle($rentang)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN); // Garis bingkai tipis di semua sisi sel header
        $s->getStyle($rentang)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER); // Rata tengah horizontal & vertikal
        $s->freezePane('A' . ($baris + 1)); // Bekukan baris di atas ($baris + 1) agar header tetap menempel saat di-scroll
    }

    /**
     * Lebar kolom dihitung dari isi tabel (mulai [$barisAwal], bawaan baris 4 = kepala kolom), BUKAN dari
     * judul panjang di baris 1-2. Jadi kolom No tetap sempit dan lebarnya sama di semua aplikasi Excel/HP.
     */
    public static function lebarOtomatis(Worksheet $s, int $jumlahKolom, int $barisAwal = 4): void // Atur lebar setiap kolom berdasarkan teks terpanjang di tabel
    {
        $barisAkhir = $s->getHighestRow(); // Ambil nomor baris terakhir yang berisi data pada sheet
        for ($i = 1; $i <= $jumlahKolom; $i++) { // Iterasi tiap kolom dari A sampai kolom terakhir
            $huruf = Coordinate::stringFromColumnIndex($i); // Konversi indeks angka ke huruf kolom Excel
            $maks = 0; // Penyimpan panjang karakter terpanjang di kolom ini
            for ($r = $barisAwal; $r <= $barisAkhir; $r++) { // Pindai isi sel mulai baris header sampai baris terakhir
                if (!$s->cellExists($huruf . $r)) { // Lewati sel yang belum/tidak diisi
                    continue;
                }
                $maks = max($maks, mb_strlen((string) $s->getCell($huruf . $r)->getValue())); // Bandingkan panjang string UTF-8 sel saat ini
            }
            $lebar = max(6.0, min(60.0, $maks * 1.15 + 3)); // Hitung lebar proporsional dengan batas minimal 6 dan maksimal 60
            $s->getColumnDimension($huruf)->setAutoSize(false)->setWidth($lebar); // Matikan auto-size bawaan lalu pasang lebar eksplisit
        }
    }

    public static function bingkai(Worksheet $s, int $kolomAkhir, int $barisAwal, int $barisAkhir): void // Pasang border tipis pada area isi tabel
    {
        if ($barisAkhir < $barisAwal) { // Jika belum ada baris data, tidak perlu memberi border
            return;
        }
        $s->getStyle('A' . $barisAwal . ':' . Coordinate::stringFromColumnIndex($kolomAkhir) . $barisAkhir) // Rentang seluruh sel isi data, mis. "A5:H30"
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN); // Terapkan garis batas tipis di semua sisi sel
    }

    /** Nama sheet Excel yang valid (maks 31 karakter, tanpa []:*?/\\) dan unik dalam workbook. */
    public static function namaSheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $wb, string $dasar): string // Sanitasi nama tab sheet agar sah menurut aturan Excel
    {
        $nama = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':', "'"], '-', $dasar)); // Ganti karakter terlarang nama sheet Excel dengan '-'
        $nama = mb_substr($nama === '' ? 'Sheet' : $nama, 0, 31); // Batasi panjang nama sheet maksimal 31 karakter
        $asli = $nama; // Simpan nama dasar untuk penambahan nomor urut jika duplikat
        $n = 2; // Mulai akhiran duplikat dari -2
        while ($wb->sheetNameExists($nama)) { // Cek ke workbook agar tidak ada dua sheet bernama sama
            $akhiran = '-' . $n++; // Buat akhiran unik (-2, -3, dst.)
            $nama = mb_substr($asli, 0, 31 - mb_strlen($akhiran)) . $akhiran; // Potong nama dasar agar total tetap <= 31 karakter
        }
        return $nama; // Kembalikan nama sheet yang valid dan unik
    }

    /** Kode mapel untuk nama sheet: kode_mapel bila ada, selain itu singkatan dari nama (mis. "Matematika" => MAT). */
    public static function kodeMapel(?string $kode, string $nama): string // Tentukan kode singkat mata pelajaran untuk awalan nama sheet nilai
    {
        $kode = trim((string) $kode); // Bersihkan spasi pada kode mapel dari DB
        if ($kode !== '') { // Jika kode mapel tersedia, langsung pakai huruf kapitalnya
            return strtoupper($kode);
        }
        $kata = preg_split('/\s+/', trim($nama)) ?: []; // Pecah nama mapel per kata bila tidak punya kode
        if (count($kata) > 1) { // Jika lebih dari satu kata, ambil inisial huruf depan tiap kata
            $s = '';
            foreach ($kata as $k) {
                $s .= mb_strtoupper(mb_substr($k, 0, 1));
            }
            return mb_substr($s, 0, 5); // Maksimal 5 huruf inisial
        }
        return mb_strtoupper(mb_substr($nama, 0, 3)); // Jika satu kata, ambil 3 huruf pertama huruf kapital
    }

    /** Dua baris judul di atas tabel (judul tebal + keterangan). Header tabel ditulis oleh pemanggil di baris 4. */
    public static function judulSheet(Worksheet $s, string $judul, string $keterangan): void // Tulis judul utama di A1 dan subjudul/metadata di A2
    {
        self::teks($s, 1, 1, $judul); // Tulis teks judul utama di sel A1
        $s->getStyle('A1')->getFont()->setBold(true)->setSize(13); // Styling A1: tebal, ukuran font 13
        self::teks($s, 1, 2, $keterangan); // Tulis teks keterangan/periode di sel A2
        $s->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('555555'); // Styling A2: miring, warna abu-abu gelap (#555555)
    }

    /** "2035-01-03" => "03/01/2035"; null => "-". */
    public static function tanggal(?string $ymd): string // Format tanggal ISO (YYYY-MM-DD) ke format Indonesia (DD/MM/YYYY)
    {
        return $ymd === null ? '-' : date('d/m/Y', (int) strtotime($ymd)); // Kembalikan "-" bila null, selain itu ubah format tanggal
    }

    public static function periode(array $meta): string // Format rentang tanggal periode absensi dari metadata laporan
    {
        $p = $meta['periode_absensi']; // Ambil pasangan tanggal awal & akhir absensi
        return $p['awal'] === null ? '-' : self::tanggal($p['awal']) . ' - ' . self::tanggal($p['akhir']); // Gabungkan "DD/MM/YYYY - DD/MM/YYYY"
    }
}