<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Exports; // Namespace kelas-kelas ekspor Excel

use PhpOffice\PhpSpreadsheet\Spreadsheet; // Objek workbook utama PhpSpreadsheet

/** Kedisiplinan: SATU SHEET PER KELAS ("DIS-<KELAS>"); kelas tidak pernah digabung. */
final class DisiplinExporter // Pembentuk sheet Excel catatan kedisiplinan (1 sheet per kelas)
{
    /** @param array<int, array<string, mixed>> $rows tanggal, nisn, nama_siswa, nama_kelas, jenis_pelanggaran, catatan, nama_guru */
    public static function tambahDetail(Spreadsheet $wb, array $meta, array $rows): void // Tambahkan sheet detail pelanggaran kedisiplinan per kelas
    {
        $judul = ['Tanggal', 'NISN', 'Nama Siswa', 'Jenis Pelanggaran', 'Catatan', 'Dicatat oleh']; // Header kolom tabel kedisiplinan
        foreach (AbsensiExporter::perKelas($rows) as $nama => $list) { // Kelompokkan baris per kelas agar tidak tercampur
            $s = $wb->createSheet(); // Buat sheet baru di workbook PhpSpreadsheet
            $s->setTitle(SheetHelper::namaSheet($wb, 'DIS-' . $nama)); // Beri nama tab unik berawalan "DIS-"
            SheetHelper::judulSheet($s, 'CATATAN KEDISIPLINAN KELAS ' . $nama, $meta['keterangan']); // Tulis judul (A1) & keterangan periode (A2)
            SheetHelper::header($s, 4, $judul); // Tulis & styling baris header kolom pada baris 4 + freeze pane
            $baris = 4; // Baris data pertama akan ditulis di baris 5
            foreach ($list as $r) { // Tulis setiap catatan pelanggaran siswa ke sel Excel
                $baris++;
                SheetHelper::teks($s, 1, $baris, SheetHelper::tanggal($r['tanggal'])); // Kolom A: Tanggal kejadian (DD/MM/YYYY)
                SheetHelper::teks($s, 2, $baris, (string) $r['nisn']); // Kolom B: NISN siswa (teks eksplisit)
                SheetHelper::teks($s, 3, $baris, (string) $r['nama_siswa']); // Kolom C: Nama siswa
                SheetHelper::teks($s, 4, $baris, (string) $r['jenis_pelanggaran']); // Kolom D: Jenis/kategori pelanggaran
                SheetHelper::teks($s, 5, $baris, (string) $r['catatan']); // Kolom E: Uraian catatan kedisiplinan
                SheetHelper::teks($s, 6, $baris, (string) ($r['nama_guru'] ?? '')); // Kolom F: Nama guru pencatat
            }
            SheetHelper::bingkai($s, count($judul), 5, $baris); // Pasang border tipis pada seluruh area data
            SheetHelper::lebarOtomatis($s, count($judul)); // Atur lebar otomatis semua kolom
            $s->getColumnDimension('E')->setAutoSize(false)->setWidth(60); // Kunci lebar kolom E (Catatan) ke 60 agar tetap rapi
            $s->getStyle('E5:E' . $baris)->getAlignment()->setWrapText(true); // Aktifkan wrap text di kolom E agar catatan panjang turun ke baris baru
        }
    }
}
