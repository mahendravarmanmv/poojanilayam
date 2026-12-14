/*
 * Policy pages (Terms, Privacy, Refund, Shipping, Disclaimer): contents menu helpers.
 * Bootstrap's ScrollSpy (data-bs-spy) highlights the active section; this file
 * shows its title in the phone "Contents" bar, closes the phone contents sheet
 * before jumping to a section, and wires the Print button.
 */
const page = document.querySelector('[data-lg-page]');

if (page) {
    const current = page.querySelector('[data-lg-current]');
    const panel = document.getElementById('lgTocPanel');
    const spy = page.querySelector('[data-bs-spy="scroll"]');

    spy?.addEventListener('activate.bs.scrollspy', (event) => {
        const label = event.relatedTarget?.querySelector('span:last-child');
        if (current && label) current.textContent = label.textContent;
    });

    page.querySelectorAll('[data-lg-link]').forEach((link) => {
        link.addEventListener('click', (event) => {
            // Only the phone/tablet sheet needs closing first; on desktop the menu is a plain sidebar.
            if (!panel || !panel.classList.contains('show')) return;
            event.preventDefault();
            const target = document.querySelector(link.getAttribute('href'));
            panel.addEventListener('hidden.bs.offcanvas', () => {
                target?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                history.replaceState(null, '', link.getAttribute('href'));
            }, { once: true });
            panel.querySelector('[data-bs-dismiss="offcanvas"]')?.click();
        });
    });

    // Phone policy switcher scrolls sideways: bring the current policy's pill into view.
    const switcher = page.querySelector('.lg-switch');
    const activePill = switcher?.querySelector('.is-active');
    if (switcher && activePill) {
        switcher.scrollLeft += activePill.getBoundingClientRect().left - switcher.getBoundingClientRect().left - 12;
    }

    page.querySelector('[data-lg-print]')?.addEventListener('click', () => window.print());
}
