<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Exports; // Namespace kelas-kelas ekspor Excel

use App\Helpers\LogHelper; // Pencatat error jika library Excel belum terpasang
use PhpOffice\PhpSpreadsheet\Spreadsheet; // Objek workbook Excel utama PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Writer\Xlsx; // Writer PhpSpreadsheet untuk menserialisasi workbook menjadi stream biner .xlsx

/** Menyusun workbook laporan semester: sheet Informasi (metadata) + Rekap Absensi dan/atau Rekap Nilai. */
final class LaporanExporter // Penyusun workbook laporan semester sekaligus pengirim stream unduhan .xlsx
{
    public const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'; // MIME type resmi file Excel (.xlsx)

    /** @param 'absensi'|'nilai'|'semua' $jenis */
    public static function buat(array $laporan, string $jenis = 'semua'): Spreadsheet // Rakit workbook lengkap: Informasi + Absensi dan/atau Nilai
    {
        if (!class_exists(Spreadsheet::class)) { // Cek apakah dependensi PhpSpreadsheet tersedia
            LogHelper::error('phpoffice/phpspreadsheet belum terpasang. Jalankan: composer require phpoffice/phpspreadsheet');
            throw new \RuntimeException('Library Excel belum terpasang.');
        }

        $wb = new Spreadsheet(); // Buat workbook baru (otomatis berisi 1 sheet aktif awal)
        self::informasi($wb, $laporan['meta'], $jenis); // Isi sheet pertama ("Informasi") dengan metadata laporan
        if ($jenis === 'absensi' || $jenis === 'semua') { // Tambahkan sheet rekap absensi per kelas bila diminta
            AbsensiExporter::tambah($wb, $laporan);
        }
        if ($jenis === 'nilai' || $jenis === 'semua') { // Tambahkan sheet rekap nilai per mapel & kelas bila diminta
            NilaiExporter::tambah($wb, $laporan);
        }
        $wb->setActiveSheetIndex(0); // Set fokus awal ke sheet pertama ("Informasi") saat dibuka di Excel
        return $wb; // Kembalikan objek Spreadsheet siap diekspor
    }

    /** Nama berkas aman untuk header: huruf, angka, minus, garis bawah saja. */
    public static function namaFile(array $meta): string // Susun nama file .xlsx yang aman untuk header Content-Disposition
    {
        $bagian = ['laporan', $meta['semester'], $meta['tahun_ajaran'], $meta['kelas'] === 'Semua kelas' ? null : $meta['kelas'], isset($meta['siswa']) ? $meta['siswa'] : null]; // Kumpulkan segmen nama file dari metadata
        $nama = implode('-', array_filter($bagian, static fn($b) => $b !== null)); // Gabungkan segmen non-null dengan tanda '-'
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $nama) . '.xlsx'; // Ganti karakter selain alfanumerik/_/- agar aman di header HTTP
    }

    /** Kirim sebagai unduhan. Dipanggil setelah semua validasi selesai (belum ada output). */
    public static function kirim(Spreadsheet $wb, string $namaFile): void // Ekspor workbook sebagai stream biner .xlsx langsung ke HTTP response
    {
        while (ob_get_level() > 0) { // Bersihkan seluruh output buffer PHP agar byte asing tidak merusak file .xlsx
            ob_end_clean();
        }
        http_response_code(200); // Kirim status HTTP 200 OK
        header('Content-Type: ' . self::MIME); // Beri tahu browser bahwa respon berupa file Excel (.xlsx)
        header('Content-Disposition: attachment; filename="' . $namaFile . '"'); // Paksa browser mengunduh dengan nama file tertentu
        header('Cache-Control: private, no-store'); // Cegah penyimpanan cache file laporan sensitif
        header('X-Content-Type-Options: nosniff'); // Cegah browser menebak-nebak MIME type

        (new Xlsx($wb))->save('php://output'); // Tulis biner .xlsx langsung ke stream output HTTP tanpa file sementara di disk
        $wb->disconnectWorksheets(); // Putus referensi internal sheet agar memori PHP segera dibebaskan
    }

    private static function informasi(Spreadsheet $wb, array $meta, string $jenis): void // Bangun sheet "Informasi" (ringkasan metadata laporan)
    {
        $s = $wb->getActiveSheet(); // Ambil sheet pertama bawaan workbook
        $s->setTitle('Informasi'); // Beri nama tab "Informasi"
        SheetHelper::teks($s, 1, 1, 'LAPORAN AKADEMIK SEMESTER'); // Tulis judul besar di sel A1
        $s->getStyle('A1')->getFont()->setBold(true)->setSize(14); // Styling A1: tebal, ukuran 14

        $baris = [ // Daftar pasangan [Label, Nilai] metadata laporan
            ['Sekolah', $meta['sekolah']],
            ['Tahun Ajaran', $meta['tahun_ajaran']],
            ['Semester', ucfirst($meta['semester'])],
            ['Kelas', $meta['kelas']],
            ['Siswa', $meta['siswa'] ?? 'Semua siswa'],
        ];
        // Periode mengikuti jenis laporan: nilai = nama semester, absensi = rentang tanggal data absensi.
        if ($jenis === 'nilai' || $jenis === 'semua') { // Tampilkan info periode semester bila memuat nilai
            $baris[] = ['Periode penilaian', 'Semester ' . ucfirst($meta['semester']) . ' ' . $meta['tahun_ajaran']];
        }
        if ($jenis === 'absensi' || $jenis === 'semua') { // Tampilkan rentang tanggal absensi bila memuat absensi
            $baris[] = ['Periode data absensi', SheetHelper::periode($meta)];
        }
        $baris[] = ['Tanggal unduh', $meta['tanggal_ekspor']]; // Tambahkan waktu pembuatan file

        foreach ($baris as $i => [$k, $v]) { // Tulis metadata mulai baris 3 (kolom A = label, kolom B = nilai)
            SheetHelper::teks($s, 1, 3 + $i, $k); // Kolom A: label metadata
            SheetHelper::teks($s, 2, 3 + $i, $v); // Kolom B: isi metadata
            $s->getStyle('A' . (3 + $i))->getFont()->setBold(true); // Tebalkan teks label di kolom A
        }
        SheetHelper::lebarOtomatis($s, 2, 3); // Atur lebar kolom A dan B mengikuti isi mulai baris 3
    }
}