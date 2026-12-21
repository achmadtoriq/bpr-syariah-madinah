(() => {
    'use strict';
    for (const form of document.querySelectorAll('form[data-user-save]')) {
        const button = form.querySelector('button[type="submit"]');
        const original = button.innerHTML;
        let saving = false;
        form.addEventListener('submit', event => {
            if (saving) { event.preventDefault(); return; }
            const password = form.querySelector('input[name="password"]');
            const confirm = form.querySelector('input[name="password_confirm"]');
            if (password && confirm && password.value !== confirm.value) {
                event.preventDefault();
                confirm.setCustomValidity('Konfirmasi password harus sama.');
                confirm.reportValidity();
                return;
            }
            saving = true;
            button.disabled = true;
            button.textContent = 'Menyimpan…';
            form.setAttribute('aria-busy', 'true');
        });
        const confirm = form.querySelector('input[name="password_confirm"]');
        if (confirm) {
            for (const field of form.querySelectorAll('input[type="password"]')) field.addEventListener('input', () => confirm.setCustomValidity(''));
        }
        window.addEventListener('pageshow', () => {
            saving = false;
            button.disabled = button.hasAttribute('data-permanent-disabled');
            button.innerHTML = original;
            form.removeAttribute('aria-busy');
        });
    }
    for (const generator of document.querySelectorAll('[data-generate-temporary-password]')) {
        generator.addEventListener('click', () => {
            const form = generator.closest('form');
            const password = form.querySelector('input[name="password"]');
            const confirm = form.querySelector('input[name="password_confirm"]');
            const bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            const temporary = Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('');
            password.value = confirm.value = temporary;
            password.type = confirm.type = 'text';
            confirm.setCustomValidity('');
            form.querySelector('[data-temporary-password-note]').textContent = 'Password sementara ditampilkan di atas. Salin dan sampaikan secara privat sebelum menyimpan.';
        });
    }
})();
