(() => {
    'use strict';
    const message = document.getElementById('complaint-message');
    const counter = document.getElementById('complaint-message-count');
    if (message && counter) {
        const updateCount = () => {
            counter.textContent = `${message.value.length.toLocaleString('id-ID')} / ${message.maxLength.toLocaleString('id-ID')} karakter`;
        };
        message.addEventListener('input', updateCount);
        window.addEventListener('pageshow', updateCount);
        updateCount();
    }
    for (const id of ['complaint-form', 'complaint-recovery-form']) {
    const form = document.getElementById(id);
    if (!form) continue;
    const error = document.getElementById(id === 'complaint-form' ? 'complaint-submit-error' : 'complaint-recovery-submit-error');
    const submit = form.querySelector('button[type="submit"]');
    const originalButton = submit.innerHTML;
    const loading = id === 'complaint-form' ? document.getElementById('complaint-loading') : null;
    if (loading) loading.addEventListener('cancel', event => event.preventDefault());
    function setBusy(busy) {
        submit.disabled = busy;
        if (busy) {
            form.setAttribute('aria-busy', 'true');
            submit.textContent = 'Mengirim…';
            if (loading && !loading.open) loading.showModal();
        } else {
            form.removeAttribute('aria-busy');
            submit.innerHTML = originalButton;
            if (loading && loading.open) loading.close();
        }
    }
    let sending = false;
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending) return;
        sending = true;
        setBusy(true);
        error.hidden = true;
        try {
            const url = new URL(form.dataset.csrfUrl || form.action, window.location.href);
            if (!form.dataset.csrfUrl) url.pathname = url.pathname.replace(/\/$/, '') + '/csrf';
            url.search = '';
            url.hash = '';
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                signal: typeof AbortSignal !== 'undefined' && AbortSignal.timeout ? AbortSignal.timeout(20000) : undefined,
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
            sending = false;
            setBusy(false);
            error.textContent = 'Formulir belum terkirim. Koneksi untuk memverifikasi keamanan belum berhasil. Silakan coba kirim kembali; data Anda masih ada di formulir.';
            error.hidden = false;
            error.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    });
    window.addEventListener('pageshow', () => {
        sending = false;
        setBusy(false);
    });
    }
})();
