(() => {
    'use strict';
    const mode = document.getElementById('wbs-mode');
    const identity = document.getElementById('wbs-identity');
    if (mode && identity) {
        const sync = () => {
            const anonymous = mode.value === 'anonymous';
            identity.hidden = anonymous;
            identity.disabled = anonymous;
            document.getElementById('wbs-name').required = !anonymous;
        };
        mode.addEventListener('change', sync);
        window.addEventListener('pageshow', sync);
        sync();
    }
    const copy = document.getElementById('wbs-copy');
    if (copy) copy.addEventListener('click', async () => {
        const input = document.getElementById('wbs-tracking-url');
        const status = document.getElementById('wbs-copy-status');
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = 'Tautan disalin. Simpan di tempat yang aman.';
        } catch (_) {
            input.focus();
            input.select();
            status.textContent = 'Salin tautan dari kolom di atas secara manual.';
        }
    });
})();
