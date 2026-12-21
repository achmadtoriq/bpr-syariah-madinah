<?php $menuPath = trim(service('uri')->getPath(), '/'); ?>
<details class="public-complaint-menu <?= !empty($mobile) ? 'public-complaint-menu-mobile' : '' ?> <?= $menuPath === 'pengaduan' || str_starts_with($menuPath, 'whistleblowing-system') ? 'is-active' : '' ?>">
    <summary>Pengaduan <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
    <div class="public-complaint-dropdown">
        <a href="<?= base_url('pengaduan') ?>" <?= $menuPath === 'pengaduan' ? 'aria-current="page"' : '' ?>><i class="fa-regular fa-comments" aria-hidden="true"></i><span>Pengaduan Nasabah<small>Kendala produk dan layanan</small></span></a>
        <a href="<?= base_url('whistleblowing-system') ?>" <?= $menuPath === 'whistleblowing-system' ? 'aria-current="page"' : '' ?>><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>Whistleblowing System<small>Pelaporan dugaan pelanggaran</small></span></a>
    </div>
</details>
