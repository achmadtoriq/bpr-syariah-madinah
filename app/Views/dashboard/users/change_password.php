<?php helper(['form', 'dashboard']); ?>
<main class="um-management">
    <div class="admin-page-heading"><div><p class="admin-eyebrow">KEAMANAN AKUN</p><h1>Ubah Password</h1><p><?= session('password_change_recommended') ? 'Selamat datang. Anda masih menggunakan password sementara dari admin. Disarankan membuat password pribadi.' : 'Perbarui password akun Anda secara mandiri.' ?></p></div></div>
    <?= view('dashboard/users/notices') ?>
    <section class="admin-surface" style="max-width:620px"><div class="admin-surface-heading"><div><h2>Password pribadi Anda</h2><p>Gunakan password yang berbeda dari password sementara.</p></div></div>
        <form class="admin-surface-body admin-form" method="post" action="<?= base_url('akun/password') ?>" data-user-save>
            <?= csrf_field() ?>
            <div><label for="own-current-password">Password saat ini *</label><input id="own-current-password" name="current_password" type="password" autocomplete="current-password" maxlength="1024" required></div>
            <div><label for="own-new-password">Password baru *</label><input id="own-new-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><small>Minimal 12 karakter, maksimal 72 byte. Gunakan frasa sandi yang mudah Anda ingat.</small></div>
            <div><label for="own-confirm-password">Konfirmasi password baru *</label><input id="own-confirm-password" name="password_confirm" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
            <p class="um-note">Setelah tersimpan, sesi login lama dibatalkan. Anda tetap masuk pada perangkat ini.</p>
            <button type="submit" class="admin-button admin-button-primary"><?= dashboard_icon('save') ?> Simpan password baru</button>
            <a class="admin-button admin-button-secondary" href="<?= base_url('dashboard') ?>"><?= session('password_change_recommended') ? 'Lewati untuk sekarang' : 'Kembali ke dashboard' ?></a>
        </form>
    </section>
</main>
