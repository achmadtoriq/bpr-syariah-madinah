<main class="career-page">
    <section class="career-hero">
        <div class="career-container">
            <nav class="career-breadcrumb" aria-label="Breadcrumb"><a href="<?= base_url() ?>">Beranda</a><span aria-hidden="true">/</span><span aria-current="page">Karir</span></nav>
            <div class="career-hero-grid">
                <div><p class="career-eyebrow">KARIR DI BPRS MADINAH</p><h1>Tumbuh bersama.<br><em>Hadir membawa manfaat.</em></h1><p class="career-intro">Temukan kesempatan untuk berkarya dan berkontribusi dalam layanan perbankan syariah yang dekat dengan masyarakat.</p><a class="career-button" href="#lowongan-karir">Lihat informasi lowongan <span aria-hidden="true">↗</span></a></div>
                <div class="career-feature"><span class="career-feature-icon"><i class="fa-solid fa-people-group" aria-hidden="true"></i></span><p class="career-eyebrow">BERKARYA DENGAN TUJUAN</p><h2>Langkah profesional.<br>Kontribusi yang berarti.</h2><p>Bangun perjalanan karir dengan semangat melayani, menjaga kepercayaan, dan terus mengembangkan diri.</p><div class="career-feature-footer"><span class="career-dot"></span> BPRS Madinah</div></div>
            </div>
        </div>
    </section>
    <div class="career-container career-content">
        <section class="career-values" aria-label="Semangat berkarya"><article><span>01</span><div><h2>Integritas dalam bekerja</h2><p>Menjaga amanah dan kepercayaan dalam setiap tanggung jawab.</p></div></article><article><span>02</span><div><h2>Semangat melayani</h2><p>Menghadirkan pelayanan yang peduli terhadap kebutuhan nasabah.</p></div></article><article><span>03</span><div><h2>Terus bertumbuh</h2><p>Belajar, beradaptasi, dan memberikan kontribusi yang lebih baik.</p></div></article></section>
        <section class="career-openings" id="lowongan-karir" aria-labelledby="career-openings-title">
            <div class="career-section-heading"><div><p class="career-eyebrow">PELUANG BERKARYA</p><h2 id="career-openings-title">Informasi lowongan</h2></div><span class="career-tag">Rekrutmen BPRS Madinah</span></div>
            <?php if (!empty($vacancies)): ?>
            <div class="career-job-grid">
                <?php foreach ($vacancies as $vacancy): ?>
                <article class="career-job"><div class="career-job-top"><span class="career-tag"><?= esc($vacancy['employment_type']) ?></span><span class="career-job-mark" aria-hidden="true">↗</span></div><h3><a href="<?= base_url('karir/' . (int) $vacancy['id']) ?>"><?= esc($vacancy['title']) ?></a></h3><p><?= esc($vacancy['location']) ?></p><div class="career-job-deadline"><?= $vacancy['deadline'] ? 'Batas lamaran: ' . esc(date('d-m-Y', strtotime($vacancy['deadline']))) . ' (WIB)' : 'Batas lamaran tidak ditentukan' ?></div><a class="career-job-link" href="<?= base_url('karir/' . (int) $vacancy['id']) ?>">Lihat persyaratan &amp; cara melamar <span aria-hidden="true">→</span></a></article>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="career-empty"><span class="career-empty-icon"><i class="fa-solid fa-briefcase" aria-hidden="true"></i></span><h3>Informasi lowongan belum tersedia.</h3><p>Silakan kunjungi kembali halaman ini untuk melihat pengumuman posisi, persyaratan, dan tata cara melamar yang dipublikasikan.</p><a href="<?= base_url('hubungi_kami') ?>">Hubungi BPRS Madinah <span aria-hidden="true">→</span></a></div>
            <?php endif; ?>
        </section>
        <aside class="career-note"><i class="fa-regular fa-comments" aria-hidden="true"></i><div><h2>Ada pertanyaan tentang informasi karir?</h2><p>Hubungi BPRS Madinah melalui halaman kontak untuk memperoleh informasi lebih lanjut.</p></div><a href="<?= base_url('hubungi_kami') ?>">Kontak resmi <span aria-hidden="true">↗</span></a></aside>
    </div>
</main>
