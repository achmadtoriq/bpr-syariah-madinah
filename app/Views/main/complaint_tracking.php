<?php
helper('complaint');
$icon = static function (string $name): string {
    $paths = [
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>',
        'arrow' => '<path d="m14 7-5 5 5 5M9 12h12"/>',
        'refresh' => '<path d="M20 7v5h-5M4 17v-5h5M6 7a7 7 0 0 1 12-1l2 2M4 16l2 2a7 7 0 0 0 12-1"/>',
        'copy' => '<rect x="8" y="8" width="12" height="13" rx="2"/><path d="M15 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="M7 3H4a1 1 0 0 0-1 1c0 10 7 17 17 17a1 1 0 0 0 1-1v-3l-5-2-2 2a15 15 0 0 1-7-7l2-2-2-5Z"/>',
        'message' => '<path d="M21 11a8 8 0 0 1-8 8H7l-4 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v4Z"/><path d="M7 8h10M7 12h6"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    ];
    return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['file']) . '</svg>';
};
$formatDate = static function (string $value): string {
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $date = (new DateTimeImmutable($value, new DateTimeZone(config('App')->appTimezone)))->setTimezone(new DateTimeZone('Asia/Jakarta'));
    return $date->format('d') . ' ' . $months[(int) $date->format('n') - 1] . $date->format(' Y, H.i') . ' WIB';
};
$status = $complaint['status'];
$stageIndex = ['Diterima' => 0, 'Diverifikasi' => 1, 'Menunggu data pelapor' => 1, 'Diproses' => 2, 'Selesai' => 3][$status] ?? null;
$stages = ['Diterima', 'Diverifikasi', 'Diproses', 'Selesai'];
$visited = array_column($updates, 'status');
$statusText = [
    'Diterima' => ['Pengaduan Anda sudah tercatat.', 'Petugas akan memeriksa informasi yang Anda sampaikan. Anda dapat kembali ke halaman ini untuk mengikuti perkembangannya.'],
    'Diverifikasi' => ['Informasi Anda sedang diperiksa.', 'Petugas sedang menelaah rincian dan bukti pendukung pengaduan Anda.'],
    'Menunggu data pelapor' => ['Ada informasi yang perlu dilengkapi.', 'Baca tanggapan petugas pada riwayat di bawah. Hubungi kami dengan mencantumkan nomor tiket untuk melengkapi data.'],
    'Diproses' => ['Pengaduan Anda sedang ditangani.', 'Petugas sedang menindaklanjuti kendala yang Anda laporkan. Perkembangan selanjutnya akan dicatat pada halaman ini.'],
    'Selesai' => ['Penanganan pengaduan telah selesai.', 'Silakan baca hasil dan tanggapan petugas pada riwayat penanganan. Hubungi kami bila masih ada yang perlu diklarifikasi.'],
    'Ditutup' => ['Pengaduan telah ditutup.', 'Alasan penutupan dapat Anda lihat pada riwayat penanganan. Hubungi kami jika memerlukan penjelasan lebih lanjut.'],
][$status] ?? ['Perkembangan pengaduan Anda.', 'Lihat tanggapan terbaru pada riwayat penanganan.'];
$tone = $status === 'Selesai' ? 'complete' : ($status === 'Menunggu data pelapor' ? 'waiting' : ($status === 'Ditutup' ? 'closed' : 'active'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>Status Pengaduan | BPRS Madinah Lamongan</title>
    <link rel="icon" href="<?= base_url('assets/icon_madinah.ico') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/complaint-tracking.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/complaint-tracking.css') ?>">
</head>
<body class="tracking-page">
    <header class="tracking-header"><div class="tracking-shell tracking-header-inner"><a href="<?= base_url() ?>" aria-label="Beranda BPRS Madinah"><img src="<?= base_url('assets/madinah.webp') ?>" width="190" height="47" alt="BPRS Madinah Lamongan"></a><span class="tracking-private-label"><?= $icon('lock') ?> Portal pengaduan pribadi</span></div></header>
    <main class="tracking-shell">
        <nav class="tracking-breadcrumb" aria-label="Breadcrumb"><a href="<?= base_url('pengaduan') ?>">Layanan pengaduan</a><span aria-hidden="true">/</span><span>Pelacakan</span></nav>
        <div class="tracking-heading"><div><p class="tracking-eyebrow">KAMI HADIR UNTUK ANDA</p><h1>Perkembangan pengaduan.</h1><p>Pantau prosesnya, ketahui tindak lanjutnya.</p></div><a class="tracking-button tracking-button-light" href="<?= esc(current_url(), 'attr') ?>"><?= $icon('refresh') ?> Perbarui status</a></div>
        <?php if (session('complaint_created')): ?><div class="tracking-receipt" role="status"><?= $icon('check') ?><div><strong>Pengaduan berhasil tersimpan.</strong><p><?= $complaint['email_sent'] ? 'Tanda terima dan tautan pelacakan telah dikirim ke email Anda.' : 'Email tanda terima belum terkirim. Salin dan simpan tautan halaman ini agar Anda tetap dapat memantau pengaduan.' ?></p></div></div><?php endif; ?>
        <div class="tracking-grid">
            <div class="tracking-main-column">
                <section class="tracking-card tracking-summary" aria-labelledby="tracking-subject">
                    <div class="tracking-summary-top"><span class="tracking-category"><?= $icon('file') ?> <?= esc($complaint['category']) ?></span><span class="tracking-badge <?= $tone ?>"><span></span><?= esc($status) ?></span></div>
                    <h2 id="tracking-subject"><?= esc($complaint['subject']) ?></h2>
                    <dl class="tracking-meta"><div><dt>Nomor tiket</dt><dd class="tracking-ticket"><?= esc($complaint['ticket']) ?></dd></div><div><dt>Tanggal pengaduan</dt><dd><?= esc($formatDate($complaint['created_at'])) ?></dd></div></dl>
                    <div class="tracking-stages"><p class="tracking-section-label">TAHAP PENANGANAN</p><ol aria-label="Tahap penanganan pengaduan"><?php foreach ($stages as $index => $stage): ?><?php $current = $stageIndex === $index; $done = $stageIndex !== null ? $index < $stageIndex : in_array($stage, $visited, true); ?><li class="<?= $current ? 'is-current' : ($done ? 'is-done' : '') ?>" <?= $current ? 'aria-current="step"' : '' ?>><span class="tracking-stage-marker"><?= $done ? $icon('check') : $index + 1 ?></span><span><?= esc($stage) ?></span></li><?php endforeach; ?></ol></div>
                    <div class="tracking-state-message <?= $tone ?>"><span class="tracking-state-icon"><?= $icon($status === 'Selesai' ? 'check' : 'message') ?></span><div><h3><?= esc($statusText[0]) ?></h3><p><?= esc($statusText[1]) ?></p></div></div>
                </section>
                <section class="tracking-card tracking-history" aria-labelledby="tracking-history-title"><div class="tracking-card-heading"><div><h2 id="tracking-history-title">Riwayat penanganan</h2><p>Informasi terbaru dari petugas untuk Anda.</p></div><span class="tracking-count"><?= count($updates) ?> pembaruan</span></div>
                    <ol class="tracking-timeline"><?php foreach ($updates as $index => $update): ?><li><span class="tracking-timeline-dot <?= $index === 0 ? 'latest' : '' ?>"></span><article><div class="tracking-event-heading"><h3><?= esc($update['status']) ?></h3><?php if ($index === 0): ?><span class="tracking-latest">Terbaru</span><?php endif; ?></div><time datetime="<?= esc((new DateTimeImmutable($update['created_at'], new DateTimeZone(config('App')->appTimezone)))->format(DATE_ATOM), 'attr') ?>"><?= esc($formatDate($update['created_at'])) ?></time><div class="tracking-event-message"><?= nl2br(esc($update['message'])) ?></div><span class="tracking-event-author"><?= $icon('message') ?> Tim layanan Madinah</span></article></li><?php endforeach; ?></ol>
                </section>
                <details class="tracking-card tracking-original"><summary><span class="tracking-original-label"><?= $icon('file') ?><span>Kronologi yang Anda sampaikan<small>Rincian awal pengaduan Anda</small></span></span><span class="tracking-disclosure" aria-hidden="true">+</span></summary><div class="tracking-original-content"><?= nl2br(esc($complaint['message'])) ?></div></details>
            </div>
            <aside class="tracking-sidebar">
                <section class="tracking-access"><div class="tracking-access-icon"><?= $icon('lock') ?></div><p class="tracking-eyebrow">AKSES KHUSUS PELAPOR</p><h2>Satu tautan untuk<br>setiap perkembangan.</h2><p>Halaman ini dapat dibuka tanpa akun. Simpan tautannya dan bagikan hanya kepada orang yang Anda izinkan.</p><button class="tracking-button tracking-button-copy" type="button" id="tracking-copy"><?= $icon('copy') ?><span>Salin tautan pribadi</span></button><p id="tracking-copy-feedback" class="tracking-copy-feedback" role="status" aria-live="polite"></p><div id="tracking-copy-fallback" hidden><label for="tracking-url">Salin tautan ini secara manual</label><input id="tracking-url" type="text" readonly value="<?= esc(current_url(), 'attr') ?>"></div><div class="tracking-access-footer"><?= $icon('lock') ?><span>Jaga tautan ini seperti informasi pribadi Anda.</span></div></section>
                <section class="tracking-card tracking-help"><span class="tracking-section-label">PERLU BANTUAN?</span><h2>Kami siap membantu.</h2><p>Ingin melengkapi informasi atau menanyakan tindak lanjut? Sertakan nomor tiket saat menghubungi kami.</p><a href="tel:0322314999"><span class="tracking-contact-icon"><?= $icon('phone') ?></span><span><small>Telepon kantor</small><strong>(0322) 314 999</strong></span><span aria-hidden="true">↗</span></a><a href="mailto:<?= esc(complaint_email(), 'attr') ?>"><span class="tracking-contact-icon"><?= $icon('mail') ?></span><span><small>Email pengaduan</small><strong><?= esc(complaint_email()) ?></strong></span><span aria-hidden="true">↗</span></a><div class="tracking-hours"><span></span> Senin–Jumat, 08.00–15.00 WIB</div></section>
                <p class="tracking-safety"><?= $icon('lock') ?><span>Petugas tidak meminta PIN, kata sandi, atau kode OTP untuk menangani pengaduan Anda.</span></p>
            </aside>
        </div>
        <footer class="tracking-footer"><a href="<?= base_url('pengaduan') ?>"><?= $icon('arrow') ?> Kembali ke layanan pengaduan</a><span>BPRS Madinah Lamongan <span aria-hidden="true">·</span> Layanan nasabah</span></footer>
    </main>
    <script>
    (() => {
        const button = document.getElementById('tracking-copy');
        const feedback = document.getElementById('tracking-copy-feedback');
        const fallback = document.getElementById('tracking-copy-fallback');
        const input = document.getElementById('tracking-url');
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(input.value);
                feedback.textContent = 'Tautan berhasil disalin. Simpan di tempat yang aman.';
                fallback.hidden = true;
            } catch (error) {
                feedback.textContent = 'Salin tautan melalui kolom di bawah ini.';
                fallback.hidden = false;
                input.focus();
                input.select();
            }
        });
    })();
    </script>
</body>
</html>
