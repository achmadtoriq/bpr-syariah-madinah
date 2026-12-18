(() => {
    'use strict';
    const form = document.getElementById('complaint-update-form');
    const loading = document.getElementById('complaint-update-loading');
    if (!form || !loading) return;
    const button = form.querySelector('button[type="submit"]');
    const originalButton = button.innerHTML;
    let saving = false;

    loading.addEventListener('cancel', event => event.preventDefault());
    form.addEventListener('submit', event => {
        if (saving) {
            event.preventDefault();
            return;
        }
        // The browser runs required-field validation before this event.
        saving = true;
        button.disabled = true;
        button.textContent = 'Menyimpan…';
        form.setAttribute('aria-busy', 'true');
        loading.showModal();
        // Keep the normal POST and redirect, including the existing CSRF field.
    });

    window.addEventListener('pageshow', () => {
        saving = false;
        button.disabled = false;
        button.innerHTML = originalButton;
        form.removeAttribute('aria-busy');
        if (loading.open) loading.close();
    });
})();
