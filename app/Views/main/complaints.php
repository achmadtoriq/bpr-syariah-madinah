<?php helper('complaint'); $errors = session('complaint_errors') ?? []; ?>
<main class="complaints-page" id="konten-pengaduan">
    <section class="complaint-hero">
        <div class="complaint-container">
            <nav class="complaint-breadcrumb" aria-label="Breadcrumb"><a href="<?= base_url() ?>">Beranda</a><span aria-hidden="true">/</span><span>Pengaduan nasabah</span></nav>
            <div class="complaint-hero-grid">
                <div>
                    <p class="complaint-eyebrow"><span></span> KAMI SIAP MENDENGARKAN</p>
                    <h1>Setiap masukan Anda,<br><em>langkah kami lebih baik.</em></h1>
                    <p class="complaint-intro">Ada kendala dengan layanan kami? Sampaikan pengaduan Anda. Kami membantu menelusuri masalahnya, dan Anda bisa mengikuti perkembangannya.</p>
                    <div class="complaint-actions"><a class="complaint-button" href="#form-pengaduan">Sampaikan pengaduan <span aria-hidden="true">↗</span></a><a class="complaint-text-link" href="#pantau-pengaduan">Sudah pernah melapor? <span aria-hidden="true">↓</span></a></div>
                    <div class="complaint-hero-notes"><span><i class="fa-solid fa-lock" aria-hidden="true"></i> Akses pelacakan pribadi</span><span><i class="fa-regular fa-envelope" aria-hidden="true"></i> Pembaruan melalui email</span></div>
                </div>
                <div class="complaint-illustration" aria-hidden="true">
                    <div class="complaint-orbit orbit-one"></div><div class="complaint-orbit orbit-two"></div>
                    <div class="complaint-letter"><div class="complaint-letter-top"><span class="complaint-symbol"><img src="/assets/icon_madinah.ico" width="32" height="32" alt=""></span><span>LAYANAN NASABAH<br><b>Madinah mendengarkan.</b></span><i class="fa-regular fa-comments"></i></div><div class="complaint-letter-lines"><span></span><span></span><span></span></div><div class="complaint-letter-bottom"><span class="complaint-tick">✓</span><div>Disampaikan dengan mudah.<br><b>Ditangani dengan sepenuh hati.</b></div></div></div>
                    <div class="complaint-floating-note"><span class="complaint-note-dot"></span> Lebih dekat, lebih peduli.</div>
                </div>
            </div>
        </div>
    </section>

    <div class="complaint-container complaint-content">
        <section class="complaint-process" aria-labelledby="alur-pengaduan">
            <div><p class="complaint-eyebrow">ALUR PENGADUAN</p><h2 id="alur-pengaduan">Jelas dari awal<br>hingga tindak lanjut.</h2></div>
            <ol><li><span>01</span><div><h3>Ceritakan kendalanya</h3><p>Lengkapi informasi dan bukti pendukung bila ada.</p></div></li><li><span>02</span><div><h3>Kami periksa</h3><p>Petugas menelaah pengaduan dan memberikan tanggapan.</p></div></li><li><span>03</span><div><h3>Ikuti perkembangannya</h3><p>Buka tautan pribadi untuk melihat status penanganan.</p></div></li></ol>
        </section>

        <div class="complaint-workspace">
            <section class="complaint-form-panel" id="form-pengaduan" aria-labelledby="judul-form">
                <div class="complaint-panel-header"><span class="complaint-section-number">01 / FORMULIR</span><h2 id="judul-form">Mari ceritakan kendala Anda.</h2><p>Isi informasi berikut agar kami dapat membantu dengan tepat. Kolom bertanda <span class="complaint-required">*</span> wajib diisi.</p></div>
                <?php if (session('complaint_error') || session('error')): ?><div class="complaint-alert" role="alert"><?= esc(session('complaint_error') ?: session('error')) ?></div><?php endif; ?>
                <?php if ($errors): ?><div class="complaint-alert" role="alert"><strong>Periksa kembali formulir Anda.</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <form action="" method="post" enctype="multipart/form-data" id="complaint-form">
                    <?= csrf_field() ?>
                    <p class="complaint-submit-error" id="complaint-submit-error" role="alert" hidden></p>
                    <div class="complaint-honeypot" aria-hidden="true"><label for="complaint-website">Kosongkan kolom ini</label><input id="complaint-website" name="website" tabindex="-1" autocomplete="off"></div>
                    <fieldset><legend><span>A</span> Informasi pelapor</legend><div class="complaint-fields">
                        <div class="complaint-field"><label for="complaint-name">Nama lengkap <span>*</span></label><input id="complaint-name" name="name" autocomplete="name" maxlength="120" placeholder="Nama sesuai identitas" value="<?= esc(old('name'), 'attr') ?>" required></div>
                        <div class="complaint-field"><label for="complaint-phone">Nomor telepon / WhatsApp <span>*</span></label><input id="complaint-phone" name="phone" type="tel" autocomplete="tel" maxlength="25" pattern="[0-9+() .\-]{8,25}" placeholder="Contoh: 081234567890" value="<?= esc(old('phone'), 'attr') ?>" required></div>
                        <div class="complaint-field complaint-field-wide"><label for="complaint-email">Alamat email <span>*</span></label><input id="complaint-email" name="email" type="email" autocomplete="email" maxlength="254" placeholder="nama@email.com" value="<?= esc(old('email'), 'attr') ?>" aria-describedby="complaint-email-help" required><small id="complaint-email-help">Tautan pelacakan pribadi dikirim ke email ini. Pastikan email aktif dan benar. Notifikasi dikirim dari <?= esc(complaint_email()) ?>.</small></div>
                    </div></fieldset>
                    <fieldset><legend><span>B</span> Cerita dan rincian pengaduan</legend><div class="complaint-fields">
                        <div class="complaint-field complaint-field-wide"><label for="complaint-category">Produk / layanan terkait <span>*</span></label><select id="complaint-category" name="category" required><option value="">Pilih produk atau layanan</option><?php foreach ($categories as $category): ?><option value="<?= esc($category, 'attr') ?>" <?= old('category') === $category ? 'selected' : '' ?>><?= esc($category) ?></option><?php endforeach; ?></select></div>
                        <div class="complaint-field complaint-field-wide"><label for="complaint-subject">Judul pengaduan <span>*</span></label><input id="complaint-subject" name="subject" maxlength="160" placeholder="Ringkasan singkat kendala yang Anda alami" value="<?= esc(old('subject'), 'attr') ?>" required></div>
                        <div class="complaint-field complaint-field-wide"><label for="complaint-message">Kronologi pengaduan <span>*</span></label><textarea id="complaint-message" name="message" rows="6" minlength="30" maxlength="5000" placeholder="Ceritakan apa yang terjadi, kapan kejadiannya, dan penyelesaian yang Anda harapkan." aria-describedby="complaint-message-help" required><?= esc(old('message')) ?></textarea><small id="complaint-message-help">Minimal 30 karakter. Jangan cantumkan PIN, kata sandi, atau kode OTP.</small></div>
                        <div class="complaint-field complaint-field-wide"><label for="complaint-attachment">Bukti pendukung <small>Opsional</small></label><div class="complaint-upload"><i class="fa-solid fa-arrow-up-from-bracket" aria-hidden="true"></i><input id="complaint-attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="complaint-file-help"><small id="complaint-file-help">Satu berkas PDF, JPG, atau PNG. Maksimal 5 MB. Hindari dokumen identitas jika tidak diperlukan.</small></div></div>
                    </div></fieldset>
                    <label class="complaint-consent" for="complaint-consent"><input id="complaint-consent" name="consent" type="checkbox" value="1" required <?= old('consent') ? 'checked' : '' ?>><span>Saya menyatakan informasi yang diberikan benar dan menyetujui penggunaan data ini untuk verifikasi serta penanganan pengaduan saya.</span></label>
                    <div class="complaint-form-footer"><p><i class="fa-solid fa-lock" aria-hidden="true"></i> Data digunakan untuk menangani pengaduan Anda.</p><button class="complaint-button" type="submit">Kirim pengaduan <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m3 7 9 6 9-6"></path></svg></button></div>
                </form>
            </section>

            <aside class="complaint-sidebar">
                <section class="complaint-tracking-card"><span class="complaint-section-number">02 / PANTAU PENGADUAN</span><div class="complaint-tracking-heading"><div class="complaint-sidebar-icon"><i class="fa-solid fa-route" aria-hidden="true"></i></div><h2>Satu tautan. Setiap perkembangan.</h2></div><p>Setelah mengirim pengaduan, simpan tautan pribadi yang tampil dan dikirim ke email Anda. Buka kembali tautan itu untuk melihat status serta tanggapan petugas.</p><div class="complaint-tracking-note"><i class="fa-regular fa-envelope" aria-hidden="true"></i><span>Cek kotak masuk dan folder spam. Jaga tautan pribadi Anda agar tidak diakses orang lain.</span></div></section>
                <?= view('main/complaint_recovery') ?>
                <section class="complaint-help-card"><p class="complaint-eyebrow">BUTUH BANTUAN?</p><h2>Kami juga bisa<br>Anda hubungi langsung.</h2><a href="tel:0322314999"><i class="fa-solid fa-phone" aria-hidden="true"></i><span><small>Telepon kantor</small><b>(0322) 314 999</b></span><span aria-hidden="true">↗</span></a><a href="mailto:<?= esc(complaint_email(), 'attr') ?>"><i class="fa-regular fa-envelope" aria-hidden="true"></i><span><small>Email pengaduan</small><b><?= esc(complaint_email()) ?></b></span><span aria-hidden="true">↗</span></a><p class="complaint-hours">Senin–Jumat, 08.00–15.00 WIB</p><a class="complaint-office-link" href="<?= base_url('hubungi_kami') ?>">Lihat lokasi kantor <span aria-hidden="true">→</span></a></section>
                <div class="complaint-safety-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><p><b>Tetap jaga informasi pribadi.</b><br>Petugas tidak meminta PIN, kata sandi, maupun kode OTP untuk menangani laporan Anda.</p></div>
            </aside>
        </div>

        <section class="complaint-faq" aria-labelledby="complaint-faq-title"><div><p class="complaint-eyebrow">SEBELUM ANDA MELAPOR</p><h2 id="complaint-faq-title">Hal yang sering ditanyakan.</h2></div><div>
            <details name="complaint-faq"><summary>Apa yang perlu saya siapkan?<span class="complaint-faq-indicator" aria-hidden="true"></span></summary><p>Siapkan kontak yang aktif, kronologi kejadian, serta bukti pendukung jika ada. Petugas akan menghubungi Anda bila diperlukan informasi tambahan.</p></details>
            <details name="complaint-faq"><summary>Bagaimana cara mengecek status pengaduan?<span class="complaint-faq-indicator" aria-hidden="true"></span></summary><p>Buka tautan pribadi yang diberikan setelah formulir berhasil dikirim. Tautan juga dikirim melalui email jika layanan email tersedia. Anda tidak perlu membuat akun. Jika email tanda terima tidak ditemukan, gunakan formulir Kirim ulang tautan dengan nomor tiket dan email terdaftar.</p></details>
            <details name="complaint-faq"><summary>Kapan pengaduan saya mendapat tanggapan?<span class="complaint-faq-indicator" aria-hidden="true"></span></summary><p>Petugas memeriksa laporan pada jam layanan. Lama penanganan bergantung pada kelengkapan informasi dan masalah yang dilaporkan. Perkembangannya dapat dilihat melalui tautan pribadi Anda.</p></details>
        </div></section>
    </div>
</main>
