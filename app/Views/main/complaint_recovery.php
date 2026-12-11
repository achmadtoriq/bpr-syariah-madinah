<?php
$recoveryInput = session('complaint_recovery_input') ?? [];
$complaintPath = rtrim((string) parse_url(current_url(), PHP_URL_PATH), '/');
?>
<section class="complaint-recovery-card" id="pantau-pengaduan" aria-labelledby="complaint-recovery-title">
    <div class="complaint-recovery-heading"><span aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg></span><div><p>SUDAH PERNAH MELAPOR?</p><h3 id="complaint-recovery-title">Kirim ulang tautan</h3></div></div>
    <p>Tidak menemukan email tanda terima? Masukkan nomor tiket dan email yang digunakan saat melapor.</p>
    <?php if (session('complaint_recovery_notice')): ?><div class="complaint-recovery-notice" role="status"><?= esc(session('complaint_recovery_notice')) ?></div><?php endif; ?>
    <?php if (session('complaint_recovery_error')): ?><div class="complaint-alert" role="alert"><?= esc(session('complaint_recovery_error')) ?></div><?php endif; ?>
    <form id="complaint-recovery-form" action="<?= esc($complaintPath . '/tautan', 'attr') ?>" data-csrf-url="<?= esc($complaintPath . '/csrf', 'attr') ?>" method="post">
        <?= csrf_field() ?>
        <p class="complaint-submit-error" id="complaint-recovery-submit-error" role="alert" hidden></p>
        <div class="complaint-honeypot" aria-hidden="true"><label for="recovery-website">Kosongkan kolom ini</label><input id="recovery-website" name="recovery_website" tabindex="-1" autocomplete="off"></div>
        <div class="complaint-field"><label for="recovery-ticket">Nomor tiket</label><input id="recovery-ticket" name="recovery_ticket" placeholder="MDN-…" minlength="6" maxlength="40" autocomplete="off" value="<?= esc($recoveryInput['recovery_ticket'] ?? old('recovery_ticket'), 'attr') ?>" required aria-describedby="recovery-ticket-help"><small id="recovery-ticket-help">Tercantum pada email tanda terima atau halaman pelacakan.</small></div>
        <div class="complaint-field"><label for="recovery-email">Email saat melapor</label><input id="recovery-email" name="recovery_email" type="email" autocomplete="email" maxlength="254" placeholder="nama@email.com" value="<?= esc($recoveryInput['recovery_email'] ?? old('recovery_email'), 'attr') ?>" required></div>
        <button class="complaint-button" type="submit">Kirim tautan ke email <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></button>
    </form>
    <p class="complaint-recovery-footnote">Tautan hanya dikirim ke email terdaftar. Jika berhasil diganti, tautan lama tidak berlaku. Tidak memiliki nomor tiket atau akses email? Hubungi petugas untuk verifikasi.</p>
</section>
