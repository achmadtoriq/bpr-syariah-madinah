<?php helper(['dashboard', 'users']); ?>
<main>
    <div class="admin-page-heading"><div><p class="admin-eyebrow">LAYANAN &amp; TINDAK LANJUT</p><h1>Dashboard Pengaduan</h1><p>Selamat datang, <?= esc(session('user')) ?>. Pantau laporan dan tindak lanjut sesuai penugasan Anda.</p></div></div>
    <?php foreach ($modules as $module): ?>
    <section class="admin-surface" style="margin-bottom:24px">
        <div class="admin-surface-heading"><div><h2><?= esc($module['label']) ?></h2><p>Ringkasan dan lima laporan terbaru.</p></div><a class="admin-button admin-button-primary" href="<?= base_url($module['url']) ?>">Kelola laporan <?= dashboard_icon('arrow') ?></a></div>
        <div class="admin-surface-body"><div class="um-metrics"><article><span>Total laporan</span><strong><?= (int) $module['total'] ?></strong><small>Seluruh laporan tercatat</small></article><article><span>Laporan baru</span><strong><?= (int) $module['new'] ?></strong><small>Menunggu pemeriksaan awal</small></article><article><span>Dalam penanganan</span><strong><?= (int) $module['open'] ?></strong><small>Laporan yang masih terbuka</small></article></div></div>
        <div class="admin-table-scroll"><table class="admin-table"><thead><tr><th>Nomor tiket</th><th>Judul laporan</th><th>Status</th><th>Diterima</th></tr></thead><tbody>
        <?php foreach ($module['reports'] as $report): ?><tr><td><a href="<?= base_url($module['url'] . '/' . (int) $report['id']) ?>"><?= esc($report['ticket']) ?></a></td><td><?= esc($report['subject']) ?></td><td><span class="admin-status admin-status-blue"><?= esc($report['status']) ?></span></td><td><?= esc(user_activity_time($report['created_at'])) ?></td></tr><?php endforeach; ?>
        <?php if (!$module['reports']): ?><tr><td colspan="4"><p class="admin-muted">Belum ada laporan masuk.</p></td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <?php endforeach; ?>
    <?php if (!$modules): ?><section class="admin-surface"><div class="admin-surface-body"><p>Belum ada akses modul yang diberikan. Hubungi admin utama.</p></div></section><?php endif; ?>
</main>
