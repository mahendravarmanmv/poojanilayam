/*
 * Notification popup, shared by the store, pooja, priest and account pages.
 * pgToast('Link copied', { kind: 'link' })
 * Options: kind (success | error | saved | removed | link), detail (second line),
 * image (product photo), note + action {href, label} (bottom row).
 * Popups printed by the server ([data-pg-toast], account layout) get the same behaviour.
 * Text is always set with textContent: names and messages are never read as HTML.
 */
const ICONS = { error: 'bi-exclamation-lg', saved: 'bi-heart-fill', removed: 'bi-heart', link: 'bi-link-45deg' };
const CHECK = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" aria-hidden="true"><path class="pg-toast-check" d="M5 12.8l4.6 4.6L19.2 7.4"/></svg>';

const make = (tag, className, text) => {
    const el = document.createElement(tag);
    el.className = className;
    if (text) el.textContent = text;
    return el;
};

function dismiss(el) {
    if (el.classList.contains('is-leaving')) return;
    el.classList.add('is-leaving');
    setTimeout(() => el.remove(), 260);
}

/* Close button and a countdown that waits while the popup is hovered or focused. */
function arm(el) {
    let left = Number(el.dataset.pgToast) || 5000;
    let started = 0;
    let timer = null;
    const run = () => {
        if (timer) return;
        started = Date.now();
        timer = setTimeout(() => dismiss(el), left);
        el.classList.remove('is-paused');
    };
    const pause = () => {
        if (!timer) return;
        clearTimeout(timer);
        timer = null;
        left = Math.max(1200, left - (Date.now() - started));
        el.classList.add('is-paused');
    };
    const resume = () => { if (!el.matches(':hover') && !el.contains(document.activeElement)) run(); };
    el.addEventListener('pointerenter', pause);
    el.addEventListener('pointerleave', () => setTimeout(resume));
    el.addEventListener('focusin', pause);
    el.addEventListener('focusout', () => setTimeout(resume));
    el.querySelector('[data-pg-toast-close]')?.addEventListener('click', () => dismiss(el));
    run();
}

/* On wide screens the popup sits just under the header, wherever the header is right now. */
function place(wrap) {
    const header = document.getElementById('pgHeader');
    const bottom = header ? Math.max(0, header.getBoundingClientRect().bottom) : 0;
    wrap.style.setProperty('--pg-toast-top', `${Math.round(bottom)}px`);
}

let wrap = document.querySelector('.pg-toasts');
if (wrap) {
    place(wrap);
    wrap.querySelectorAll('[data-pg-toast]').forEach(arm);
} else {
    // Present from the start, so screen readers announce what is added to it.
    wrap = make('div', 'pg-toasts position-fixed d-grid gap-2');
    wrap.setAttribute('aria-live', 'polite');
    document.body.appendChild(wrap);
}

export function pgToast(title, { kind = 'success', detail = '', image = '', note = '', action = null } = {}) {
    const el = make('div', `pg-toast is-${kind} position-relative overflow-hidden rounded-4`);
    const life = kind === 'error' || action ? 7000 : 4000;
    el.dataset.pgToast = String(life);
    if (kind === 'error') el.setAttribute('role', 'alert');

    const row = make('div', 'd-flex align-items-center gap-3 p-3');
    const mark = make('span', 'pg-toast-mark rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0');
    if (ICONS[kind]) {
        const icon = make('i', `bi ${ICONS[kind]}`);
        icon.setAttribute('aria-hidden', 'true');
        mark.appendChild(icon);
    } else {
        mark.innerHTML = CHECK;
    }
    if (image) {
        const media = make('span', 'pg-toast-media position-relative flex-shrink-0');
        const photo = make('img', 'w-100 h-100 object-fit-cover rounded-3');
        photo.alt = '';
        photo.src = image;
        mark.classList.add('position-absolute');
        media.append(photo, mark);
        row.appendChild(media);
    } else {
        row.appendChild(mark);
    }

    const copy = make('div', 'flex-grow-1 lh-sm');
    copy.appendChild(make('div', 'pg-toast-title font-serif fw-semibold text-break', title));
    if (detail) copy.appendChild(make('div', 'pg-toast-detail small mt-1', detail));
    const close = make('button', 'pg-toast-close btn-close flex-shrink-0 align-self-start');
    close.type = 'button';
    close.setAttribute('aria-label', 'Close');
    close.dataset.pgToastClose = '';
    row.append(copy, close);
    el.appendChild(row);

    if (action) {
        const foot = make('div', 'pg-toast-foot d-flex align-items-center justify-content-between gap-3 px-3 py-2');
        foot.appendChild(make('span', 'pg-toast-detail small', note));
        const link = make('a', 'pg-toast-btn btn btn-sm rounded-3 d-inline-flex align-items-center px-3 fw-semibold text-nowrap flex-shrink-0', action.label);
        link.href = action.href;
        const arrow = make('i', 'bi bi-arrow-right ms-2');
        arrow.setAttribute('aria-hidden', 'true');
        link.appendChild(arrow);
        foot.appendChild(link);
        el.appendChild(foot);
    }
    const bar = make('span', `pg-toast-life position-absolute bottom-0 start-0 w-100${life > 4000 ? ' is-long' : ''}`);
    bar.setAttribute('aria-hidden', 'true');
    el.appendChild(bar);

    // One at a time: the newest message replaces the one before it.
    place(wrap);
    wrap.replaceChildren(el);
    arm(el);
    return el;
}

window.pgToast = pgToast; // for the small page scripts inside Blade views
