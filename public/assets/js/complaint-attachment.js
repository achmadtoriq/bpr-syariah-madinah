(() => {
    'use strict';
    const input = document.getElementById('complaint-attachment');
    if (!input) return;
    const preview = document.getElementById('complaint-attachment-preview');
    const image = document.getElementById('complaint-attachment-image');
    const name = document.getElementById('complaint-attachment-name');
    const status = document.getElementById('complaint-file-status');
    const remove = document.getElementById('complaint-attachment-remove');
    const MB = 1024 * 1024;
    let version = 0;
    let previewUrl;
    const size = bytes => bytes < MB ? `${Math.ceil(bytes / 1024)} KB` : `${(bytes / MB).toFixed(2)} MB`;

    function clearPreview() {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        image.removeAttribute('src');
        image.hidden = true;
        preview.hidden = true;
        name.textContent = '';
    }

    async function compress(file) {
        const sourceUrl = URL.createObjectURL(file);
        const source = new Image();
        try {
            await new Promise((resolve, reject) => {
                source.onload = resolve;
                source.onerror = () => reject(new Error('Gambar tidak dapat dibaca. Pilih gambar JPG atau PNG yang valid.'));
                source.src = sourceUrl;
            });
            const width = source.naturalWidth;
            const height = source.naturalHeight;
            if (!width || !height || width * height > 24000000) {
                throw new Error('Resolusi gambar terlalu besar. Gunakan gambar maksimal 24 megapiksel.');
            }
            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1920 / Math.max(width, height));
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Browser belum mendukung kompresi gambar. Coba browser terbaru.');
            // JPEG uses a white background for transparent screenshots.
            context.fillStyle = '#fff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.drawImage(source, 0, 0, canvas.width, canvas.height);
            const encode = quality => new Promise((resolve, reject) => {
                canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('Gambar gagal dikompres. Pilih gambar lain.')), 'image/jpeg', quality);
            });
            let blob;
            for (const quality of [0.85, 0.75, 0.65, 0.55]) {
                blob = await encode(quality);
                if (blob.size <= MB) break;
            }
            if (blob.size > MB) throw new Error('Hasil kompresi masih lebih dari 1 MB. Pilih gambar dengan resolusi lebih kecil.');
            if (scale === 1 && file.size <= blob.size && file.size <= MB) return file;
            return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: file.lastModified });
        } finally {
            URL.revokeObjectURL(sourceUrl);
        }
    }

    async function prepare() {
        const current = ++version;
        clearPreview();
        input.setCustomValidity('');
        input.removeAttribute('aria-invalid');
        status.textContent = '';
        const file = input.files[0];
        if (!file) return;
        try {
            if (file.size > 5 * MB) throw new Error('Ukuran file maksimal 5 MB. Pilih berkas yang lebih kecil.');
            const extension = file.name.split('.').pop().toLowerCase();
            if (!['pdf', 'jpg', 'jpeg', 'png'].includes(extension)) throw new Error('Gunakan berkas PDF, JPG, atau PNG.');
            const isImage = extension !== 'pdf';
            if (isImage && !['image/jpeg', 'image/png'].includes(file.type)) throw new Error('Gunakan gambar JPG atau PNG yang valid.');
            input.setCustomValidity('Gambar sedang diproses. Tunggu hingga preview muncul.');
            status.textContent = isImage ? 'Mengompres gambar…' : 'Menyiapkan PDF…';
            const ready = isImage ? await compress(file) : file;
            if (current !== version) return;
            if (ready !== file) {
                const transfer = new DataTransfer();
                transfer.items.add(ready);
                input.files = transfer.files;
            }
            name.textContent = ready.name;
            preview.hidden = false;
            if (isImage) {
                previewUrl = URL.createObjectURL(ready);
                image.src = previewUrl;
                image.hidden = false;
            }
            status.textContent = isImage
                ? `Siap dikirim: ${size(file.size)} → ${size(ready.size)}. Periksa agar bukti tetap terbaca.`
                : `PDF siap dikirim · ${size(ready.size)}.`;
            input.setCustomValidity('');
        } catch (error) {
            if (current !== version) return;
            status.textContent = error.message;
            input.setCustomValidity(error.message);
            input.setAttribute('aria-invalid', 'true');
            // Keep the remove action available for rejected optional attachments.
            name.textContent = file.name;
            preview.hidden = false;
        }
    }

    input.addEventListener('change', prepare);
    remove.addEventListener('click', () => {
        input.value = '';
        prepare();
        input.focus();
    });
    window.addEventListener('pageshow', () => { if (input.files.length) prepare(); });
})();
