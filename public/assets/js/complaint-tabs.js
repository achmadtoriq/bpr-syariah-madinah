(() => {
    'use strict';
    const tablist = document.querySelector('[data-complaint-tabs]');
    if (!tablist) return;
    const tabs = Array.from(tablist.querySelectorAll('a'));
    const panels = tabs.map(tab => document.getElementById(tab.hash.slice(1)));
    if (panels.some(panel => !panel)) return;

    function activate(index) {
        tabs.forEach((tab, i) => {
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            panels[i].hidden = i !== index;
        });
    }

    function revealHash() {
        const id = window.location.hash.slice(1);
        const target = document.getElementById(id);
        const index = panels.findIndex(panel => panel === target || (target && panel.contains(target)));
        if (index < 0) return;
        activate(index);
        target.scrollIntoView({ block: 'start' });
    }

    tablist.setAttribute('role', 'tablist');
    tabs.forEach((tab, index) => {
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panels[index].id);
        panels[index].setAttribute('role', 'tabpanel');
        panels[index].setAttribute('aria-labelledby', tab.id);
        panels[index].tabIndex = 0;
        tab.addEventListener('click', event => {
            event.preventDefault();
            activate(index);
            window.history.replaceState(null, '', tab.hash);
        });
        tab.addEventListener('keydown', event => {
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = tabs.length - 1;
            else return;
            event.preventDefault();
            tabs[next].click();
            tabs[next].focus();
        });
    });
    activate(0);
    revealHash();
    window.addEventListener('hashchange', revealHash);
    // Reveal a form even when its anchor is clicked again while its panel is hidden.
    document.querySelectorAll('.complaint-actions a[href^="#"]').forEach(link => {
        link.addEventListener('click', () => activate(0));
    });
})();
