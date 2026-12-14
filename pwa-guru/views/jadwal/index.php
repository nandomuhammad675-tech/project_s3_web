<?php
$active_menu = 'jadwal';
$page_title = 'Jadwal';
$page_scripts = ['jadwal.js', 'page-jadwal.js'];
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
?>
<script>window.SIKESA_PAGE = { butuhPengajar: true };</script>

<div class="flex-1 flex flex-col h-full relative overflow-hidden bg-[#f7f6f0]">
    <?php require_once __DIR__ . '/../layouts/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto px-10 py-6 flex flex-col relative">
        <div class="shrink-0 mb-5">
            <h2 class="text-[26px] font-bold text-[#1f2937] mb-1 leading-tight" data-kelas-awalan="Jadwal Pelajaran Kelas">Jadwal Pelajaran</h2>
            <p id="jdSubJudul" class="text-[13px] text-gray-500">Jadwal pelajaran mingguan (diatur oleh Admin sekolah sesuai slot JP &amp; jam istirahat).</p>
        </div>

        <div class="flex items-center justify-between border-b border-gray-200 mb-5 shrink-0 flex-wrap gap-3">
            <div class="flex gap-8">
                <button type="button" id="tabGanjil" data-sem="ganjil" class="pb-2.5 text-[13px] font-semibold border-b-2">Ganjil</button>
                <button type="button" id="tabGenap" data-sem="genap" class="pb-2.5 text-[13px] font-semibold border-b-2">Genap</button>
            </div>
            <span class="text-xs text-gray-500 pb-2 flex items-center gap-1.5">
                <i class="ph ph-info text-[#455a2d]"></i> Jadwal bersifat hanya lihat (hubungi Admin bila ada perubahan jam/mapel).
            </span>
        </div>

        <div id="gridJadwal" class="pb-16" aria-live="polite">
            <div class="skel h-32"></div><div class="skel h-32"></div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
