<?php
helper('wbs');
$icon = require APPPATH . 'Views/layouts/dashboard_icons.php';
$user = (string) (session()->get('user') ?? 'Admin');
$initial = mb_strtoupper(mb_substr($user, 0, 1));
$newComplaints = (int) ($newComplaints ?? 0);
$adminSections = [
    'dashboard/home' => ['dashboard', 'Dashboard'],
    'dashboard/complaints' => ['admin/pengaduan', 'Pengaduan'],
    'dashboard/users/change_password' => ['akun/password', 'Ubah Password'],
    'dashboard/users/audit' => ['admin/audit-log', 'Audit Log'],
    'dashboard/users' => ['admin/users', 'Manajemen User'],
    'dashboard/wbs' => ['admin/wbs', 'Whistleblowing System'],
    'dashboard/inbox' => ['inbox', 'Email masuk'],
    'dashboard/upload' => ['upload', 'Galeri'],
    'dashboard/artikel' => ['artikel-list', 'Artikel'],
    'dashboard/Dokumen' => ['docs', 'Dokumen'],
    'dashboard/careers' => ['admin/karir', 'Karir'],
    'dashboard/managemen' => ['managemen-list', 'Manajemen'],
];
[$activeAdminUrl, $adminSectionLabel] = ['dashboard', 'Dashboard'];
foreach ($adminSections as $prefix => $section) {
    if (str_starts_with($pageView ?? '', $prefix)) {
        [$activeAdminUrl, $adminSectionLabel] = $section;
        break;
    }
}
$nav = [['Dashboard','dashboard','grid']];
if (session('can_manage_complaints')) $nav[] = ['Pengaduan Nasabah','admin/pengaduan','chat'];
if (session('can_manage_wbs')) $nav[] = ['Whistleblowing System','admin/wbs','shield'];
if (session('can_manage_website')) {
    $nav = array_merge($nav, [['Email masuk','inbox','mail'], ['Galeri','upload','image'], ['Artikel','artikel-list','article'], ['Dokumen','docs','file'], ['Manajemen','managemen-list','users']]);
}
if (session('can_manage_users')) {
    $nav[] = ['Manajemen User', 'admin/users', 'users'];
    $nav[] = ['Audit Log', 'admin/audit-log', 'clock'];
}
if (session('can_manage_users') && in_array(strtolower($user), ['admin', 'superadmin'], true)) $nav[] = ['Karir', 'admin/karir', 'article'];
$nav[] = ['Ubah Password', 'akun/password', 'shield'];
?>
<a class="db-skip" href="#dashboard-content">Lewati ke konten</a>
<aside class="db-sidebar" aria-label="Navigasi admin">
    <a class="db-brand" href="<?= base_url('dashboard') ?>"><img src="/assets/icon_madinah.ico" width="38" height="38" alt=""><span>Madinah<span>ADMIN WORKSPACE</span></span></a>
    <div class="db-nav-label">WORKSPACE</div>
    <nav class="db-nav">
        <?php foreach ($nav as [$label, $url, $symbol]): ?>
        <a href="<?= base_url($url) ?>" <?= $url === $activeAdminUrl ? 'class="is-active" aria-current="page"' : '' ?>><?= $icon($symbol) ?><span><?= esc($label) ?></span><?php if ($url === 'admin/pengaduan' && $newComplaints > 0): ?><b><?= $newComplaints ?></b><?php endif; ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="db-sidebar-bottom">
        <div class="db-site-card"><?= $icon('shield') ?><strong>Website Madinah</strong><p>Kelola informasi dan layanan untuk nasabah Anda.</p><a href="<?= base_url('/') ?>" target="_blank" rel="noopener">Buka website <?= $icon('external') ?></a></div>
    </div>
</aside>
<div class="db-workspace">
    <header class="db-topbar"><div class="db-breadcrumb">Workspace <span>/</span> <strong><?= esc($adminSectionLabel) ?></strong></div><div class="db-profile"><span class="db-avatar"><?= esc($initial) ?></span><div><strong><?= esc($user) ?></strong><span><?= session('can_manage_users') ? 'Admin utama' : (session('can_manage_website') ? 'Administrator' : 'Petugas pengaduan') ?></span></div><a class="db-account-logout" href="<?= base_url('logout') ?>" aria-label="Keluar dari akun" title="Keluar dari akun"><?= $icon('logout') ?></a></div></header>

<?php if (session('password_change_recommended') && ($pageView ?? '') !== 'dashboard/users/change_password'): ?>
<div class="db-password-reminder" role="status"><div><strong>Disarankan mengganti password sementara.</strong><span>Buat password pribadi agar akses akun hanya diketahui oleh Anda.</span></div><a href="<?= base_url('akun/password') ?>">Ubah password →</a></div>
<?php endif; ?>
