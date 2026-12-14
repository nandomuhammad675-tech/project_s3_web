/**
 * dashboard.js - Beranda PWA Guru (Wali Kelas & Guru Mapel + Jadwal Hari Ini).
 */
(function () {
    'use strict';

    var S = window.SIKESA;
    var U = S.ui;
    var TZ = 'Asia/Jakarta';
    var $ = function (id) { return document.getElementById(id); };
    var HARI_KEYS = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    function tanggalPanjang(d) {
        return new Intl.DateTimeFormat('id-ID', {
            timeZone: TZ, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        }).format(d);
    }
    function hariKeySekarang(d) {
        var idx = new Date(d.toLocaleString('en-US', { timeZone: TZ })).getDay();
        return HARI_KEYS[idx];
    }
    function jamSekarang(d) {
        return parseInt(new Intl.DateTimeFormat('en-GB', { timeZone: TZ, hour: '2-digit', hour12: false }).format(d), 10) % 24;
    }
    function salam(jam) {
        if (jam < 11) return 'Selamat pagi';
        if (jam < 15) return 'Selamat siang';
        if (jam < 18) return 'Selamat sore';
        return 'Selamat malam';
    }
    function namaPanggilan(nama) { return String(nama || '').trim().split(/\s+/)[0] || ''; }
    function cap(s) { s = String(s || ''); return s.charAt(0).toUpperCase() + s.slice(1); }

    function renderSapaan(d, guru) {
        var depan = namaPanggilan(guru.nama_guru);
        var sapaan = guru.sapaan || 'Bapak/Ibu';
        $('tanggalHariIni').textContent = tanggalPanjang(d);
        $('sapaan').textContent = salam(jamSekarang(d)) + (depan ? ', ' + sapaan + ' ' + depan : '');
    }

    function renderRingkasanPeran(me, jumlahSiswa) {
        var kartu = $('kartuKelas');
        kartu.setAttribute('aria-busy', 'false');
        var guru = me.guru || {};
        var tipe = guru.tipe_guru || 'guru_kelas';
        var ta = me.tahun_ajaran;
        var sem = ta ? (ta.semester_aktif || ta.semester || 'ganjil') : '';
        var meta = [];
        if (ta && ta.nama_tahun) meta.push('Tahun Ajaran ' + ta.nama_tahun);
        if (sem) meta.push('Semester ' + cap(sem) + ' (Berjalan)');

        if (tipe === 'guru_mapel') {
            var m = me.mapel || null;
            var ka = me.kelas_ajar || [];
            $('kelasLabel').textContent = 'MATA PELAJARAN YANG ANDA AMPU';
            $('kelasNama').textContent = m ? m.nama_mapel : 'Belum ada mata pelajaran';
            if (m && m.tingkat_berlaku && m.tingkat_berlaku.length) {
                meta.push('Kelas ' + m.tingkat_berlaku.join(', '));
            }
            $('kelasMeta').textContent = meta.join(' \u00b7 ') || 'Hubungi Admin untuk menetapkan mapel Anda.';
            $('kelasStat').hidden = !m;
            $('kelasStatIco').className = 'ph ph-chalkboard-teacher text-3xl text-[#455a2d]';
            $('jumlahSiswa').textContent = String(ka.length);
            $('kelasStatUnit').textContent = 'kelas diajar';
            $('dashNilaiSub').textContent = 'Input & rekap nilai kelas 1–6';
            $('dashJadwalSub').textContent = 'Jadwal mengajar di semua kelas';
            $('dashLaporanSub').textContent = 'Unduh rekap nilai mapel Anda';
            return;
        }

        if (tipe === 'kepala_sekolah' || tipe === 'staf') {
            $('kelasLabel').textContent = 'JABATAN';
            $('kelasNama').textContent = guru.jabatan || (tipe === 'kepala_sekolah' ? 'Kepala Sekolah' : 'Staf Sekolah');
            $('kelasMeta').textContent = meta.join(' \u00b7 ') || 'Akun non-wali kelas.';
            $('kelasStat').hidden = true;
            return;
        }

        // Wali Kelas
        var kelas = me.kelas || null;
        $('kelasLabel').textContent = 'KELAS YANG ANDA WALI';
        if (!kelas) {
            $('kelasNama').textContent = 'Belum ada kelas';
            $('kelasMeta').textContent = 'Anda belum menjadi wali kelas pada tahun ajaran ini.';
            $('kelasStat').hidden = true;
            return;
        }
        $('kelasStat').hidden = false;
        $('kelasNama').textContent = 'Kelas ' + (kelas.nama_kelas || '-');
        $('kelasMeta').textContent = meta.join(' \u00b7 ') || '\u00a0';
        $('jumlahSiswa').textContent = jumlahSiswa == null ? '-' : String(jumlahSiswa);
        $('kelasStatUnit').textContent = 'siswa aktif';
    }

    function setChip(teks, jenis) {
        var c = $('absenChip');
        c.textContent = teks;
        c.className = 'chip chip--' + jenis;
    }

    function renderAbsensi(d, me, absensi, libur) {
        var kartu = $('kartuAbsen');
        kartu.setAttribute('aria-busy', 'false');
        var tipe = (me.guru && me.guru.tipe_guru) || 'guru_kelas';
        if (tipe !== 'guru_kelas' || !me.kelas) { kartu.hidden = true; return; }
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
                    if (el) el.textContent = String(r[k] || 0);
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

    /* ---------- Poin 7: Render Jadwal Hari Ini di Beranda PWA Guru ---------- */
    function renderJadwalHariIni(d, me, dataJadwal) {
        var kartu = $('kartuJadwalHariIni');
        var isi = $('jadwalHariIsi');
        var tipe = (me.guru && me.guru.tipe_guru) || 'guru_kelas';
        var boleh = (tipe === 'guru_kelas' && me.kelas) || (tipe === 'guru_mapel' && me.mapel);
        if (!boleh) { kartu.hidden = true; return; }
        kartu.hidden = false;

        var hariKey = hariKeySekarang(d);
        $('jadwalHariJudul').textContent = (tipe === 'guru_mapel' ? 'Jadwal Mengajar ' : 'Jadwal Pelajaran ') + tanggalPanjang(d);

        if (hariKey === 'minggu') {
            isi.innerHTML = '<div class="rounded-xl bg-[#f7f6f0] p-4 text-sm text-gray-500 flex items-center gap-2"><i class="ph ph-sun text-lg text-[#eba048]"></i> Hari Minggu — Tidak ada jadwal pelajaran hari ini.</div>';
            return;
        }

        var items = (dataJadwal && dataJadwal.items) || [];
        var slots = (dataJadwal && dataJadwal.slots) || [];

        if (!items.length) {
            isi.innerHTML = '<div class="rounded-xl bg-[#f7f6f0] p-4 text-sm text-gray-500 flex items-center gap-2"><i class="ph ph-calendar-x text-lg text-gray-400"></i> Belum ada jadwal pelajaran untuk hari ini.</div>';
            return;
        }

        // Untuk Wali Kelas: tampilkan urut slot termasuk istirahat agar tampak utuh
        // Untuk Guru Mapel: tampilkan slot JP yang memang diajar hari ini beserta kelasnya
        var html = '';
        if (tipe === 'guru_kelas' && slots.length) {
            var bySlot = {}, byJam = {}, terpakai = {};
            items.forEach(function (j) {
                if (j.id_slot != null) bySlot[String(j.id_slot)] = j;
                byJam[String(j.jam_mulai || '').slice(0, 5)] = j;
            });
            var rows = [];
            var buatBaris = function (j, labelSlot, jm, js) {
                var isGm = j.jenis_pengampu === 'guru_mapel';
                return '<div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border ' + (isGm ? 'border-amber-200 bg-amber-50/40' : 'border-gray-100 bg-[#fafaf7]') + '">' +
                    '<div class="flex items-center gap-3 min-w-0">' +
                        '<div class="px-2.5 py-1.5 rounded-lg bg-[#455a2d] text-white text-center shrink-0 min-w-[78px]">' +
                            '<div class="text-[11px] font-bold leading-tight">' + U.esc(labelSlot || j.nama_slot || 'JP') + '</div>' +
                            '<div class="text-[10px] opacity-90">' + U.esc(String(jm || j.jam_mulai || '').slice(0, 5)) + '–' + U.esc(String(js || j.jam_selesai || '').slice(0, 5)) + '</div>' +
                        '</div>' +
                        '<div class="min-w-0">' +
                            '<div class="font-bold text-gray-800 text-sm truncate">' + U.esc(j.nama_mapel) + '</div>' +
                            '<div class="text-xs text-gray-500 truncate">' + (isGm ? 'Guru Mapel: ' + U.esc(j.nama_guru || '-') : 'Wali Kelas') + (j.keterangan ? ' · ' + U.esc(j.keterangan) : '') + '</div>' +
                        '</div>' +
                    '</div>' +
                    (isGm ? '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 text-amber-800 shrink-0">Guru Mapel</span>' : '') +
                    '</div>';
            };
            slots.forEach(function (s) {
                if (s.jenis === 'istirahat') {
                    rows.push('<div class="flex items-center justify-between px-4 py-2 rounded-xl bg-amber-50 border border-amber-100 text-xs font-semibold text-amber-800">' +
                        '<span>' + U.esc(s.nama_slot) + '</span><span>' + U.esc(String(s.jam_mulai || '').slice(0, 5)) + ' – ' + U.esc(String(s.jam_selesai || '').slice(0, 5)) + '</span></div>');
                    return;
                }
                var j = bySlot[String(s.id_slot)] || byJam[String(s.jam_mulai || '').slice(0, 5)];
                if (!j || terpakai[j.id_jadwal]) return;
                terpakai[j.id_jadwal] = true;
                rows.push(buatBaris(j, s.nama_slot, s.jam_mulai, s.jam_selesai));
            });
            items.forEach(function (j) {
                if (!terpakai[j.id_jadwal]) rows.push(buatBaris(j, j.nama_slot || 'JP', j.jam_mulai, j.jam_selesai));
            });
            html = rows.join('');
        } else {
            html = items.map(function (j) {
                var jp = j.nama_slot || (j.jam_mulai.slice(0, 5) + '–' + j.jam_selesai.slice(0, 5));
                return '<div class="flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-gray-100 bg-[#fafaf7]">' +
                    '<div class="flex items-center gap-3 min-w-0">' +
                        '<div class="px-2.5 py-1.5 rounded-lg bg-[#455a2d] text-white text-center shrink-0 min-w-[82px]">' +
                            '<div class="text-[11px] font-bold leading-tight">' + U.esc(jp) + '</div>' +
                            '<div class="text-[10px] opacity-90">' + U.esc(j.jam_mulai.slice(0, 5)) + '–' + U.esc(j.jam_selesai.slice(0, 5)) + '</div>' +
                        '</div>' +
                        '<div class="min-w-0">' +
                            '<div class="font-bold text-gray-800 text-sm truncate">Kelas ' + U.esc(j.nama_kelas) + ' — ' + U.esc(j.nama_mapel) + '</div>' +
                            (j.keterangan ? '<div class="text-xs text-gray-500 truncate">' + U.esc(j.keterangan) + '</div>' : '') +
                        '</div>' +
                    '</div>' +
                    '<span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#f1f5ea] text-[#455a2d] shrink-0">Kelas ' + U.esc(j.nama_kelas) + '</span>' +
                '</div>';
            }).join('');
        }
        isi.innerHTML = html || '<div class="rounded-xl bg-[#f7f6f0] p-4 text-sm text-gray-500">Tidak ada jadwal pelajaran hari ini.</div>';
    }

    function aturMenuCepat(tipe) {
        var sembunyi = [];
        if (tipe === 'guru_mapel') sembunyi = ['piket', 'disiplin'];
        else if (tipe === 'kepala_sekolah' || tipe === 'staf') sembunyi = ['nilai', 'jadwal', 'piket', 'disiplin', 'laporan'];
        document.querySelectorAll('[data-dash-menu]').forEach(function (a) {
            a.hidden = sembunyi.indexOf(a.getAttribute('data-dash-menu')) > -1;
        });
    }

    var errorBox = $('dashError'), kartuKelas = $('kartuKelas'), kartuAbsen = $('kartuAbsen');
    var sedangMuat = false;

    function muat() {
        if (sedangMuat) return;
        sedangMuat = true;
        errorBox.hidden = true;
        [kartuKelas, kartuAbsen].forEach(function (k) { k.hidden = false; k.setAttribute('aria-busy', 'true'); });

        var now = new Date();
        var hariKey = hariKeySekarang(now);

        S.api.get('/api/guru/me').then(function (me) {
            me = me || {};
            var guru = me.guru || {};
            var tipe = guru.tipe_guru || 'guru_kelas';
            var ta = me.tahun_ajaran || null;
            var sem = ta ? (ta.semester_aktif || ta.semester || 'ganjil') : 'ganjil';
            var jadwalReq = (hariKey !== 'minggu' && ((tipe === 'guru_kelas' && me.kelas) || (tipe === 'guru_mapel' && me.mapel)))
                ? S.api.get('/api/guru/jadwal', { semester: sem, hari: hariKey, per_page: 100 }).catch(function () { return { items: [], slots: [] }; })
                : Promise.resolve({ items: [], slots: [] });

            if (tipe === 'guru_kelas' && me.kelas) {
                return Promise.all([
                    S.api.get('/api/guru/siswa'),
                    S.api.get('/api/guru/dasbor/absensi'),
                    jadwalReq
                ]).then(function (r) {
                    var status = r[1] || {};
                    if (status.status !== 'sudah') return { me: me, siswa: r[0], status: status, rekap: null, jadwal: r[2] };
                    return S.api.get('/api/guru/absensi', { date: status.tanggal }).then(function (a) {
                        var rk = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
                        ((a && a.items) || []).forEach(function (it) { if (it.status && rk[it.status] !== undefined) rk[it.status]++; });
                        return { me: me, siswa: r[0], status: status, rekap: rk, jadwal: r[2] };
                    });
                });
            }
            return jadwalReq.then(function (jd) {
                return { me: me, siswa: null, status: null, rekap: null, jadwal: jd };
            });
        }).then(function (h) {
            var guru = h.me.guru || {};
            var tipe = guru.tipe_guru || 'guru_kelas';
            var u = S.getUser() || {};
            renderSapaan(now, { nama_guru: guru.nama_guru || u.nama_guru || u.nama || '', sapaan: guru.sapaan || u.sapaan });
            aturMenuCepat(tipe);
            renderRingkasanPeran(h.me, h.siswa ? h.siswa.total : null);
            var st = h.status || {};
            renderAbsensi(now, h.me,
                { sudah_absen: st.status === 'sudah', ringkasan: h.rekap },
                st.status === 'libur' ? { keterangan: '' } : null);
            renderJadwalHariIni(now, h.me, h.jadwal);
        }).catch(function (err) {
            errorBox.querySelector('[data-error-message]').textContent = (err && err.message) || 'Data belum bisa dimuat.';
            errorBox.hidden = false;
            kartuKelas.hidden = true;
            kartuAbsen.hidden = true;
            $('kartuJadwalHariIni').hidden = true;
        }).then(function () { sedangMuat = false; });
    }

    errorBox.querySelector('[data-retry]').addEventListener('click', muat);
    var u0 = S.getUser() || {};
    renderSapaan(new Date(), { nama_guru: u0.nama_guru || u0.nama || '' });
    muat();
})();
