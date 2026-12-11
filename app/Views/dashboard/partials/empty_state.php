<?php helper('dashboard'); ?>
<div class="admin-empty admin-empty-compact">
    <span aria-hidden="true"><?= dashboard_icon($emptyIcon ?? 'file') ?></span>
    <h3><?= esc($emptyTitle ?? 'Belum ada data') ?></h3>
    <p><?= esc($emptyDescription ?? 'Data yang ditambahkan akan tampil di sini.') ?></p>
</div>
