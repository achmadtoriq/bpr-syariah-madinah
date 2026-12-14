(() => {
    'use strict';
    const carousel = document.querySelector('[data-hero-slideshow]');
    if (!carousel) return;
    const slides = [...carousel.querySelectorAll('.madinah-hero__slide')];
    const dots = [...carousel.querySelectorAll('[data-hero-slide]')];
    const controls = carousel.querySelector('.madinah-hero__slide-controls');
    const toggle = carousel.querySelector('.madinah-hero__slide-toggle');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0;
    let paused = reducedMotion.matches;
    let hovered = false;
    let timer;

    const show = (index) => {
        const image = slides[index];
        // Keep the current photo visible if a replacement is not ready or failed.
        if (!image.complete || !image.naturalWidth) return;
        current = index;
        slides.forEach((slide, i) => {
            slide.classList.toggle('is-active', i === current);
            slide.setAttribute('aria-hidden', String(i !== current));
            dots[i].setAttribute('aria-pressed', String(i === current));
        });
    };
    const schedule = () => {
        window.clearInterval(timer);
        if (!paused && !hovered && !document.hidden) {
            timer = window.setInterval(() => show((current + 1) % slides.length), 6000);
        }
    };
    const update = () => {
        toggle.setAttribute('aria-label', paused ? 'Putar pergantian foto' : 'Jeda pergantian foto');
        toggle.textContent = paused ? 'Putar ▷' : 'Jeda Ⅱ';
        schedule();
    };
    dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); schedule(); }));
    toggle.addEventListener('click', () => { paused = !paused; update(); });
    carousel.addEventListener('mouseenter', () => { hovered = true; schedule(); });
    carousel.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    // Keyboard interaction stops rotation until the visitor explicitly resumes it.
    controls.addEventListener('focusin', (event) => {
        if (event.target.matches(':focus-visible')) { paused = true; update(); }
    });
    document.addEventListener('visibilitychange', schedule);
    reducedMotion.addEventListener('change', () => { paused = reducedMotion.matches; update(); });
    controls.hidden = false;
    update();
})();
