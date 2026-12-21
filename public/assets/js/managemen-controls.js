function pemegangSahamForm(security = {}, record = {}) {
    return {
        csrf: security.hash || '',
        csrfName: security.name || '',
        imageSize: '',
        message: '',
        imageFile: null,
        imageUrl: record.photoUrl || '',
        saving: false,
        cropper: null,
        form: {
            role: '',
            jabatan: '',
            nama: record.name || '',
            kewarganegaraan: '',
            tempat_lahir: '',
            tanggal_lahir: '',
            pendidikan: [''],
            pengalaman_kerja: [''],
            pelatihan: ['']
        },

        handleFile(event) {
            const file = event.target.files[0];
            if (!file) return;

            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 5 * 1024 * 1024) {
                this.message = 'Gunakan JPG, PNG, atau WEBP maksimal 5 MB.';
                event.target.value = '';
                return;
            }
            this.message = '';
            this.imageFile = null;
            this.imageSize = '';
            if (this.cropper) { this.cropper.destroy(); this.cropper = null; }
            if (this.imageUrl.startsWith('blob:')) URL.revokeObjectURL(this.imageUrl);
            this.imageUrl = URL.createObjectURL(file);

            this.$nextTick(() => {
                this.cropper = new Cropper(this.$refs.image, {
                    aspectRatio: 3 / 4,
                    viewMode: 1,
                    autoCropArea: 1,
                });
            });
        },

        async cropImage() {
            if (!this.cropper) return this.imageFile;
            const canvas = this.cropper.getCroppedCanvas({
                maxWidth: 768,
                maxHeight: 1024,
                fillColor: '#ffffff',
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
            });
            if (!canvas) throw new Error('Foto tidak dapat diproses. Pilih ulang gambar.');
            let blob;
            for (const quality of [0.82, 0.72, 0.62, 0.52]) {
                blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
                if (!blob) throw new Error('Foto gagal dikompres. Pilih ulang gambar.');
                if (blob.size <= 512 * 1024) break;
            }
            if (blob.size > 1024 * 1024) throw new Error('Foto masih terlalu besar setelah dikompres. Gunakan gambar lain.');
            const name = this.form.nama.trim().replace(/[^a-zA-Z0-9_-]+/g, '_') || 'profil';
            this.imageFile = new File([blob], `${name}.jpg`, { type: 'image/jpeg' });
            this.cropper.destroy();
            this.cropper = null;
            if (this.imageUrl.startsWith('blob:')) URL.revokeObjectURL(this.imageUrl);
            this.imageUrl = URL.createObjectURL(blob);
            this.imageSize = `Ukuran setelah kompresi: ${Math.ceil(blob.size / 1024)} KB`;
            return this.imageFile;
        },

        resetImage() {
            this.imageFile = null;
            this.imageSize = '';
            if (this.imageUrl.startsWith('blob:')) URL.revokeObjectURL(this.imageUrl);
            this.imageUrl = '';
            if (this.cropper) {
                this.cropper.destroy();
                this.cropper = null;
            }
            this.$refs.fileInput.value = null;
        },

        addField(field) {
            this.form[field].push('');
        },

        removeField(field, index) {
            this.form[field].splice(index, 1);
        },
        deleteDocument(id) {
            if (!confirm("Yakin ingin menghapus baris ini?")) return;

            fetch(`/managemen/delete/${id}`, {
                    method: "DELETE",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                    },
                })
                .then((res) => res.json())
                .then((data) => {
                    if (data.status === "success") {
                        location.reload()
                    } else {
                        alert(data.message);
                    }
                })
                .catch((err) => alert("Terjadi kesalahan: " + err));
        },

        async submitForm() {
            if (this.saving) return;
            this.saving = true;
            try {
                if (record.photoOnly && !this.cropper && !this.imageFile) throw new Error('Pilih foto baru terlebih dahulu.');
                await this.cropImage();

                let formData = new FormData();
                formData.append(this.csrfName, this.csrf);

                if (this.imageFile) {
                    formData.append('image', this.imageFile);
                }

                for (const key in this.form) {
                    if (Array.isArray(this.form[key])) {
                        this.form[key].forEach(v => formData.append(key + '[]', v));
                    } else {
                        formData.append(key, this.form[key]);
                    }
                }

                const res = await fetch(record.uploadUrl || '/managemen/store', {
                    method: 'POST',
                    body: formData
                });

                const result = await res.json();

                if (result.csrf) this.csrf = result.csrf;
                if (result.status !== 'success') {
                    this.message = result.message || 'Data gagal disimpan.';
                    return;
                }
                if (result.status === 'success') {
                    this.message = result.message;
                    this.csrf = result.csrf;
                    this.resetImage();
                    this.form = {
                        role: '',
                        jabatan: '',
                        nama: '',
                        kewarganegaraan: '',
                        tempat_lahir: '',
                        tanggal_lahir: '',
                        pendidikan: [''],
                        pengalaman_kerja: [''],
                        pelatihan: ['']
                    };

                    setTimeout(() => {
                        if (record.returnUrl) window.location.assign(record.returnUrl);
                        else history.back();
                    }, 1000);
                }
            } catch (err) {
                this.message = err.message || 'Terjadi kesalahan saat menyimpan';
            } finally {
                this.saving = false;
            }
        }
    }
}