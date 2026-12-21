<?php helper(['form', 'dashboard']); $edit = !empty($vacancy['id']); $value = static fn ($field, $default = '') => old($field, $vacancy[$field] ?? $default); ?>
<main class="um-management">
    <div class="admin-page-heading"><div><a class="admin-back" href="<?= base_url('admin/karir') ?>">← Daftar lowongan</a><h1><?= $edit ? 'Edit Lowongan' : 'Tambah Lowongan' ?></h1><p>Isi informasi posisi, lalu simpan draft atau publikasikan.</p></div></div>
    <?= view('dashboard/users/notices') ?>
    <?php if ($errors = session('career_errors')): ?><div class="admin-alert admin-alert-error" role="alert"><strong>Periksa kembali informasi lowongan.</strong><ul><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="admin-form career-editor" method="post" action="<?= base_url('admin/karir' . ($edit ? '/' . (int) $vacancy['id'] : '')) ?>" data-user-save>
        <?= csrf_field() ?>
        <div class="career-editor-main">
            <section class="admin-surface">
                <div class="career-editor-heading"><span>01</span><div><h2>Posisi yang dibutuhkan</h2><p>Mulai dari nama posisi dan penempatannya.</p></div></div>
                <div class="admin-surface-body career-editor-fields">
                    <div><label for="vacancy-title">Nama posisi *</label><input id="vacancy-title" name="title" type="text" maxlength="160" required value="<?= esc($value('title'), 'attr') ?>" placeholder="Contoh: Customer Service"></div>
                    <div class="career-admin-fields"><div><label for="vacancy-location">Penempatan *</label><input id="vacancy-location" name="location" type="text" maxlength="160" required value="<?= esc($value('location'), 'attr') ?>" placeholder="Contoh: Lamongan"></div><div><label for="vacancy-type">Jenis pekerjaan *</label><select id="vacancy-type" name="employment_type" required><option value="">Pilih jenis pekerjaan</option><?php foreach ($types as $type): ?><option <?= $value('employment_type') === $type ? 'selected' : '' ?>><?= esc($type) ?></option><?php endforeach; ?></select></div></div>
                </div>
            </section>
            <section class="admin-surface">
                <div class="career-editor-heading"><span>02</span><div><h2>Isi lowongan</h2><p>Tulis singkat dan jelas. Gunakan baris baru untuk setiap poin.</p></div></div>
                <div class="admin-surface-body career-editor-fields">
                    <div class="career-admin-fields career-editor-copy"><div><label for="vacancy-description">Tugas pekerjaan *</label><textarea id="vacancy-description" name="description" rows="4" maxlength="10000" required placeholder="Apa yang akan dikerjakan?&#10;Contoh: Melayani kebutuhan nasabah."><?= esc($value('description')) ?></textarea></div><div><label for="vacancy-requirements">Persyaratan *</label><textarea id="vacancy-requirements" name="requirements" rows="4" maxlength="10000" required placeholder="Apa kualifikasi yang dibutuhkan?&#10;Tulis satu persyaratan per baris."><?= esc($value('requirements')) ?></textarea></div></div>
                    <div><label for="vacancy-instructions">Cara melamar *</label><textarea id="vacancy-instructions" name="application_instructions" rows="3" maxlength="5000" required placeholder="Sebutkan berkas yang dibutuhkan dan cara mengirimkan lamaran."><?= esc($value('application_instructions')) ?></textarea></div>
                </div>
            </section>
        </div>
        <aside class="admin-surface career-editor-sidebar" aria-labelledby="career-publication-title">
            <div class="career-editor-heading"><span>03</span><div><h2 id="career-publication-title">Publikasi</h2><p>Atur kapan lowongan ditampilkan.</p></div></div>
            <div class="admin-surface-body career-editor-fields">
                <div><label for="vacancy-publication">Status *</label><select id="vacancy-publication" name="status" required><?php foreach ($statuses as $key => $label): ?><option value="<?= esc($key, 'attr') ?>" <?= $value('status', 'draft') === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select><small>Draft tersimpan tanpa tampil di website.</small></div>
                <div class="career-editor-actions"><button class="admin-button admin-button-primary" type="submit"><?= dashboard_icon('save') ?> Simpan lowongan</button><a class="admin-button admin-button-secondary" href="<?= base_url('admin/karir') ?>">Batal</a></div>
                <details class="career-editor-extra" <?= isset($errors['deadline']) || isset($errors['application_email']) ? 'open' : '' ?>>
                    <summary>Email &amp; batas lamaran <span><?= $value('deadline') || $value('application_email') ? 'Pengaturan sudah diisi' : 'Opsional' ?></span></summary>
                    <div class="career-editor-extra-content">
                        <div><label for="vacancy-deadline">Batas lamaran</label><input id="vacancy-deadline" name="deadline" type="date" value="<?= esc($value('deadline'), 'attr') ?>" oninvalid="this.closest('details').open = true"><small>Kosongkan jika belum ditentukan.</small></div>
                        <div><label for="vacancy-email">Email lamaran</label><input id="vacancy-email" name="application_email" type="email" maxlength="254" value="<?= esc($value('application_email'), 'attr') ?>" placeholder="Email penerimaan lamaran" oninvalid="this.closest('details').open = true"><small>Jika diisi, tombol melamar via email tampil di website.</small></div>
                    </div>
                </details>
                <p class="career-editor-footnote">Kolom bertanda * wajib diisi.</p>
            </div>
        </aside>
    </form>
</main>
