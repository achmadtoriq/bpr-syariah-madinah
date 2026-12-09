(() => {
    'use strict';

    const script = document.currentScript;
    const id = script?.dataset.measurementId;
    if (!/^G-[A-Z0-9]+$/.test(id || '') || window.madinahAnalyticsLoaded) return;
    if (!['bprsmadinahlamongan.co.id', 'www.bprsmadinahlamongan.co.id'].includes(window.location.hostname)) return;

    const page = new URL(script.dataset.pageUrl);
    page.search = '';
    page.hash = '';
    window.madinahAnalyticsLoaded = true;
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function () { window.dataLayer.push(arguments); };

    // Never forward inbound query parameters, fragments or a full referrer URL.
    let referrer = '';
    try { referrer = document.referrer ? new URL(document.referrer).origin : ''; } catch (_) {}
    window.gtag('js', new Date());
    window.gtag('config', id, {
        send_page_view: false,
        page_location: page.href,
        page_referrer: referrer,
        allow_google_signals: false,
        allow_ad_personalization_signals: false,
    });
    window.gtag('event', 'page_view', {
        send_to: id,
        page_location: page.href,
        page_referrer: referrer,
        page_title: document.title,
    });

    const track = (name, parameters = {}) => window.gtag('event', name, {
        send_to: id,
        page_path: page.pathname,
        ...parameters,
    });
    const usedCalculators = new Set();
    const calculatorUse = (element) => {
        const type = element.closest('[data-analytics-calculator]')?.dataset.analyticsCalculator;
        if (!['deposito', 'pembiayaan'].includes(type) || usedCalculators.has(type)) return;
        usedCalculators.add(type);
        track('calculator_use', { calculator_type: type });
    };

    document.addEventListener('click', (event) => {
        const element = event.target instanceof Element ? event.target : null;
        if (!element) return;
        if (element.closest('button')) calculatorUse(element);

        const action = element.closest('[data-analytics-contact]');
        if (action?.dataset.analyticsContact === 'whatsapp') {
            track('whatsapp_click');
            return;
        }

        const anchor = element.closest('a[href]');
        if (!anchor) return;
        let url;
        try { url = new URL(anchor.href, window.location.href); } catch (_) { return; }
        // Inspect the destination locally; never send link_url or link_text to GA.
        if (['wa.me', 'api.whatsapp.com', 'web.whatsapp.com'].includes(url.hostname)) {
            track('whatsapp_click');
        } else if (url.protocol === 'tel:') {
            track('phone_click');
        } else if (url.hostname === 'maps.google.com' || url.hostname === 'maps.app.goo.gl'
            || (['google.com', 'www.google.com'].includes(url.hostname) && url.pathname.startsWith('/maps'))) {
            track('directions_click');
        }
    }, true);

    document.addEventListener('change', (event) => {
        if (event.target instanceof Element && event.target.matches('input, select')) calculatorUse(event.target);
    }, true);

    const tag = document.createElement('script');
    tag.async = true;
    tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.appendChild(tag);
})();
