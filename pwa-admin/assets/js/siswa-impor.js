/* SI-KESA PWA Admin | Impor Data Siswa dari Excel + Pilihan Penempatan Kelas Langsung.
 * Berkas dibaca di browser (SheetJS), divalidasi, lalu dikirim ke POST /api/admin/siswa/impor (maks 500 baris per kirim). */
(function () {
  'use strict';
  var Api = window.SikesaApi;
  var $ = function (id) { return document.getElementById(id); };
  var dlg = $('dlg-impor');
  if (!Api || !dlg) return;

  var rows = [];       // { no, nisn, nama, wali, hp, kelasExcel, absenExcel, galatBase, galat }
  var kelasList = [];  // kelas pada tahun ajaran aktif: [{ id, nama, tingkat, jumlah }]
  var kelasByKey = {}; // normKelas(nama) -> obj
  var taAktif = null;
  var sibuk = false;

  function esc(t) {
    return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function pesan(t) { var m = $('im-msg'); m.hidden = !t; m.textContent = t || ''; }
  function toast(t, jenis) { if (window.SikesaUI) window.SikesaUI.toast(t, jenis); }
  function perluLib() {
    if (window.XLSX) return true;
    pesan('Pustaka Excel belum termuat (perlu internet saat pertama kali). Muat ulang halaman lalu coba lagi.');
    return false;
  }
  function toList(res) {
    if (Array.isArray(res)) return res;
    var d = res && res.data;
    if (Array.isArray(d)) return d;
    if (d && Array.isArray(d.items)) return d.items;
    return [];
  }
  function normKelasKey(s) {
    return String(s || '').toLowerCase().trim().replace(/^kelas\s*/i, '').replace(/\s+/g, '');
  }
  function isAktif(v) {
    return v === true || v === 1 || String(v).toLowerCase() === '1' || String(v).toLowerCase() === 'true' || String(v).toLowerCase() === 'aktif';
  }

  function muatKelasAktif() {
    var sel = $('im-kelas');
    var lbl = $('im-ta-label');
    sel.disabled = true;
    sel.innerHTML = '<option value="">Memuat daftar kelas...</option>';
    return Api.get('/api/admin/tahun-ajaran', { per_page: 100 }).then(function (res) {
      var list = toList(res);
      taAktif = list.find(function (t) { return t && isAktif(t.status_aktif !== undefined ? t.status_aktif : t.status); }) || null;
      if (!taAktif) {
        kelasList = []; kelasByKey = {};
        sel.innerHTML = '<option value="">-- Belum ada Tahun Ajaran Aktif (Status Baru) --</option>';
        sel.disabled = true;
        if (lbl) lbl.textContent = '(belum ada TA aktif)';
        return;
      }
      var idTA = taAktif.id_tahun_ajaran || taAktif.id;
      var namaTA = taAktif.nama_tahun || '';
      if (lbl) lbl.textContent = '(opsional · TA ' + namaTA + ')';
      return Api.get('/api/admin/kelas', { id_tahun_ajaran: idTA, per_page: 200 }).then(function (resK) {
        kelasList = toList(resK).map(function (k) {
          return {
            id: String(k.id_kelas || k.id),
            nama: String(k.nama_kelas || k.nama || '').trim(),
            tingkat: Number(k.tingkat_kelas || k.tingkat || 0),
            jumlah: Number(k.jumlah_siswa || 0)
          };
        }).sort(function (a, b) {
          return (a.tingkat - b.tingkat) || a.nama.localeCompare(b.nama, 'id', { numeric: true });
        });
        kelasByKey = {};
        kelasList.forEach(function (k) { kelasByKey[normKelasKey(k.nama)] = k; });
        var h = '<option value="">-- Jangan tempatkan dulu (Status Baru) --</option>';
        kelasList.forEach(function (k) {
          h += '<option value="' + esc(k.id) + '">Kelas ' + esc(k.nama) + ' (' + k.jumlah + ' siswa saat ini)</option>';
        });
        sel.innerHTML = h;
        sel.disabled = !kelasList.length;
        if (!kelasList.length) {
          sel.innerHTML = '<option value="">-- Belum ada kelas pada TA ' + esc(namaTA) + ' --</option>';
        }
        if (rows.length) { validasiUlangKelas(); tampil(); }
      });
    }).catch(function () {
      kelasList = []; kelasByKey = {};
      sel.innerHTML = '<option value="">-- Jangan tempatkan dulu (Status Baru) --</option>';
      sel.disabled = false;
    });
  }

  function reset() {
    rows = [];
    $('im-file').value = '';
    $('im-kelas').value = '';
    $('im-auto-absen').checked = true;
    pesan('');
    $('im-preview').hidden = true;
    $('im-body').innerHTML = '';
    $('im-kirim').disabled = true;
    $('im-kirim').textContent = 'Impor';
  }

  /* ---------- contoh tabel ---------- */
  function unduhTemplate() {
    if (!perluLib()) return;
    var data = [
      ['NISN', 'Nama Siswa', 'Nama Wali', 'No. HP Wali', 'Kelas', 'No. Absen'],
      ['0123456789', 'Aditya Pratama', 'Budi Santoso', '081234567890', '', ''],
      ['0123456790', 'Siti Nurhaliza', 'Ahmad Fauzi', '081298765432', '', ''],
      ['0123456791', 'Rafi Maulana', '', '', '', '']
    ];
    var ws = XLSX.utils.aoa_to_sheet(data);
    // NISN dan No. HP harus teks agar angka 0 di depan tidak hilang
    ['A2', 'A3', 'A4', 'D2', 'D3'].forEach(function (a) { if (ws[a]) { ws[a].t = 's'; ws[a].z = '@'; } });
    ws['!cols'] = [{ wch: 14 }, { wch: 28 }, { wch: 24 }, { wch: 16 }, { wch: 12 }, { wch: 12 }];
    var info = XLSX.utils.aoa_to_sheet([
      ['PETUNJUK IMPOR DATA SISWA'], [''],
      ['1. Isi sheet "Data Siswa". Baris pertama (judul kolom) jangan diubah.'],
      ['2. NISN wajib 10 digit angka dan unik (tidak boleh sama dengan siswa yang sudah ada).'],
      ['3. Nama Siswa wajib diisi (maksimal 100 karakter).'],
      ['4. Nama Wali dan No. HP Wali boleh dikosongkan. No. HP hanya angka, 8–15 digit.'],
      ['5. Kolom Kelas (opsional): kosongkan jika ingin memakai pilihan "Langsung Tempatkan ke Kelas" di modal impor.'],
      ['   Jika satu file berisi banyak kelas sekaligus, isi kolom Kelas sesuai nama kelas aktif (mis. 1A, 1B, 2A).'],
      ['6. Kolom No. Absen (opsional): kosongkan agar nomor absen diisi otomatis oleh sistem.'],
      ['7. Hapus 3 baris contoh sebelum mengisi data sebenarnya. Maksimal 500 baris per berkas.'],
      ['8. Format kolom NISN dan No. HP sebaiknya Teks agar angka 0 di depan tidak hilang.']
    ]);
    info['!cols'] = [{ wch: 96 }];
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Data Siswa');
    XLSX.utils.book_append_sheet(wb, info, 'Petunjuk');
    XLSX.writeFile(wb, 'contoh-impor-siswa.xlsx');
  }

  /* ---------- baca + validasi ---------- */
  var ALIAS = {
    nisn: ['nisn', 'nisn resmi', 'nomor induk siswa nasional'],
    nama: ['nama siswa', 'nama', 'nama lengkap'],
    wali: ['nama wali', 'wali', 'nama orang tua'],
    hp: ['no. hp wali', 'no hp wali', 'no hp', 'nomor hp wali', 'hp wali', 'telepon wali'],
    kelas: ['kelas', 'kelas (opsional)', 'nama kelas', 'rombel'],
    absen: ['no. absen', 'no absen', 'nomor absen', 'no. absen (opsional)', 'absen']
  };
  function norm(h) { return String(h || '').toLowerCase().replace(/\s+/g, ' ').trim(); }

  function proses(aoa) {
    var h = -1, idx = {};
    for (var i = 0; i < Math.min(aoa.length, 10); i++) {
      var tmp = {};
      aoa[i].forEach(function (c, j) {
        var n = norm(c);
        Object.keys(ALIAS).forEach(function (k) { if (ALIAS[k].indexOf(n) > -1) tmp[k] = j; });
      });
      if (tmp.nisn !== undefined && tmp.nama !== undefined) { h = i; idx = tmp; break; }
    }
    if (h < 0) throw new Error('Judul kolom tidak ditemukan. Gunakan judul "NISN" dan "Nama Siswa" pada baris pertama (unduh contoh tabel).');
    var out = [], lihat = {};
    for (var r = h + 1; r < aoa.length; r++) {
      var b = aoa[r];
      var nisn = String(b[idx.nisn] == null ? '' : b[idx.nisn]).replace(/\s+/g, '');
      var nama = String(b[idx.nama] == null ? '' : b[idx.nama]).trim();
      var wali = idx.wali === undefined ? '' : String(b[idx.wali] == null ? '' : b[idx.wali]).trim();
      var hp = idx.hp === undefined ? '' : String(b[idx.hp] == null ? '' : b[idx.hp]).replace(/[\s-]+/g, '');
      var kelasExcel = idx.kelas === undefined ? '' : String(b[idx.kelas] == null ? '' : b[idx.kelas]).trim();
      var absenExcel = idx.absen === undefined ? '' : String(b[idx.absen] == null ? '' : b[idx.absen]).trim();
      if (!nisn && !nama && !wali && !hp && !kelasExcel && !absenExcel) continue;
      if (/^\d{1,9}$/.test(nisn)) nisn = ('0000000000' + nisn).slice(-10);
      var g = [];
      if (!/^\d{10}$/.test(nisn)) g.push('NISN harus 10 digit angka');
      if (!nama) g.push('Nama kosong'); else if (nama.length > 100) g.push('Nama > 100 karakter');
      if (hp && !/^\d{8,15}$/.test(hp)) g.push('No. HP tidak valid');
      if (absenExcel && (!/^\d+$/.test(absenExcel) || Number(absenExcel) < 1 || Number(absenExcel) > 255)) g.push('No. Absen harus 1–255');
      if (nisn && lihat[nisn]) g.push('NISN ganda dengan baris ' + lihat[nisn]); else if (nisn) lihat[nisn] = r + 1;
      out.push({
        no: r + 1,
        nisn: nisn,
        nama: nama,
        wali: wali,
        hp: hp,
        kelasExcel: kelasExcel,
        absenExcel: absenExcel,
        galatBase: g.join('; '),
        galat: g.join('; '),
        kelasTarget: null
      });
    }
    return out;
  }

  function kelasDefaultTerpilih() {
    var val = $('im-kelas').value;
    if (!val) return null;
    for (var i = 0; i < kelasList.length; i++) if (kelasList[i].id === val) return kelasList[i];
    return null;
  }

  function validasiUlangKelas() {
    var defKelas = kelasDefaultTerpilih();
    var absenSeen = {}; // idKelas + ':' + nomor -> baris
    rows.forEach(function (r) {
      var err = r.galatBase ? [r.galatBase] : [];
      var target = defKelas;
      if (r.kelasExcel) {
        var cocok = kelasByKey[normKelasKey(r.kelasExcel)] || null;
        if (!cocok) {
          err.push('Kelas "' + r.kelasExcel + '" tidak ditemukan di TA aktif');
          target = null;
        } else {
          target = cocok;
        }
      }
      r.kelasTarget = target;
      if (target && r.absenExcel && /^\d+$/.test(r.absenExcel)) {
        var key = target.id + ':' + Number(r.absenExcel);
        if (absenSeen[key]) err.push('No. Absen ' + r.absenExcel + ' ganda di Kelas ' + target.nama + ' (baris ' + absenSeen[key] + ')');
        else absenSeen[key] = r.no;
      }
      r.galat = err.join('; ');
    });
  }

  function tampil() {
    var okRows = rows.filter(function (r) { return !r.galat; });
    var ok = okRows.length;
    var bad = rows.length - ok;
    var akanDitempatkan = okRows.filter(function (r) { return !!r.kelasTarget; }).length;
    var defKelas = kelasDefaultTerpilih();

    $('im-ringkas').textContent = rows.length + ' baris terbaca: ' + ok + ' siap diimpor' +
      (akanDitempatkan ? ' (' + akanDitempatkan + ' langsung ditempatkan ke kelas)' : '') +
      (bad ? ', ' + bad + ' bermasalah (dilewati)' : '') + '.';

    $('im-body').innerHTML = rows.slice(0, 200).map(function (r) {
      var kelasCell = '<span style="color:var(--muted)">— (Baru)</span>';
      if (r.kelasTarget) {
        kelasCell = '<span class="badge badge--aktif">Kelas ' + esc(r.kelasTarget.nama) + '</span>' +
          (r.absenExcel ? ' <small style="color:var(--muted)">#' + esc(r.absenExcel) + '</small>' : '');
      } else if (r.kelasExcel) {
        kelasCell = '<span style="color:#a32d20">' + esc(r.kelasExcel) + '</span>';
      }
      return '<tr' + (r.galat ? ' style="background:#fdecea"' : '') + '>' +
        '<td>' + r.no + '</td>' +
        '<td>' + esc(r.nisn) + '</td>' +
        '<td>' + esc(r.nama) + '</td>' +
        '<td>' + esc(r.wali) + '</td>' +
        '<td>' + esc(r.hp) + '</td>' +
        '<td>' + kelasCell + '</td>' +
        '<td style="color:' + (r.galat ? '#a32d20' : '#2e6f2d') + '">' + esc(r.galat || 'OK') + '</td>' +
      '</tr>';
    }).join('') + (rows.length > 200 ? '<tr><td colspan="7">... dan ' + (rows.length - 200) + ' baris lainnya</td></tr>' : '');

    $('im-preview').hidden = false;
    $('im-kirim').disabled = !ok;
    if (!ok) {
      $('im-kirim').textContent = 'Impor';
    } else if (akanDitempatkan === ok && defKelas && !okRows.some(function (r) { return !!r.kelasExcel; })) {
      $('im-kirim').textContent = 'Impor & Tempatkan ' + ok + ' Siswa ke Kelas ' + defKelas.nama;
    } else if (akanDitempatkan > 0) {
      $('im-kirim').textContent = 'Impor & Tempatkan ' + ok + ' Siswa';
    } else {
      $('im-kirim').textContent = 'Impor ' + ok + ' Siswa';
    }
  }

  $('im-kelas').addEventListener('change', function () {
    if (!rows.length) return;
    validasiUlangKelas();
    tampil();
  });

  $('im-file').addEventListener('change', function (e) {
    pesan(''); $('im-preview').hidden = true; $('im-kirim').disabled = true; rows = [];
    var f = e.target.files && e.target.files[0];
    if (!f || !perluLib()) return;
    var fr = new FileReader();
    fr.onload = function () {
      try {
        var wb = XLSX.read(fr.result, { type: 'array' });
        var ws = wb.Sheets[wb.SheetNames[0]];
        var aoa = XLSX.utils.sheet_to_json(ws, { header: 1, raw: false, defval: '' });
        rows = proses(aoa);
        if (!rows.length) { pesan('Tidak ada baris data pada berkas.'); return; }
        validasiUlangKelas();
        if (rows.filter(function (r) { return !r.galat; }).length > 500) {
          pesan('Maksimal 500 baris valid per berkas. Pecah berkas menjadi beberapa bagian.');
          rows = [];
          return;
        }
        tampil();
      } catch (err) { pesan(err.message || 'Berkas tidak dapat dibaca. Pastikan berformat .xlsx.'); }
    };
    fr.onerror = function () { pesan('Berkas tidak dapat dibaca.'); };
    fr.readAsArrayBuffer(f);
  });

  /* ---------- kirim ---------- */
  $('im-kirim').addEventListener('click', function () {
    if (sibuk) return;
    var valid = rows.filter(function (r) { return !r.galat; });
    if (!valid.length) return;
    sibuk = true;
    $('im-kirim').disabled = true;
    $('im-kirim').textContent = 'Mengimpor...';
    pesan('');

    var payloadRows = valid.map(function (r) {
      var item = {
        nisn_resmi: r.nisn,
        nama_siswa: r.nama,
        nama_wali: r.wali,
        no_hp_wali: r.hp
      };
      if (r.kelasExcel) item.kelas = r.kelasExcel;
      if (r.absenExcel) item.nomor_absen = Number(r.absenExcel);
      return item;
    });

    var body = {
      rows: payloadRows,
      otomatis_absen: $('im-auto-absen').checked
    };
    var idKelasDef = $('im-kelas').value;
    if (idKelasDef) body.id_kelas = Number(idKelasDef);

    Api.post('/api/admin/siswa/impor', body).then(function (res) {
      var d = (res && res.data) || {};
      (d.hasil || []).forEach(function (h) {
        var r = valid[h.baris - 1];
        if (!r) return;
        if (h.status === 'gagal') {
          r.galat = h.pesan;
          r.galatBase = h.pesan;
        } else {
          r.galat = '';
        }
        r.selesai = h.status;
      });
      var gagal = (d.hasil || []).filter(function (h) { return h.status === 'gagal'; }).length;
      var ditempatkan = Number(d.ditempatkan || 0);
      var msg = d.berhasil + ' siswa berhasil diimpor' +
        (ditempatkan ? ' (' + ditempatkan + ' langsung ditempatkan ke kelas)' : '') +
        (gagal ? ', ' + gagal + ' gagal.' : '.');
      toast(msg, gagal && !d.berhasil ? 'error' : undefined);
      document.dispatchEvent(new CustomEvent('sikesa:siswa-diimpor'));
      if (gagal) {
        rows = rows.filter(function (r) { return r.galat; });
        tampil();
        pesan(gagal + ' baris gagal diimpor (lihat keterangan). Perbaiki pada berkas lalu impor ulang baris tersebut.');
        $('im-kirim').disabled = true;
      } else {
        dlg.close();
        reset();
      }
    }, function (err) {
      if (err && err.status === 401) return;
      pesan((err && err.message) || 'Impor gagal. Coba lagi.');
      tampil();
    }).then(function () { sibuk = false; });
  });

  $('im-template').addEventListener('click', unduhTemplate);
  $('im-tutup').addEventListener('click', function () { if (!sibuk) { dlg.close(); reset(); } });
  dlg.addEventListener('cancel', function (e) { if (sibuk) e.preventDefault(); });

  window.SikesaImporSiswa = {
    buka: function () {
      reset();
      muatKelasAktif();
      if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
    }
  };
})();
