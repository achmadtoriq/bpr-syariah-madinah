<?php $organizationImage = base_url('assets/struktur_bprs.png') . '?v=' . filemtime(FCPATH . 'assets/struktur_bprs.png'); ?>
<main class="w-full bg-slate-50 text-slate-900 font-sans min-h-screen" x-data="{ showImageModal: false }" @keydown.escape.window="showImageModal = false">
    <!-- 🏢 HERO BANNER SECTION (Soft Light Corporate Theme) -->
    <section class="relative bg-gradient-to-b from-blue-50/80 via-white to-slate-50 text-slate-900 pt-28 pb-12 md:pt-36 md:pb-16 border-b border-slate-200 overflow-hidden">
        <!-- Soft Background Decorative Orbs -->
        <div class="absolute top-0 right-1/4 w-[400px] h-[400px] bg-blue-200/30 blur-[120px] rounded-full pointer-events-none"></div>

        <div class="container mx-auto max-w-7xl px-5 md:px-8 relative z-10">
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-4">
                <a href="<?= base_url() ?>" class="hover:text-blue-700 transition">Home</a>
                <span>/</span>
                <span>Tentang Kami</span>
                <span>/</span>
                <span class="text-blue-700 font-semibold">Struktur Organisasi</span>
            </nav>

            <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-6">
                <div class="max-w-3xl space-y-3">
                    <span class="inline-block rounded-full bg-blue-100 border border-blue-200 px-4 py-1.5 text-xs font-bold text-blue-800 uppercase tracking-widest">
                        <i class="fa-solid fa-sitemap mr-1 text-blue-600"></i> Tata Kelola Perbankan Syariah
                    </span>
                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-slate-900">Bagan Struktur Organisasi</h1>
                    <p class="text-slate-600 text-sm sm:text-base leading-relaxed">
                        Struktur organisasi BPRS Madinah beserta hubungan komando dan koordinasi antarbagian.
                    </p>
                </div>

                <!-- View Toggle Buttons -->
                <div class="inline-flex rounded-2xl bg-white p-1.5 border border-slate-200 shadow-sm shrink-0">
                    <button @click="showImageModal = true" class="px-4 py-2 text-xs font-bold text-blue-700 hover:text-blue-900 transition-all flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-image"></i> Lihat Bagan Asli
                    </button>
                </div>
            </div>
        </div>
    </section>

    <link rel="stylesheet" href="<?= base_url('assets/css/organization.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/organization.css') ?>">
    <section class="py-12 md:py-16" aria-label="Bagan struktur organisasi">
        <div class="container mx-auto max-w-7xl px-4 sm:px-6 md:px-8">
            <div class="org-panel" data-organization-panel>
                <div class="org-toolbar">
                    <div><span class="org-eyebrow">STRUKTUR ORGANISASI</span><h2>Sinergi dalam tata kelola.</h2></div>
                    <div class="org-tools">
                        <div class="org-legend"><span><b></b>Garis komando</span><span><b class="org-dashed"></b>Garis koordinasi</span></div>
                        <button type="button" class="org-fullscreen-button" data-org-expand aria-haspopup="dialog"><i class="fa-solid fa-expand" aria-hidden="true"></i> Layar penuh</button>
                        <button type="button" class="org-close-button" data-org-close><i class="fa-solid fa-compress" aria-hidden="true"></i> Tutup layar penuh</button>
                    </div>
                </div>
                <div class="org-scroll" tabindex="0" role="region" aria-label="Bagan organisasi, otomatis menyesuaikan layar">
                    <div class="org-chart">
                        <svg viewBox="0 0 1240 1080" width="1240" height="1080" aria-hidden="true" class="org-connectors">
<path d="M610 84V108H190V135 M610 108H1030V135 M610 108V135" class="org-line"/>
<path d="M610 201V235" class="org-line"/>
<path d="M490 168H400V340H80V365 M400 340H275V365" class="org-line"/>
<path d="M750 275H860V345H1180V365 M860 345H640V365 M1010 345V365" class="org-line"/>
<path d="M190 201V325H80V365 M190 325H1010V365 M1030 201V325H1010 M610 315V325" class="org-line org-coordination"/>
<path d="M275 430V458H165V693 M165 517H190 M165 605H190 M165 693H190" class="org-line"/>
<path d="M640 430V457H450V781 M640 457H845V781 M450 517H470 M450 605H470 M450 693H470 M450 781H470 M845 517H825 M845 605H825 M845 693H825 M845 781H825 M640 457V855" class="org-line"/>
<path d="M1010 430V457H915V781 M915 517H935 M915 605H935 M915 693H935 M915 781H935" class="org-line"/>
<path d="M640 919V952H460V980 M640 952V980 M640 952H820V980" class="org-line"/>
                        </svg>
<div class="org-node org-navy" style="left:520px;top:20px;width:180px;min-height:64px"><i class="fa-solid fa-landmark" aria-hidden="true"></i><span>RUPS</span></div>
<div class="org-node org-oversight" style="left:75px;top:135px;width:230px;min-height:66px"><i class="fa-solid fa-user-tie" aria-hidden="true"></i><span>Dewan Komisaris</span></div>
<div class="org-node org-navy" style="left:490px;top:135px;width:240px;min-height:66px"><i class="fa-solid fa-user-tie" aria-hidden="true"></i><span>Direktur Utama</span></div>
<div class="org-node org-oversight" style="left:915px;top:135px;width:230px;min-height:66px"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>Dewan Pengawas Syariah</span></div>
<div class="org-node org-navy" style="left:470px;top:235px;width:280px;min-height:80px"><i class="fa-solid fa-building-columns" aria-hidden="true"></i><span>Direktur Operasional<small>Membawahkan Fungsi Kepatuhan</small></span></div>
<div class="org-node org-oversight org-small" style="left:20px;top:365px;width:120px;min-height:65px"><i class="fa-solid fa-clipboard-check" aria-hidden="true"></i><span>Audit Intern</span></div>
<div class="org-node org-blue" style="left:175px;top:365px;width:200px;min-height:65px"><i class="fa-solid fa-chart-line" aria-hidden="true"></i><span>Kepala Bagian Marketing</span></div>
<div class="org-node org-teal" style="left:520px;top:365px;width:240px;min-height:65px"><i class="fa-solid fa-gears" aria-hidden="true"></i><span>Kepala Bagian Operasional</span></div>
<div class="org-node org-amber" style="left:900px;top:365px;width:220px;min-height:65px"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>Kepala Bagian Kepatuhan &amp; Manrisk</span></div>
<div class="org-node org-oversight org-small" style="left:1140px;top:365px;width:80px;min-height:65px"><i class="fa-solid fa-users" aria-hidden="true"></i><span>SDM</span></div>
<div class="org-node org-blue org-small" style="left:190px;top:485px;width:185px;min-height:64px"><span>Account Officer / AO</span></div>
<div class="org-node org-blue org-small" style="left:190px;top:573px;width:185px;min-height:64px"><span>Funding Officer / FO</span></div>
<div class="org-node org-blue org-small" style="left:190px;top:661px;width:185px;min-height:64px"><span>AO Remedial</span></div>
<div class="org-node org-teal org-small" style="left:470px;top:485px;width:160px;min-height:64px"><span>CS, Admin Tabungan dan Deposito</span></div>
<div class="org-node org-teal org-small" style="left:470px;top:573px;width:160px;min-height:64px"><span>Legal dan Appraiser</span></div>
<div class="org-node org-teal org-small" style="left:470px;top:661px;width:160px;min-height:64px"><span>Teller</span></div>
<div class="org-node org-teal org-small" style="left:470px;top:749px;width:160px;min-height:64px"><span>Adm PBY</span></div>
<div class="org-node org-teal org-small" style="left:665px;top:485px;width:160px;min-height:64px"><span>Umum dan Kesekretariatan</span></div>
<div class="org-node org-teal org-small" style="left:665px;top:573px;width:160px;min-height:64px"><span>IT</span></div>
<div class="org-node org-teal org-small" style="left:665px;top:661px;width:160px;min-height:64px"><span>Satpam</span></div>
<div class="org-node org-teal org-small" style="left:665px;top:749px;width:160px;min-height:64px"><span>Akuntansi</span></div>
<div class="org-node org-amber org-small" style="left:935px;top:485px;width:185px;min-height:64px"><span>Unit Integritas Laporan Keuangan</span></div>
<div class="org-node org-amber org-small" style="left:935px;top:573px;width:185px;min-height:64px"><span>Unit APU PPT dan PPPSPM</span></div>
<div class="org-node org-amber org-small" style="left:935px;top:661px;width:185px;min-height:64px"><span>Unit SAF dan Whistleblowing</span></div>
<div class="org-node org-amber org-small" style="left:935px;top:749px;width:185px;min-height:64px"><span>Unit Aksi Keuangan Berkelanjutan</span></div>
<div class="org-node org-teal" style="left:540px;top:855px;width:200px;min-height:64px"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>Koordinator PP</span></div>
<div class="org-node org-teal org-small" style="left:380px;top:980px;width:160px;min-height:64px"><span>PP MAN Lamongan</span></div>
<div class="org-node org-teal org-small" style="left:560px;top:980px;width:160px;min-height:64px"><span>PP SMPN 1 Lamongan</span></div>
<div class="org-node org-teal org-small" style="left:740px;top:980px;width:160px;min-height:64px"><span>PP SD Muhammadiyah</span></div>
                    </div>
                </div>
                <div class="org-panel-footer"><span><i class="fa-solid fa-sitemap" aria-hidden="true"></i> BPRS Madinah</span><button type="button" @click="showImageModal = true"><i class="fa-solid fa-image" aria-hidden="true"></i> Lihat bagan asli <span aria-hidden="true">↗</span></button></div>
            </div>
        </div>
    </section>

    <dialog class="org-fullscreen-dialog" data-org-dialog aria-label="Struktur organisasi layar penuh"></dialog>
    <script src="<?= base_url('assets/js/organization.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/organization.js') ?>" defer></script>

    <!-- 🖼️ MODAL IMAGE DIAGRAM (ORIGINAL IMAGE FALLBACK) -->
    <div x-show="showImageModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-md" style="display: none;">
        <div @click.away="showImageModal = false" class="relative max-w-5xl w-full bg-white rounded-3xl p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center border-b border-slate-200 pb-3">
                <h2 class="font-extrabold text-slate-900 text-base">Struktur Organisasi BPRS Madinah</h2>
                <button aria-label="Tutup dialog" @click="showImageModal = false" class="text-slate-600 hover:text-slate-700 text-2xl font-bold p-1">&times;</button>
            </div>
            <div class="rounded-2xl overflow-hidden bg-slate-100 border border-slate-200 p-2">
                <img src="<?= esc($organizationImage, 'attr') ?>" alt="Bagan struktur organisasi BPRS Madinah" class="w-full h-auto rounded-xl mx-auto border border-slate-200">
            </div>
            <div class="flex justify-end">
                <button @click="showImageModal = false" class="px-5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- 🔗 QUICK NAVIGATION FOOTER BANNER -->
    <section class="py-12 bg-slate-100 border-t border-slate-200">
        <div class="container mx-auto max-w-7xl px-5 md:px-8 text-center space-y-6">
            <h2 class="text-xl font-bold text-slate-900">Tautan Seputar Perusahaan</h2>
            <div class="flex flex-wrap justify-center items-center gap-4">
                <a href="<?= base_url('/profil') ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-800 hover:border-blue-600 hover:text-blue-700 shadow-sm transition">
                    <i class="fa-solid fa-building text-blue-600"></i> Profil & Sejarah BPRS
                </a>
                <a href="<?= base_url('/managemen') ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-800 hover:border-blue-600 hover:text-blue-700 shadow-sm transition">
                    <i class="fa-solid fa-users text-blue-600"></i> Manajemen & Direksi
                </a>
                <a href="<?= base_url('/keuangan') ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-800 hover:border-blue-600 hover:text-blue-700 shadow-sm transition">
                    <i class="fa-solid fa-file-invoice-dollar text-emerald-600"></i> Laporan Keuangan & GCG
                </a>
                <a href="<?= base_url('/awards') ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-800 hover:border-blue-600 hover:text-blue-700 shadow-sm transition">
                    <i class="fa-solid fa-trophy text-amber-500"></i> Penghargaan Infobank
                </a>
            </div>
        </div>
    </section>
</main>