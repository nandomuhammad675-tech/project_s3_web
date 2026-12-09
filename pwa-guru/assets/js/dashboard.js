/**
 * dashboard.js - Beranda Guru. Memanggil GET /api/guru/me, /api/guru/siswa, /api/guru/dasbor/absensi, /api/guru/absensi.
 */
// Controller halaman Beranda Guru: menampilkan sapaan WIB, ringkasan kelas wali, dan status absensi hari ini.
(function () {
    'use strict';

    var S = window.SIKESA;
    // Seluruh tanggal dan salam diselaraskan ke zona waktu WIB (Asia/Jakarta).
    var TZ = 'Asia/Jakarta';
    var $ = function (id) { return document.getElementById(id); };

    /* ---------- Tanggal & sapaan ---------- */
    // Format tanggal lengkap bahasa Indonesia (contoh: Senin, 10 Agustus 2026).
    function tanggalPanjang(d) {
        return new Intl.DateTimeFormat('id-ID', {
            timeZone: TZ, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        }).format(d);
    }
    // Mengambil jam saat ini (0-23) dalam zona waktu WIB untuk menentukan salam.
    function jamSekarang(d) {
        return parseInt(new Intl.DateTimeFormat('en-GB', { timeZone: TZ, hour: '2-digit', hour12: false }).format(d), 10) % 24;
    }
    // Aturan salam berdasarkan waktu WIB: pagi (<11), siang (<15), sore (<18), malam (>=18).
    function salam(jam) {
        if (jam < 11) { return 'Selamat pagi'; }
        if (jam < 15) { return 'Selamat siang'; }
        if (jam < 18) { return 'Selamat sore'; }
        return 'Selamat malam';
    }
    function namaPanggilan(nama) {
        return String(nama || '').trim().split(/\s+/)[0] || '';
    }
    function cap(s) { s = String(s || ''); return s.charAt(0).toUpperCase() + s.slice(1); }

    /* ---------- Render ---------- */
    // Menampilkan tanggal hari ini dan teks sapaan nama depan guru di header beranda.
    function renderSapaan(d, guru) {
        var depan = namaPanggilan(guru.nama_guru);
        var sapaan = guru.sapaan || 'Bapak/Ibu';   // belum ada kolom jenis kelamin; boleh dikirim API sebagai "sapaan"
        $('tanggalHariIni').textContent = tanggalPanjang(d);
        $('sapaan').textContent = salam(jamSekarang(d)) + (depan ? ', ' + sapaan + ' ' + depan : '');
    }

    // Mengisi kartu kelas wali (nama kelas, tahun ajaran/semester aktif, jumlah siswa) atau pesan bila belum jadi wali kelas.
    function renderKelas(kelas, ta) {
        var kartu = $('kartuKelas');
        kartu.setAttribute('aria-busy', 'false');
        if (!kelas) {
            $('kelasNama').textContent = 'Belum ada kelas';
            $('kelasMeta').textContent = 'Anda belum menjadi wali kelas pada tahun ajaran ini.';
            $('kelasStat').hidden = true;
            return;
        }
        $('kelasStat').hidden = false;
        $('kelasNama').textContent = 'Kelas ' + (kelas.nama_kelas || '-');
        var meta = [];
        if (ta && ta.nama_tahun) { meta.push('Tahun Ajaran ' + ta.nama_tahun); }
        if (ta && ta.semester_aktif) { meta.push('Semester ' + cap(ta.semester_aktif)); }
        $('kelasMeta').textContent = meta.join(' \u00b7 ') || '\u00a0';
        var n = kelas.jumlah_siswa;
        $('jumlahSiswa').textContent = (n === undefined || n === null) ? '-' : String(n);
    }

    // Mengatur teks dan warna badge status absensi (muted=libur, ok=sudah, warn=belum).
    function setChip(teks, jenis) {
        var c = $('absenChip');
        c.textContent = teks;
        c.className = 'chip chip--' + jenis;
    }

    // Merender kartu absensi harian berdasarkan 4 kondisi: tanpa kelas, hari libur, sudah absen (+rekap H/S/I/A), atau belum absen.
    function renderAbsensi(d, kelas, absensi, libur) {
        var kartu = $('kartuAbsen');
        kartu.setAttribute('aria-busy', 'false');

        if (!kelas) { kartu.hidden = true; return; }
        kartu.hidden = false;

        var tombol = $('absenTombol');
        var rekap = $('absenRekap');
        $('absenTanggal').textContent = tanggalPanjang(d);
        rekap.hidden = true;
        tombol.hidden = true;

        if (libur) {
            setChip('Libur', 'muted');
            $('absenPesan').textContent = (libur.keterangan ? libur.keterangan + '. ' : '') + 'Tidak ada absensi hari ini.';
            return;
        }

        var label = tombol.querySelector('span');
        if (absensi && absensi.sudah_absen) {
            setChip('Sudah', 'ok');
            $('absenPesan').textContent = 'Absensi hari ini sudah tercatat.';
            var r = absensi.ringkasan || null;
            if (r) {
                ['hadir', 'sakit', 'izin', 'alpa'].forEach(function (k) {
                    var el = rekap.querySelector('[data-rekap="' + k + '"]');
                    if (el) { el.textContent = String(r[k] || 0); }
                });
                rekap.hidden = false;
            }
            label.textContent = 'Lihat / Ubah Absensi';
        } else {
            setChip('Belum', 'warn');
            $('absenPesan').textContent = 'Absensi belum diisi. Catat kehadiran sebelum pelajaran dimulai.';
            label.textContent = 'Isi Absensi';
        }
        tombol.hidden = false;
    }

    /* ---------- Muat data ---------- */
    var errorBox = $('dashError');
    var kartuKelas = $('kartuKelas');
    var kartuAbsen = $('kartuAbsen');
    // Flag anti-duplikasi agar klik "Coba lagi" berulang tidak memicu fetch bertumpuk.
    var sedangMuat = false;

    // Render cepat sapaan dari cache localStorage sambil menunggu respons API selesai.
    function tampilSapaanDariSesi() {
        var u = S.getUser() || {};
        renderSapaan(new Date(), { nama_guru: u.nama_guru || u.nama || '', sapaan: u.sapaan });
    }

    // Menampilkan kotak error dan menyembunyikan kartu ringkasan saat gagal memuat data.
    function tampilError(pesan) {
        errorBox.querySelector('[data-error-message]').textContent = pesan;
        errorBox.hidden = false;
        kartuKelas.hidden = true;
        kartuAbsen.hidden = true;
    }

    // Alur muat beranda: 1) GET /api/guru/me -> 2) jika punya kelas, fetch paralel siswa & status absensi -> 3) jika 'sudah', hitung rekap H/S/I/A dari /api/guru/absensi.
    function muat() {
        if (sedangMuat) { return; }
        sedangMuat = true;
        errorBox.hidden = true;
        [kartuKelas, kartuAbsen].forEach(function (k) { k.hidden = false; k.setAttribute('aria-busy', 'true'); });

        // Endpoint nyata backend: /api/guru/me, /siswa, /dasbor/absensi, /absensi (lihat KONTRAK_API.md bagian 4)
        S.api.get('/api/guru/me').then(function (me) {
            me = me || {};
            var kelas = me.kelas || null;
            // Jika guru belum punya kelas wali, lewati pemanggilan endpoint siswa dan absensi.
            if (!kelas) { return { me: me, siswa: null, status: null, rekap: null }; }
            return Promise.all([
                S.api.get('/api/guru/siswa'),
                S.api.get('/api/guru/dasbor/absensi')
            ]).then(function (r) {
                var status = r[1] || {};
                // Hanya ambil detail absensi per siswa bila absensi hari ini sudah diisi ('sudah').
                if (status.status !== 'sudah') { return { me: me, siswa: r[0], status: status, rekap: null }; }
                return S.api.get('/api/guru/absensi', { date: status.tanggal }).then(function (a) {
                    // Agregasi jumlah Hadir, Sakit, Izin, dan Alpa dari daftar item absensi.
                    var rk = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
                    ((a && a.items) || []).forEach(function (it) { if (it.status && rk[it.status] !== undefined) { rk[it.status]++; } });
                    return { me: me, siswa: r[0], status: status, rekap: rk };
                });
            });
        }).then(function (h) {
            var now = new Date();
            var guru = h.me.guru || {};
            var kelas = h.me.kelas || null;
            if (kelas && h.siswa) { kelas.jumlah_siswa = h.siswa.total; }

            var u = S.getUser() || {};
            renderSapaan(now, {
                nama_guru: guru.nama_guru || u.nama_guru || u.nama || '',
                sapaan: guru.sapaan || u.sapaan
            });
            S.layout.setProfil({
                nama: guru.nama_guru,
                peran: guru.jabatan || (kelas ? 'Wali Kelas ' + kelas.nama_kelas : 'Guru')
            });
            renderKelas(kelas, h.me.tahun_ajaran);
            var st = h.status || {};
            renderAbsensi(now, kelas,
                { sudah_absen: st.status === 'sudah', ringkasan: h.rekap },
                st.status === 'libur' ? { keterangan: '' } : null);
        }).catch(function (err) {
            tampilError(err && err.message ? err.message : 'Data belum bisa dimuat.');
        }).then(function () { sedangMuat = false; });
    }

    // Pasang tombol coba lagi jika terjadi galat jaringan, lalu jalankan render awal & muat data.
    errorBox.querySelector('[data-retry]').addEventListener('click', muat);

    tampilSapaanDariSesi();
    muat();
})();