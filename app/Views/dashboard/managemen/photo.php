<?php
helper(['form', 'dashboard']);
$options = ['name' => $management['nama'], 'photoUrl' => $photoUrl, 'photoOnly' => true, 'uploadUrl' => base_url('managemen/' . (int) $management['id'] . '/foto'), 'returnUrl' => base_url('managemen-list')];
?>
<main x-data="pemegangSahamForm(<?= esc(json_encode(['name' => csrf_token(), 'hash' => csrf_hash()]), 'attr') ?>, <?= esc(json_encode($options), 'attr') ?>)">
    <div class="admin-page-heading"><div><a class="admin-back" href="<?= base_url('managemen-list') ?>">← Manajemen</a><h1>Edit Foto Manajemen</h1><p><?= esc($management['nama']) ?> · <?= esc($management['jabatan']) ?></p></div></div>
    <section class="admin-surface" style="max-width:720px"><div class="admin-surface-heading"><div><h2>Foto profil</h2><p>Pilih foto, sesuaikan area potong, lalu simpan.</p></div></div>
        <form class="admin-surface-body admin-form" @submit.prevent="submitForm" method="post" action="<?= esc($options['uploadUrl'], 'attr') ?>" enctype="multipart/form-data">
            <input type="hidden" name="<?= csrf_token() ?>" x-model="csrf">
            <label for="edit-management-photo">Pilih atau ganti foto</label>
            <input id="edit-management-photo" type="file" name="image" accept="image/jpeg,image/png,image/webp" x-ref="fileInput" @change="handleFile" :disabled="saving">
            <small>JPG, PNG, atau WEBP maksimal 5 MB. Otomatis dikompres menjadi JPG maksimal 768 × 1024 piksel sebelum dikirim.</small>
            <div x-show="imageUrl" style="border:1px solid #dbe5f1;border-radius:12px;overflow:hidden;background:#f5f8fc;padding:12px;">
                <img :src="imageUrl || null" x-ref="image" alt="Pratinjau foto <?= esc($management['nama'], 'attr') ?>" style="display:block;max-width:100%;max-height:420px;margin:auto;" @error="message = 'Foto tidak dapat ditampilkan. Silakan pilih foto baru.'">
            </div>
            <p x-show="!imageUrl" class="um-note">Foto belum tersedia. Unggah foto untuk ditampilkan pada halaman Manajemen.</p>
            <p x-show="imageSize" x-text="imageSize" role="status" class="um-note"></p>
            <p x-show="message" x-text="message" role="status" class="um-note"></p>
            <div style="display:flex;gap:12px;flex-wrap:wrap"><button type="submit" class="admin-button admin-button-primary" :disabled="saving" x-text="saving ? 'Menyimpan foto…' : 'Simpan foto'">Simpan foto</button><a href="<?= base_url('managemen-list') ?>" class="admin-button admin-button-secondary">Batal</a></div>
        </form>
    </section>
</main>
<script src="<?= base_url('assets/js/managemen-controls.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/managemen-controls.js') ?>"></script>
