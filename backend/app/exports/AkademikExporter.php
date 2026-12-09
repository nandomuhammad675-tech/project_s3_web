<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Exports; // Namespace kelas-kelas ekspor Excel

use PhpOffice\PhpSpreadsheet\Spreadsheet; // Objek workbook utama PhpSpreadsheet

/**
 * Ekspor Data Akademik Admin (absensi, nilai, kedisiplinan) ke XLSX.
 * Aturan: kelas TIDAK PERNAH digabung dalam satu sheet. Absensi dan kedisiplinan = satu sheet per kelas;
 * nilai = satu sheet per mata pelajaran per kelas (mis. MTK-4A) dengan UH 1..n, ASTS, ASAS sebagai kepala kolom.
 */
final class AkademikExporter // Penyusun workbook Excel untuk fitur ekspor Data Akademik (absensi/nilai/disiplin)
{
    /** @param 'absensi'|'nilai'|'disiplin' $jenis */
    public static function buat(string $jenis, array $info, array $rows): Spreadsheet // Bangun workbook: sheet Informasi + sheet data per kelas/mapel
    {
        if (!class_exists(Spreadsheet::class)) { // Pastikan library phpoffice/phpspreadsheet sudah terinstal via Composer
            throw new \RuntimeException('Library Excel belum terpasang.');
        }
        $wb = new Spreadsheet(); // Inisialisasi workbook Excel baru (otomatis punya 1 sheet default)
        $s  = $wb->getActiveSheet(); // Ambil sheet pertama bawaan workbook
        $s->setTitle('Informasi'); // Ubah nama tab sheet pertama menjadi "Informasi"
        $judul = ['absensi' => 'DATA ABSENSI', 'nilai' => 'DATA NILAI', 'disiplin' => 'DATA KEDISIPLINAN'][$jenis]; // Pilih judul sesuai jenis ekspor
        SheetHelper::teks($s, 1, 1, $judul); // Tulis judul laporan di sel A1
        $s->getStyle('A1')->getFont()->setBold(true)->setSize(14); // Styling judul A1: tebal ukuran 14
        $baris = 3; // Mulai tulis tabel metadata filter pada baris 3
        foreach ($info['baris'] as [$k, $v]) { // Isi pasangan label (kolom A) dan nilai metadata (kolom B)
            SheetHelper::teks($s, 1, $baris, $k); // Kolom A: nama informasi/filter
            SheetHelper::teks($s, 2, $baris, $v); // Kolom B: nilai informasi/filter
            $s->getStyle('A' . $baris)->getFont()->setBold(true); // Tebalkan kolom label (kolom A)
            $baris++;
        }
        SheetHelper::lebarOtomatis($s, 2, 3); // Atur lebar kolom A dan B berdasarkan isi mulai baris 3

        $meta = ['keterangan' => $info['keterangan']]; // Siapkan subjudul keterangan untuk tiap sheet data
        match ($jenis) { // Delegasikan pembuatan sheet data sesuai jenis ekspor yang diminta
            'absensi'  => AbsensiExporter::tambahDetail($wb, $meta, $rows), // Buat sheet detail absensi per kelas
            'nilai'    => NilaiExporter::tambahDariBaris($wb, $meta, $rows), // Buat sheet nilai pivot per mapel per kelas
            'disiplin' => DisiplinExporter::tambahDetail($wb, $meta, $rows), // Buat sheet kedisiplinan per kelas
        };
        $wb->setActiveSheetIndex(0); // Kembalikan tab aktif ke sheet pertama ("Informasi") saat file dibuka di Excel
        return $wb; // Kembalikan objek Spreadsheet siap dikirim via LaporanExporter::kirim()
    }
}