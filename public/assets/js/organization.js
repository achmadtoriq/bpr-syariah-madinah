(() => {
    'use strict';
    const panel = document.querySelector('[data-organization-panel]');
    const dialog = document.querySelector('[data-org-dialog]');
    if (!panel || !dialog) return;
    const viewport = panel.querySelector('.org-scroll');
    const chart = panel.querySelector('.org-chart');
    const expand = panel.querySelector('[data-org-expand]');
    const close = panel.querySelector('[data-org-close]');
    const placeholder = document.createComment('organization panel');
    panel.before(placeholder);
    let previousOverflow = '';
    let frame = 0;

    function fit() {
        const width = viewport.clientWidth;
        if (!width) return;
        const padding = dialog.open ? 12 : 16;
        const widthScale = Math.max(0, width - padding * 2) / 1240;
        const scale = dialog.open
            ? Math.min(widthScale, Math.max(0, viewport.clientHeight - padding * 2) / 1080, 1.5)
            : Math.min(widthScale, 1);
        if (!dialog.open) viewport.style.height = `${1080 * scale + padding * 2}px`;
        chart.style.transform = `translate(${(width - 1240 * scale) / 2}px, ${dialog.open ? (viewport.clientHeight - 1080 * scale) / 2 : padding}px) scale(${scale})`;
    }

    function scheduleFit() {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(fit);
    }

    expand.addEventListener('click', () => {
        if (dialog.open) return;
        previousOverflow = document.documentElement.style.overflow;
        dialog.append(panel);
        viewport.style.height = '';
        dialog.showModal();
        document.documentElement.style.overflow = 'hidden';
        close.focus();
        scheduleFit();
    });
    close.addEventListener('click', () => dialog.close());
    // The native dialog also closes on Escape and keeps keyboard focus inside.
    dialog.addEventListener('close', () => {
        placeholder.after(panel);
        document.documentElement.style.overflow = previousOverflow;
        fit();
        expand.focus({ preventScroll: true });
    });
    new ResizeObserver(scheduleFit).observe(viewport);
    window.addEventListener('resize', scheduleFit);
    fit();
})();
