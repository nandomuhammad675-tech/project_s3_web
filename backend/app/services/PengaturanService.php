<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Helpers\Validasi;
use App\Repositories\PengaturanSistemRepository;
use App\Validators\KontenValidator;

/**
 * Seluruh pengaturan dinamis Website Publik (Maintenance, Identitas & Kontak, Sosmed, Peta,
 * Profil/Visi/Misi/Sambutan/Sejarah, Video Profil, dan PPDB Lengkap: Status, Jadwal, Formulir,
 * Informasi, Persyaratan, Alur, Panduan NIK, FAQ).
 */
final class PengaturanService
{
    public const PPDB_STATUS = ['otomatis', 'belum_dibuka', 'dibuka', 'ditutup'];

    /** Definisi daftar-putih kunci beserta tipe validasi & panjang maksimalnya. */
    private const SKEMA = [
        // Maintenance website publik
        'website_maintenance'          => ['tipe' => 'bool',   'label' => 'Mode perbaikan website'],
        'website_maintenance_judul'    => ['tipe' => 'text',   'label' => 'Judul perbaikan', 'max' => 150],
        'website_maintenance_pesan'    => ['tipe' => 'text',   'label' => 'Pesan perbaikan', 'max' => 2000],
        'website_maintenance_estimasi' => ['tipe' => 'text',   'label' => 'Estimasi selesai', 'max' => 150],

        // Maintenance aplikasi internal (login PWA Guru + mobile Guru/Wali; Admin dikecualikan)
        'aplikasi_maintenance'         => ['tipe' => 'bool',   'label' => 'Mode perbaikan aplikasi Guru/Wali'],
        'aplikasi_maintenance_pesan'   => ['tipe' => 'text',   'label' => 'Pesan perbaikan aplikasi', 'max' => 2000],

        // Identitas & Kontak
        'sekolah_nama'                 => ['tipe' => 'text',   'label' => 'Nama sekolah', 'max' => 120],
        'sekolah_tagline'              => ['tipe' => 'text',   'label' => 'Tagline sekolah', 'max' => 250],
        'sekolah_deskripsi'            => ['tipe' => 'text',   'label' => 'Deskripsi singkat', 'max' => 500],
        'kontak_alamat'                => ['tipe' => 'text',   'label' => 'Alamat sekolah', 'max' => 500],
        'kontak_telepon'               => ['tipe' => 'text',   'label' => 'Telepon sekolah', 'max' => 50],
        'kontak_whatsapp'              => ['tipe' => 'text',   'label' => 'WhatsApp sekolah', 'max' => 50],
        'kontak_email'                 => ['tipe' => 'email',  'label' => 'Email sekolah', 'max' => 120],
        'kontak_jam_layanan'           => ['tipe' => 'text',   'label' => 'Jam layanan', 'max' => 120],
        'sosmed_instagram'             => ['tipe' => 'url',    'label' => 'URL Instagram'],
        'sosmed_facebook'              => ['tipe' => 'url',    'label' => 'URL Facebook'],
        'sosmed_youtube'               => ['tipe' => 'url',    'label' => 'URL YouTube'],
        'sosmed_tiktok'                => ['tipe' => 'url',    'label' => 'URL TikTok'],
        'kontak_peta_embed'            => ['tipe' => 'url',    'label' => 'URL Embed Google Maps'],
        'kontak_peta_link'             => ['tipe' => 'url',    'label' => 'URL Tautan Google Maps'],

        // Profil Sekolah
        'video_profil_url'             => ['tipe' => 'url',    'label' => 'URL video profil'],
        'profil_visi'                  => ['tipe' => 'text',   'label' => 'Visi sekolah', 'max' => 1000],
        'profil_misi'                  => ['tipe' => 'json_str', 'label' => 'Daftar misi'],
        'profil_sambutan'              => ['tipe' => 'text',   'label' => 'Sambutan Kepala Sekolah', 'max' => 5000],
        'profil_sejarah'               => ['tipe' => 'json_obj', 'label' => 'Sejarah sekolah', 'fields' => ['judul', 'isi']],

        // PPDB Lengkap
        'ppdb_status'                  => ['tipe' => 'enum',   'label' => 'Status PPDB', 'boleh' => self::PPDB_STATUS],
        'ppdb_tahun_ajaran'            => ['tipe' => 'text',   'label' => 'Tahun ajaran PPDB', 'max' => 30],
        'ppdb_tanggal_buka'            => ['tipe' => 'date',   'label' => 'Tanggal buka PPDB'],
        'ppdb_tanggal_tutup'           => ['tipe' => 'date',   'label' => 'Tanggal tutup PPDB'],
        'ppdb_pesan_belum_dibuka'      => ['tipe' => 'text',   'label' => 'Pesan PPDB belum dibuka', 'max' => 1000],
        'ppdb_pesan_ditutup'           => ['tipe' => 'text',   'label' => 'Pesan PPDB ditutup', 'max' => 1000],
        'ppdb_form_url'                => ['tipe' => 'url',    'label' => 'Link Google Form PPDB'],
        'ppdb_jadwal'                  => ['tipe' => 'json_obj', 'label' => 'Jadwal tahapan PPDB', 'fields' => ['tahap', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']],
        'ppdb_informasi_judul'         => ['tipe' => 'text',   'label' => 'Judul seksi Informasi PPDB', 'max' => 120],
        'ppdb_informasi'               => ['tipe' => 'json_obj', 'label' => 'Kartu informasi PPDB', 'fields' => ['ikon', 'warna', 'judul', 'isi']],
        'ppdb_persyaratan_judul'       => ['tipe' => 'text',   'label' => 'Judul seksi Persyaratan PPDB', 'max' => 120],
        'ppdb_persyaratan'             => ['tipe' => 'json_str', 'label' => 'Daftar persyaratan PPDB'],
        'ppdb_catatan_persyaratan'     => ['tipe' => 'text',   'label' => 'Catatan persyaratan PPDB', 'max' => 1000],
        'ppdb_alur'                    => ['tipe' => 'json_obj', 'label' => 'Alur pendaftaran PPDB', 'fields' => ['judul', 'isi']],
        'ppdb_catatan_nik'             => ['tipe' => 'text',   'label' => 'Catatan panduan NIK', 'max' => 1000],
        'ppdb_faq'                     => ['tipe' => 'json_obj', 'label' => 'FAQ PPDB', 'fields' => ['q', 'a']],
    ];

    /**
     * Nilai bawaan jika baris kunci BELUM ADA di tabel pengaturan_sistem (agar Admin & Website
     * langsung menampilkan konten awal siap edit walau seed belum dijalankan; bila Admin sudah
     * menyimpan — termasuk mengosongkan daftar — nilai dari database selalu dipakai).
     */
    private const DEFAULTS = [
        'ppdb_informasi_judul'     => 'Informasi',
        'ppdb_persyaratan_judul'   => 'Persyaratan Pendaftaran',
        'ppdb_informasi'           => [
            ['ikon' => 'kalender', 'warna' => '', 'judul' => 'Jadwal',          'isi' => 'Informasi jadwal pembukaan dan penutupan PPDB'],
            ['ikon' => 'papan',    'warna' => '', 'judul' => 'Persyaratan',     'isi' => 'Dokumen dan data yang perlu disiapkan sebelum mendaftar'],
            ['ikon' => 'dokumen',  'warna' => '', 'judul' => 'Formulir Online', 'isi' => 'Isi formulir pendaftaran secara online dengan mudah'],
            ['ikon' => 'centang',  'warna' => '', 'judul' => 'Proses Mudah',    'isi' => 'Ikuti langkah-langkah pendaftaran yang sederhana'],
        ],
        'ppdb_persyaratan'         => [
            'Fotokopi Akta Kelahiran sebanyak 1 lembar.',
            'Fotokopi Kartu Keluarga (KK) yang masih berlaku.',
            'Fotokopi Kartu Indonesia Sehat atau dokumen PKH (jika memiliki).',
            'Fotokopi Ijazah atau Surat Keterangan Tamat TK (jika ada).',
            'Fotokopi Kartu Tanda Penduduk (KTP) Ayah dan Ibu.',
        ],
        'ppdb_catatan_persyaratan' => 'Seluruh dokumen persyaratan di atas wajib disiapkan oleh orang tua/wali murid dan diserahkan kepada pihak sekolah pada saat proses pendaftaran ulang atau verifikasi berkas.',
        'ppdb_alur'                => [
            ['judul' => 'Persiapkan Data',   'isi' => 'Siapkan fotokopi dokumen dan data yang diperlukan sesuai persyaratan.'],
            ['judul' => 'Isi Formulir',      'isi' => 'Lengkapi formulir pendaftaran online dengan data yang benar.'],
            ['judul' => 'Periksa Data',      'isi' => 'Pastikan seluruh data sudah benar sebelum mengirimkan formulir.'],
            ['judul' => 'Formulir Terkirim', 'isi' => 'Setelah dikirim, data pendaftaran Anda tercatat pada formulir sekolah.'],
            ['judul' => 'Daftar Ulang',      'isi' => 'Serahkan fotokopi dokumen persyaratan kepada pihak sekolah saat daftar ulang.'],
        ],
        'ppdb_catatan_nik'         => 'NIK wajib diisi dengan angka dan harus terdiri dari tepat 16 karakter sesuai dokumen resmi (KK/Akta).',
    ];

    private PengaturanSistemRepository $repo;

    public function __construct(?PengaturanSistemRepository $repo = null)
    {
        $this->repo = $repo ?? new PengaturanSistemRepository();
    }

    /** GET /api/public/pengaturan */
    public function publik(): array
    {
        $kunci = array_keys(self::SKEMA);
        $baris = $this->repo->untukKunci($kunci);
        $hasil = [];
        foreach (self::SKEMA as $k => $def) {
            if (!array_key_exists($k, $baris) && array_key_exists($k, self::DEFAULTS)) {
                $hasil[$k] = self::DEFAULTS[$k];
                continue;
            }
            $raw = $baris[$k]['nilai'] ?? null;
            $hasil[$k] = $this->decodeNilai($def['tipe'], $raw);
        }
        $hasil['ppdb_status_efektif'] = self::hitungStatusPpdbEfektif(
            (string) ($hasil['ppdb_status'] ?? 'belum_dibuka'),
            is_string($hasil['ppdb_tanggal_buka'] ?? null) ? $hasil['ppdb_tanggal_buka'] : null,
            is_string($hasil['ppdb_tanggal_tutup'] ?? null) ? $hasil['ppdb_tanggal_tutup'] : null
        );
        return $hasil;
    }

    /** GET /api/admin/pengaturan: nilai + waktu dan pengguna yang terakhir mengubah. */
    public function admin(): array
    {
        $kunci = array_keys(self::SKEMA);
        $baris = $this->repo->untukKunci($kunci);
        $hasil = [];
        foreach (self::SKEMA as $k => $def) {
            if (!array_key_exists($k, $baris) && array_key_exists($k, self::DEFAULTS)) {
                $hasil[$k] = [
                    'nilai'       => self::DEFAULTS[$k],
                    'diubah_pada' => null,
                    'diubah_oleh' => null,
                ];
                continue;
            }
            $raw = $baris[$k]['nilai'] ?? null;
            $hasil[$k] = [
                'nilai'       => $this->decodeNilai($def['tipe'], $raw),
                'diubah_pada' => $baris[$k]['diubah_pada'] ?? null,
                'diubah_oleh' => $baris[$k]['diubah_oleh'] ?? null,
            ];
        }
        $hasil['ppdb_status_efektif'] = [
            'nilai' => self::hitungStatusPpdbEfektif(
                (string) ($hasil['ppdb_status']['nilai'] ?? 'belum_dibuka'),
                is_string($hasil['ppdb_tanggal_buka']['nilai'] ?? null) ? $hasil['ppdb_tanggal_buka']['nilai'] : null,
                is_string($hasil['ppdb_tanggal_tutup']['nilai'] ?? null) ? $hasil['ppdb_tanggal_tutup']['nilai'] : null
            ),
            'diubah_pada' => null,
            'diubah_oleh' => null,
        ];
        return $hasil;
    }

    /** Parsial: hanya kunci yang dikirim; null/kosong menghapus nilai. */
    public function ubah(int $idUser, array $in): array
    {
        $v = new Validasi($in);
        $d = [];

        foreach (self::SKEMA as $k => $def) {
            if (!$v->ada($k)) {
                continue;
            }
            $label = $def['label'];
            switch ($def['tipe']) {
                case 'bool':
                    $b = $v->bool($k, $label, false);
                    $d[$k] = $b ? '1' : '0';
                    break;
                case 'enum':
                    $d[$k] = $v->enum($k, $label, $def['boleh'], false);
                    break;
                case 'date':
                    $d[$k] = $v->tanggal($k, $label, false);
                    break;
                case 'email':
                    $d[$k] = $v->email($k, $label, false, (int) ($def['max'] ?? 120));
                    break;
                case 'url':
                    $d[$k] = KontenValidator::url($v, $k, $label);
                    break;
                case 'text':
                    $d[$k] = $v->string($k, $label, false, (int) ($def['max'] ?? 2000));
                    break;
                case 'json_str':
                    $d[$k] = $this->validasiJsonStringList($v, $in, $k, $label);
                    break;
                case 'json_obj':
                    $d[$k] = $this->validasiJsonObjList($v, $in, $k, $label, $def['fields']);
                    break;
            }
        }

        if (isset($d['ppdb_tanggal_buka'], $d['ppdb_tanggal_tutup'])
            && $d['ppdb_tanggal_buka'] !== null && $d['ppdb_tanggal_tutup'] !== null
            && $d['ppdb_tanggal_tutup'] < $d['ppdb_tanggal_buka']) {
            $v->error('ppdb_tanggal_tutup', 'Tanggal tutup PPDB tidak boleh sebelum tanggal buka.');
        }

        if (!$d) {
            $v->error('pengaturan', 'Kirim minimal satu bidang pengaturan untuk disimpan.');
        }
        $v->selesai();

        Database::transaksi(function () use ($d, $idUser): void {
            foreach ($d as $k => $nilai) {
                $this->repo->simpan($k, $nilai, $idUser);
            }
        });

        return $this->admin();
    }

    public static function hitungStatusPpdbEfektif(string $status, ?string $buka, ?string $tutup): string
    {
        if (in_array($status, ['belum_dibuka', 'dibuka', 'ditutup'], true)) {
            return $status;
        }
        // Mode otomatis berdasarkan tanggal hari ini (Asia/Jakarta)
        $hariIni = (new \DateTimeImmutable('today'))->format('Y-m-d');
        if ($buka !== null && $buka !== '' && $hariIni < $buka) {
            return 'belum_dibuka';
        }
        if ($tutup !== null && $tutup !== '' && $hariIni > $tutup) {
            return 'ditutup';
        }
        if (($buka === null || $buka === '') && ($tutup === null || $tutup === '')) {
            return 'belum_dibuka';
        }
        return 'dibuka';
    }

    private function decodeNilai(string $tipe, ?string $raw): mixed
    {
        if ($tipe === 'bool') {
            return $raw === '1' || strtolower((string) $raw) === 'true';
        }
        if ($tipe === 'json_str' || $tipe === 'json_obj') {
            if ($raw === null || trim($raw) === '') {
                return [];
            }
            $j = json_decode($raw, true);
            return is_array($j) ? $j : [];
        }
        return $raw;
    }

    private function validasiJsonStringList(Validasi $v, array $in, string $k, string $label): string
    {
        $raw = $in[$k] ?? [];
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : array_filter(array_map('trim', preg_split('/\R/', $raw) ?: []));
        }
        if (!is_array($raw)) {
            $v->error($k, $label . ' harus berupa daftar teks.');
            return '[]';
        }
        $out = [];
        foreach ($raw as $item) {
            if (!is_string($item) && !is_numeric($item)) {
                $v->error($k, 'Setiap butir pada ' . $label . ' harus berupa teks.');
                return '[]';
            }
            $t = trim((string) $item);
            if ($t !== '') {
                $out[] = mb_substr($t, 0, 1000);
            }
        }
        return (string) json_encode(array_values($out), JSON_UNESCAPED_UNICODE);
    }

    /** @param string[] $fields */
    private function validasiJsonObjList(Validasi $v, array $in, string $k, string $label, array $fields): string
    {
        $raw = $in[$k] ?? [];
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            $raw = is_array($dec) ? $dec : null;
        }
        if (!is_array($raw)) {
            $v->error($k, $label . ' harus berupa daftar objek yang valid.');
            return '[]';
        }
        $out = [];
        foreach ($raw as $item) {
            if (!is_array($item)) {
                $v->error($k, 'Setiap item pada ' . $label . ' harus berupa objek.');
                return '[]';
            }
            $row = [];
            $adaIsi = false;
            foreach ($fields as $f) {
                $val = isset($item[$f]) && (is_string($item[$f]) || is_numeric($item[$f]))
                    ? trim((string) $item[$f])
                    : '';
                $row[$f] = mb_substr($val, 0, 3000);
                if ($row[$f] !== '') {
                    $adaIsi = true;
                }
            }
            if ($adaIsi) {
                $out[] = $row;
            }
        }
        return (string) json_encode(array_values($out), JSON_UNESCAPED_UNICODE);
    }
}
