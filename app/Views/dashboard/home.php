<?php
$icon = require APPPATH . 'Views/layouts/dashboard_icons.php';
$total = static fn (array $rows): int => array_sum(array_column($rows, 'total'));
$galleryTotal = $total($countImage ?? []);
$articleTotal = $total($countArtikel ?? []);
$documentTotal = $total($countDocs ?? []);
$managementTotal = $total($countManagement ?? []);
$statuses = array_column($complaintCounts ?? [], 'total', 'status');
$complaintTotal = $total($complaintCounts ?? []);
$newComplaints = (int) ($statuses['Diterima'] ?? 0);
$activeComplaints = $complaintTotal - (int) ($statuses['Selesai'] ?? 0) - (int) ($statuses['Ditutup'] ?? 0);
$closedComplaints = (int) ($statuses['Selesai'] ?? 0) + (int) ($statuses['Ditutup'] ?? 0);
$user = (string) (session()->get('user') ?? 'Admin');
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$dateLabel = $days[(int) $now->format('w')] . ', ' . $now->format('j') . ' ' . $months[(int) $now->format('n')] . ' ' . $now->format('Y');
$metrics = [
    ['Pengaduan masuk',$complaintTotal,'chat','blue','Total pengaduan tercatat'],
    ['Dalam penanganan',$activeComplaints,'clock','amber','Pengaduan yang masih terbuka'],
    ['Selesai & ditutup',$closedComplaints,'check','green','Pengaduan yang telah diakhiri'],
    ['Email belum dibaca',(int) $unreadEmails,'mail','purple','Di kotak masuk website'],
];
if (!session('can_manage_complaints')) $metrics = array_slice($metrics, 3);
$contents = [ ['Galeri',$galleryTotal,'Foto & dokumentasi','image','upload'], ['Artikel',$articleTotal,'Seluruh status publikasi','article','artikel-list'], ['Dokumen',$documentTotal,'Laporan & dokumen resmi','file','docs'], ['Manajemen',$managementTotal,'Data pengurus & pemegang saham','users','managemen-list'] ];
?>
    <main class="db-main" id="dashboard-content">
        <section class="db-page-heading"><div><p class="db-eyebrow">RINGKASAN WORKSPACE</p><h1>Dashboard</h1><p>Pantau layanan nasabah dan kelola website dalam satu tempat.</p></div><time datetime="<?= $now->format('Y-m-d') ?>"><?= $icon('calendar') ?><?= esc($dateLabel) ?></time></section>
        <section class="db-welcome"><div><span class="db-welcome-label"><i></i> BPRS MADINAH</span><h2>Selamat datang kembali, <?= esc($user) ?>.</h2><p>Informasi yang terjaga. Layanan yang lebih baik.<br>Mulai hari Anda dengan melihat hal yang perlu ditindaklanjuti.</p><?php if (session('can_manage_complaints')): ?><a href="<?= base_url('admin/pengaduan') ?>">Kelola pengaduan <?= $icon('arrow') ?></a><?php endif; ?></div><div class="db-welcome-art" aria-hidden="true"><div class="db-art-ring"></div><img src="/assets/icon_madinah.ico" width="64" height="64" alt=""><span>Hadir untuk melayani.</span></div></section>
        <section class="db-metrics" aria-label="Ringkasan layanan">
            <?php foreach ($metrics as [$label, $value, $symbol, $color, $caption]): ?>
            <div class="db-metric"><div class="db-metric-top"><span><?= esc($label) ?></span><span class="db-icon db-icon-<?= $color ?>"><?= $icon($symbol) ?></span></div><strong><?= number_format($value, 0, ',', '.') ?></strong><p><?= esc($caption) ?></p></div>
            <?php endforeach; ?>
        </section>
        <div class="db-columns">
            <?php if (session('can_manage_complaints')): ?>
            <section class="db-panel db-complaints"><div class="db-panel-heading"><div><h2>Pengaduan terbaru</h2><p>Lima pengaduan terakhir yang diterima.</p></div><a class="db-text-link" href="<?= base_url('admin/pengaduan') ?>">Lihat semua <?= $icon('arrow') ?></a></div>
                <?php if (empty($recentComplaints)): ?>
                <div class="db-empty"><span><?= $icon('chat') ?></span><h3>Belum ada pengaduan masuk</h3><p>Pengaduan nasabah akan tampil di sini setelah<br>formulir pada website dikirim.</p><a href="<?= base_url('pengaduan') ?>" class="db-outline-link">Lihat halaman pengaduan <?= $icon('external') ?></a></div>
                <?php else: ?>
                <div class="db-table-scroll" tabindex="0" role="region" aria-label="Daftar pengaduan terbaru"><table><thead><tr><th>Pengaduan</th><th>Status</th><th><span class="db-sr-only">Detail</span></th></tr></thead><tbody>
                    <?php foreach ($recentComplaints as $complaint): $state = in_array($complaint['status'], ['Selesai','Ditutup'], true) ? 'green' : ($complaint['status'] === 'Diterima' ? 'blue' : 'amber'); ?>
                    <tr><td><a class="db-ticket" href="<?= base_url('admin/pengaduan/' . (int) $complaint['id']) ?>"><?= esc($complaint['subject']) ?></a><span class="db-ticket-meta"><?= esc($complaint['ticket']) ?> · <?= esc($complaint['category']) ?></span></td><td><span class="db-badge db-badge-<?= $state ?>"><?= esc($complaint['status']) ?></span></td><td><a class="db-row-link" href="<?= base_url('admin/pengaduan/' . (int) $complaint['id']) ?>" aria-label="<?= esc('Detail ' . $complaint['ticket'], 'attr') ?>"><?= $icon('arrow') ?></a></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
                <?php endif; ?>
                <div class="db-panel-footer"><?= $icon('shield') ?><span>Informasi pengaduan hanya untuk petugas yang berwenang.</span></div>
            </section>
            <?php endif; ?>
            <section class="db-panel db-tasks"><div class="db-panel-heading"><div><h2>Perlu perhatian</h2><p>Prioritas untuk Anda hari ini.</p></div><span class="db-heading-dot"></span></div>
                <?php if (session('can_manage_complaints')): ?><a class="db-task" href="<?= base_url('admin/pengaduan?status=' . rawurlencode('Diterima')) ?>"><span class="db-icon db-icon-blue"><?= $icon('chat') ?></span><div><strong>Pengaduan baru</strong><p>Menunggu pemeriksaan awal</p></div><b><?= $newComplaints ?></b><?= $icon('arrow') ?></a>
                <?php endif; ?><a class="db-task" href="<?= base_url('inbox') ?>"><span class="db-icon db-icon-purple"><?= $icon('mail') ?></span><div><strong>Email belum dibaca</strong><p>Periksa pesan yang masuk</p></div><b><?= (int) $unreadEmails ?></b><?= $icon('arrow') ?></a>
                <div class="db-note"><span>CATATAN LAYANAN</span><p>Perbarui status dan tanggapan agar nasabah dapat mengikuti proses penanganan.</p></div>
            </section>
        </div>
        <section class="db-content-section"><div class="db-section-heading"><div><h2>Kelola konten website</h2><p>Informasi yang selalu relevan untuk nasabah.</p></div><a class="db-text-link" href="<?= base_url('artikel') ?>"><?= $icon('plus') ?> Tulis artikel</a></div><div class="db-content-grid">
            <?php foreach ($contents as [$label, $value, $caption, $symbol, $url]): ?>
            <a class="db-content-card" href="<?= base_url($url) ?>"><div class="db-content-card-top"><span class="db-content-icon"><?= $icon($symbol) ?></span><span class="db-content-arrow"><?= $icon('arrow') ?></span></div><strong><?= $value ?><span><?= esc($label) ?></span></strong><p><?= esc($caption) ?></p></a>
            <?php endforeach; ?>
        </div></section>
        <footer class="db-footer"><span>© <?= $now->format('Y') ?> BPRS Madinah Lamongan</span><span>Admin Workspace <i></i> Data saat halaman dimuat · <?= $now->format('H:i') ?> WIB</span></footer>
    </main>
