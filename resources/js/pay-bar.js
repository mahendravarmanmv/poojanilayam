/* Phones: a bar with the amount and the pay button, shown while the page's own pay button is still further down.
   Markup: <div class="pd-bar fixed-bottom d-lg-none" data-pay-bar="selector of the page's own button"> */
document.querySelectorAll('[data-pay-bar]').forEach(bar => {
    const main = document.querySelector(bar.dataset.payBar);
    if (!main || !('IntersectionObserver' in window)) return;
    new IntersectionObserver(([entry]) => {
        const show = !entry.isIntersecting && entry.boundingClientRect.top > 0 && getComputedStyle(bar).display !== 'none';
        bar.classList.toggle('is-visible', show);
        document.body.classList.toggle('pd-bar-on', show);
    }).observe(main);
});
