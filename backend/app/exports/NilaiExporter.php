<?php
declare(strict_types=1);

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Sheet "Rekap Nilai": satu baris per siswa dan mata pelajaran; kolom UH-1..UH-n mengikuti nomor UH tertinggi. */
final class NilaiExporter
{
    public static function tambah(Spreadsheet $wb, array $laporan): void
    {
        $meta   = $laporan['meta'];
        $maksUh = max(1, (int) $meta['maks_uh']);

        $judul = ['Tahun Ajaran', 'Semester', 'Kelas', 'No. Absen', 'NISN', 'Nama Siswa', 'Mata Pelajaran'];
        for ($i = 1; $i <= $maksUh; $i++) {
            $judul[] = 'UH-' . $i;
        }
        $judul[] = 'ASTS';
        $judul[] = 'ASAS';
        $kolomAsts = 7 + $maksUh + 1;

        $s = $wb->createSheet();
        $s->setTitle('Rekap Nilai');
        SheetHelper::header($s, 1, $judul);

<<<<<<< HEAD
        $baris = 1;
        foreach ($laporan['kelas'] as $k) {
            foreach ($k['nilai'] as $r) {
                $baris++;
                SheetHelper::teks($s, 1, $baris, $meta['tahun_ajaran']);
                SheetHelper::teks($s, 2, $baris, ucfirst($meta['semester']));
                SheetHelper::teks($s, 3, $baris, $k['nama_kelas']);
                SheetHelper::angka($s, 4, $baris, $r['nomor_absen']);
                SheetHelper::teks($s, 5, $baris, $r['nisn']);
                SheetHelper::teks($s, 6, $baris, $r['nama_siswa']);
                SheetHelper::teks($s, 7, $baris, $r['nama_mapel']);
                for ($i = 1; $i <= $maksUh; $i++) {
                    SheetHelper::angka($s, 7 + $i, $baris, $r['uh'][$i] ?? null);
                }
                SheetHelper::angka($s, $kolomAsts, $baris, $r['asts']);
                SheetHelper::angka($s, $kolomAsts + 1, $baris, $r['asas']);
=======
        usort($list, static fn(array $a, array $b): int =>
            [$a['nomor_absen'] === null ? PHP_INT_MAX : (int) $a['nomor_absen'], (string) $a['nama_siswa']]
            <=> [$b['nomor_absen'] === null ? PHP_INT_MAX : (int) $b['nomor_absen'], (string) $b['nama_siswa']]);

        $baris = 4;
        $urut = 0;
        foreach ($list as $r) {
            $baris++;
            // No = urutan baris (1, 2, 3, ...). Dulu memakai nomor_absen sehingga kosong bila nomor absen belum diisi.
            SheetHelper::angka($s, 1, $baris, ++$urut);
            SheetHelper::teks($s, 2, $baris, (string) $r['nisn']);
            SheetHelper::teks($s, 3, $baris, (string) $r['nama_siswa']);
            for ($i = 1; $i <= $maksUh; $i++) {
                SheetHelper::angka($s, 3 + $i, $baris, isset($r['uh'][$i]) ? (int) $r['uh'][$i] : null);
>>>>>>> 2fd33cd28b4c9649b8a65469341bc29225ed4ce9
            }
        }
        SheetHelper::bingkai($s, count($judul), 2, $baris);
        SheetHelper::lebarOtomatis($s, count($judul));
        // Kolom A berisi judul panjang (A1/A2) sehingga auto-size membuatnya sangat lebar; kunci lebarnya.
        $s->getColumnDimension('A')->setAutoSize(false)->setWidth(6);
    }
}