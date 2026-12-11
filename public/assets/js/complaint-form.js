(() => {
    'use strict';
    for (const id of ['complaint-form', 'complaint-recovery-form']) {
    const form = document.getElementById(id);
    if (!form) continue;
    const error = document.getElementById(id === 'complaint-form' ? 'complaint-submit-error' : 'complaint-recovery-submit-error');
    const submit = form.querySelector('button[type="submit"]');
    let sending = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending) return;
        sending = true;
        submit.disabled = true;
        form.setAttribute('aria-busy', 'true');
        error.hidden = true;
        try {
            const url = new URL(form.dataset.csrfUrl || form.action, window.location.href);
            if (!form.dataset.csrfUrl) url.pathname = url.pathname.replace(/\/$/, '') + '/csrf';
            url.search = '';
            url.hash = '';
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('Token refresh failed');
            const token = await response.json();
            if (typeof token.name !== 'string' || typeof token.hash !== 'string' || !token.hash) throw new Error('Invalid token');
            // Only replace the existing hidden CSRF field, never a user-entered field.
            const field = Array.from(form.querySelectorAll('input[type="hidden"]')).find(input => input.name === token.name);
            if (!field) throw new Error('CSRF field missing');
            field.value = token.hash;
            // Native validation has already run before this submit event; keep multipart upload intact.
            HTMLFormElement.prototype.submit.call(form);
        } catch (_) {
            error.textContent = 'Formulir belum terkirim. Koneksi untuk memverifikasi keamanan belum berhasil. Silakan coba kirim kembali; data Anda masih ada di formulir.';
            error.hidden = false;
            error.scrollIntoView({ block: 'center', behavior: 'smooth' });
            sending = false;
            submit.disabled = false;
            form.removeAttribute('aria-busy');
        }
    });
    window.addEventListener('pageshow', () => {
        sending = false;
        submit.disabled = false;
        form.removeAttribute('aria-busy');
    });
    }
})();
