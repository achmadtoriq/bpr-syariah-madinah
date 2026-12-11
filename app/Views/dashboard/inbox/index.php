<?php helper('dashboard'); ?>
<main x-data="inboxApp()" class="min-h-screen bg-slate-50 px-4 pb-12 pt-28 md:px-8 lg:pt-24">
    <div class="mx-auto max-w-7xl">
        <!-- Header -->
        <div class="admin-page-heading flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-emerald-700">KOMUNIKASI NASABAH</p>
                <h1 class="mt-1 text-3xl font-bold text-slate-900">Email masuk</h1>
                <p class="mt-1 text-sm leading-6 text-slate-600">Sinkronkan email kantor, baca pesan, dan unduh berkas lampiran secara langsung.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <?php if ($attachmentCount > 0): ?>
                    <a href="<?= base_url('inbox/download-bulk') ?>" class="inline-flex items-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-800 shadow-xs transition hover:bg-emerald-100">
                        <span class="admin-icon text-emerald-600" aria-hidden="true"><?= dashboard_icon('file') ?></span>
                        Unduh Semua Lampiran (.ZIP)
                    </a>
                <?php endif; ?>

                <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-xs" title="Sistem melakukan sinkronisasi email secara otomatis di background">
                    <span class="relative flex size-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                    </span>
                    <span x-text="isSyncing ? 'Menyingkronkan...' : 'Sync Otomatis (' + timerSeconds + 's)'"></span>
                </span>

                <a href="<?= base_url('/dashboard') ?>" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 transition hover:border-emerald-500 hover:text-emerald-700 shadow-sm">
                    <span class="admin-icon text-xs" aria-hidden="true"><?= dashboard_icon('back') ?></span>
                    Dashboard
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php if (session()->getFlashdata('success')): ?>
            <div class="mt-4 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800 flex items-center gap-3">
                <span class="admin-icon text-emerald-600 text-base" aria-hidden="true"><?= dashboard_icon('check') ?></span>
                <span><?= session()->getFlashdata('success') ?></span>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="mt-4 rounded-lg bg-red-50 p-4 border border-red-200 text-sm text-red-800 flex items-center gap-3">
                <span class="admin-icon text-red-600 text-base" aria-hidden="true"><?= dashboard_icon('alert') ?></span>
                <span><?= session()->getFlashdata('error') ?></span>
            </div>
        <?php endif; ?>

        <!-- Stat Cards -->
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Inbox</p>
                        <p class="mt-1 text-2xl font-bold text-slate-900"><?= number_format($totalInbox) ?></p>
                    </div>
                    <div class="flex size-12 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                        <span class="admin-icon text-xl" aria-hidden="true"><?= dashboard_icon('mail') ?></span>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Belum Dibaca</p>
                        <p class="mt-1 text-2xl font-bold text-amber-600"><?= number_format($unreadCount) ?></p>
                    </div>
                    <div class="flex size-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <span class="admin-icon text-xl" aria-hidden="true"><?= dashboard_icon('mail') ?></span>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dengan Lampiran</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-600"><?= number_format($attachmentCount) ?></p>
                    </div>
                    <div class="flex size-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <span class="admin-icon text-xl" aria-hidden="true"><?= dashboard_icon('attachment') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Table Card -->
        <div class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <!-- Search & Bulk Action Toolbar -->
            <div class="border-b border-slate-200 p-4 bg-slate-50/50 flex flex-col gap-3">
                <!-- Search Form (Always Full Width) -->
                <form action="<?= base_url('inbox') ?>" method="get" @submit.prevent="searchInbox()" class="flex items-center gap-3 w-full">
                    <div class="relative flex-1">
                        <span class="admin-icon absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm" aria-hidden="true"><?= dashboard_icon('search') ?></span>
                        <label for="inbox-search" class="db-sr-only">Cari email</label>
                        <input id="inbox-search" x-ref="searchInput" type="search" name="q" x-model="searchTerm" @input="queueSearch()" aria-controls="inbox-results" aria-describedby="inbox-search-state" autocomplete="off" value="<?= esc($search ?? '') ?>" placeholder="Cari berdasarkan subjek, pengirim, atau kata kunci..." class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-10 pr-4 text-sm text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <noscript><button type="submit" class="admin-button admin-button-primary">Cari</button></noscript>
                    <button type="button" x-cloak x-show="searchTerm.length > 0" @click="resetSearch()" class="admin-button admin-button-secondary">Reset</button>
                </form>

                <p id="inbox-search-state" class="admin-search-state" :class="searchError ? 'is-error' : ''" role="status" aria-live="polite" x-text="searchError || (searching ? 'Mencari email…' : searchSummary)">Ketik untuk mencari email secara otomatis.</p>

                <!-- Bulk Selection Download Banner (Appears smoothly below search bar) -->
                <div x-show="selectedEmails.length > 0" x-transition class="flex items-center justify-between gap-3 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-2.5 text-sm text-emerald-900">
                    <div class="flex items-center gap-2 font-medium">
                        <span class="admin-icon text-emerald-600" aria-hidden="true"><?= dashboard_icon('check') ?></span>
                        <span>Terpilih <strong><span x-text="selectedEmails.length"></span> email</strong></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button @click="downloadBulkSelected()" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 transition">
                            <span class="admin-icon " aria-hidden="true"><?= dashboard_icon('file') ?></span>
                            Unduh Lampiran Terpilih (.ZIP)
                        </button>
                        <button @click="selectedEmails = []" class="text-xs font-semibold text-slate-500 hover:text-slate-800 px-2 py-1">
                            Batal
                        </button>
                    </div>
                </div>
            </div>

            <div x-ref="inboxResults" id="inbox-results" :aria-busy="searching.toString()" @click="handleSearchPagination($event)">
                <?= view('dashboard/inbox/partials/results', ['emails'=>$emails, 'pager'=>$pager, 'search'=>$search]) ?>
            </div>
        </div>
    </div>
</main>

<script src="/assets/js/inbox-search.js?v=<?= filemtime(FCPATH . 'assets/js/inbox-search.js') ?>"></script>
<script>
function inboxApp() {
    return {
        ...inboxLiveSearch(<?= json_encode((string) ($search ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= json_encode(base_url('inbox')) ?>),
        isSyncing: false,
        timerSeconds: 30,
        timerInterval: null,
        selectedEmails: [],
        allIds: <?= json_encode(array_column($emails ?? [], 'id')) ?>,

        init() {
            this.startCountdown();
        },

        destroy() {
            clearInterval(this.timerInterval);
            this.disposeSearch();
        },

        startCountdown() {
            this.timerSeconds = 30;
            if (this.timerInterval) clearInterval(this.timerInterval);

            this.timerInterval = setInterval(() => {
                if (this.isSyncing) return;

                if (this.timerSeconds > 1) {
                    this.timerSeconds--;
                } else {
                    this.timerSeconds = 30;
                    this.autoSync();
                }
            }, 1000);
        },

        autoSync() {
            if (this.isSyncing) return;
            this.isSyncing = true;
            fetch('<?= base_url('inbox/sync') ?>', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                this.isSyncing = false;
                if (data.status === 'success' && data.result && data.result.added > 0) {
                    this.searchInbox(window.location.href);
                }
            })
            .catch(() => {
                this.isSyncing = false;
            });
        },
        
        toggleSelectAll(e) {
            if (e.target.checked) {
                this.selectedEmails = [...this.allIds];
            } else {
                this.selectedEmails = [];
            }
        },

        downloadBulkSelected() {
            if (this.selectedEmails.length === 0) return;
            const ids = this.selectedEmails.join(',');
            window.location.href = '<?= base_url('inbox/download-bulk') ?>?ids=' + ids;
        },

        deleteEmail(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus email ini beserta file lampirannya?')) return;

            fetch('<?= base_url('inbox/delete/') ?>' + id, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.reload();
                } else {
                    alert('Gagal Hapus: ' + data.message);
                }
            });
        }
    }
}
</script>
