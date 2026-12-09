<?php
declare(strict_types=1); // Wajib tipe data ketat

namespace App\Exports; // Namespace kelas-kelas ekspor Excel

use PhpOffice\PhpSpreadsheet\Spreadsheet; // Objek workbook utama PhpSpreadsheet

/**
 * Nilai: SATU SHEET PER MATA PELAJARAN PER KELAS, nama sheet "<KODE MAPEL>-<KELAS>" (mis. MTK-4A).
 * Kelas dan mapel tidak pernah digabung dalam satu sheet. Jenis ujian menjadi kepala kolom:
 * No | NISN | Nama Siswa | UH 1 | UH 2 | ... | ASTS | ASAS.
 */
final class NilaiExporter // Pembentuk sheet Excel rekap nilai (1 sheet per mata pelajaran per kelas)
{
    public static function tambah(Spreadsheet $wb, array $laporan): void // Tambahkan sheet nilai dari struktur data laporan semester
    {
        $meta = $laporan['meta']; // Metadata tahun ajaran & semester
        foreach ($laporan['kelas'] as $k) { // Loop tiap kelas dalam laporan
            $perMapel = []; // Kelompokkan data nilai siswa berdasarkan id_mapel
            foreach ($k['nilai'] as $r) {
                $perMapel[(int) $r['id_mapel']][] = $r;
            }
            foreach ($perMapel as $list) { // Buat satu sheet Excel untuk setiap mapel di kelas tersebut
                self::sheetMapel(
                    $wb,
                    $k['nama_kelas'],
                    (string) $list[0]['nama_mapel'],
                    $list[0]['kode_mapel'] ?? null,
                    $list,
                    'Tahun Ajaran ' . $meta['tahun_ajaran'] . ' | Semester ' . ucfirst($meta['semester'])
                );
            }
        }
    }

    /**
     * Dari baris nilai mentah Data Akademik (satu baris per penilaian) menjadi sheet per kelas+mapel.
     * @param array<int, array<string, mixed>> $rows id_siswa,nisn,nama_siswa,nomor_absen,nama_kelas,id_mapel,nama_mapel,kode_mapel,jenis,nomor_uh,nilai
     */
    public static function tambahDariBaris(Spreadsheet $wb, array $meta, array $rows): void // Pivot baris nilai mentah (Data Akademik) menjadi sheet per kelas+mapel
    {
        $semuaSem = array_values(array_unique(array_map(static fn(array $r): string => (string) ($r['semester'] ?? ''), $rows))); // Deteksi daftar semester unik pada data
        $banyakSem = count($semuaSem) > 1; // Jika lebih dari 1 semester, pisahkan sheet ganjil & genap
        $kelompok = []; // Struktur pivot: [nama_kelas][id_mapel|semester] => daftar baris per siswa
        foreach ($rows as $r) { // Agregasi setiap baris penilaian ke slot siswa & kolom UH/ASTS/ASAS
            $kunciMapel = (int) $r['id_mapel'] . '|' . ($banyakSem ? (string) $r['semester'] : ''); // Kunci unik mapel (+ semester jika campur)
            $g = &$kelompok[(string) $r['nama_kelas']][$kunciMapel]; // Referensi grup mapel pada kelas bersangkutan
            $g['semester'] = $banyakSem ? (string) $r['semester'] : null; // Simpan semester jika perlu dibedakan di nama sheet
            $g['nama_mapel'] = $r['nama_mapel'];
            $g['kode_mapel'] = $r['kode_mapel'] ?? null;
            $kunci = (int) $r['id_siswa']; // Kunci baris per siswa
            $g['baris'][$kunci] ??= [ // Inisialisasi struktur baris siswa jika belum ada
                'nisn' => $r['nisn'], 'nama_siswa' => $r['nama_siswa'], 'nomor_absen' => $r['nomor_absen'] ?? null,
                'uh' => [], 'asts' => null, 'asas' => null,
            ];
            if ($r['jenis'] === 'UH') { // Nilai UH disimpan berdasarkan nomor_uh (UH 1, UH 2, dst.)
                $g['baris'][$kunci]['uh'][(int) $r['nomor_uh']] = (int) $r['nilai'];
            } else { // Nilai ASTS atau ASAS disimpan di key huruf kecilnya ('asts' / 'asas')
                $g['baris'][$kunci][strtolower((string) $r['jenis'])] = (int) $r['nilai'];
            }
            unset($g); // Putus referensi variabel loop agar aman
        }
        ksort($kelompok, SORT_NATURAL); // Urutkan nama kelas secara natural
        foreach ($kelompok as $namaKelas => $mapel) { // Cetak 1 sheet untuk tiap kelas dan mapel
            foreach ($mapel as $g) {
                self::sheetMapel($wb, (string) $namaKelas, (string) $g['nama_mapel'], $g['kode_mapel'], array_values($g['baris']), $meta['keterangan'], $g['semester'] === null ? '' : ($g['semester'] === 'ganjil' ? '-GJL' : '-GNP'));
            }
        }
    }

    /** @param array<int, array<string, mixed>> $list baris siswa: nisn, nama_siswa, nomor_absen, uh[nomor=>nilai], asts, asas */
    private static function sheetMapel(Spreadsheet $wb, string $namaKelas, string $namaMapel, ?string $kode, array $list, string $keterangan, string $akhiran = ''): void // Bangun 1 sheet Excel untuk satu mapel di satu kelas
    {
        $maksUh = 1; // Minimal selalu ada 1 kolom "UH 1"
        foreach ($list as $r) { // Cari nomor UH terbesar untuk menentukan jumlah kolom UH dinamis
            foreach (array_keys($r['uh']) as $n) {
                $maksUh = max($maksUh, (int) $n);
            }
        }
        $judul = ['No', 'NISN', 'Nama Siswa']; // Susun header kolom tetap bagian kiri
        for ($i = 1; $i <= $maksUh; $i++) { // Tambahkan kolom UH 1 .. UH N secara dinamis
            $judul[] = 'UH ' . $i;
        }
        $judul[] = 'ASTS'; // Kolom nilai ASTS
        $judul[] = 'ASAS'; // Kolom nilai ASAS
        $kolomAsts = 3 + $maksUh + 1; // Posisi indeks kolom ASTS setelah kolom No, NISN, Nama, dan UH 1..N

        $s = $wb->createSheet(); // Buat sheet baru di workbook PhpSpreadsheet
        $s->setTitle(SheetHelper::namaSheet($wb, SheetHelper::kodeMapel($kode, $namaMapel) . '-' . $namaKelas . $akhiran)); // Nama tab mis. "MTK-4A" atau "MTK-4A-GJL"
        SheetHelper::judulSheet($s, 'NILAI ' . mb_strtoupper($namaMapel) . ' | KELAS ' . $namaKelas . ($akhiran === '' ? '' : ($akhiran === '-GJL' ? ' | SEMESTER GANJIL' : ' | SEMESTER GENAP')), $keterangan); // Tulis judul (A1) & keterangan (A2)
        SheetHelper::header($s, 4, $judul); // Tulis & styling header tabel di baris 4 + freeze pane

        usort($list, static fn(array $a, array $b): int => // Urutkan siswa berdasarkan nomor absen (null di belakang), lalu abjad nama
            [$a['nomor_absen'] === null ? PHP_INT_MAX : (int) $a['nomor_absen'], (string) $a['nama_siswa']]
            <=> [$b['nomor_absen'] === null ? PHP_INT_MAX : (int) $b['nomor_absen'], (string) $b['nama_siswa']]);

        $baris = 4; // Baris data siswa mulai di baris 5
        $urut = 0; // Penghitung nomor urut baris
        foreach ($list as $r) { // Tulis nilai tiap siswa baris demi baris
            $baris++;
            // No = urutan baris (1, 2, 3, ...). Dulu memakai nomor_absen sehingga kosong bila nomor absen belum diisi.
            SheetHelper::angka($s, 1, $baris, ++$urut); // Kolom A: nomor urut
            SheetHelper::teks($s, 2, $baris, (string) $r['nisn']); // Kolom B: NISN sebagai string
            SheetHelper::teks($s, 3, $baris, (string) $r['nama_siswa']); // Kolom C: Nama siswa
            for ($i = 1; $i <= $maksUh; $i++) { // Isi kolom UH 1 .. UH N (kosong bila siswa belum punya nilai UH ke-i)
                SheetHelper::angka($s, 3 + $i, $baris, isset($r['uh'][$i]) ? (int) $r['uh'][$i] : null);
            }
            SheetHelper::angka($s, $kolomAsts, $baris, $r['asts'] === null ? null : (int) $r['asts']); // Isi nilai ASTS (atau kosong jika null)
            SheetHelper::angka($s, $kolomAsts + 1, $baris, $r['asas'] === null ? null : (int) $r['asas']); // Isi nilai ASAS (atau kosong jika null)
        }
        SheetHelper::bingkai($s, count($judul), 5, $baris); // Pasang border tipis untuk seluruh sel data nilai
        SheetHelper::lebarOtomatis($s, count($judul)); // Atur lebar otomatis semua kolom
        // Kolom A berisi judul panjang (A1/A2) sehingga auto-size membuatnya sangat lebar; kunci lebarnya.
        $s->getColumnDimension('A')->setAutoSize(false)->setWidth(6); // Paksa lebar kolom No tetap sempit (6)
    }
}