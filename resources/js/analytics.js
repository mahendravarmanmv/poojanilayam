/*
 * Google Analytics 4 (visitor statistics).
 * Runs only when the layout prints <meta name="pg-analytics">, i.e. when GA4_MEASUREMENT_ID is set.
 * Google's script is requested after the page has loaded and the browser is idle, so it never
 * delays the page. Query strings are not sent (they can hold emails or tokens), except campaign tags.
 */
const OFF_KEY = 'pg-analytics-off';
const CAMPAIGN_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id', 'gclid', 'gbraid', 'wbraid'];
// Visitors from these countries get no analytics cookies (their law needs a prior opt-in).
const NO_COOKIE_REGIONS = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE', 'IS', 'LI', 'NO', 'GB', 'CH'];

const meta = document.querySelector('meta[name="pg-analytics"]');

const isOff = () => {
    try {
        return localStorage.getItem(OFF_KEY) === '1';
    } catch {
        return false;
    }
};

const cleanReferrer = () => {
    try {
        const url = new URL(document.referrer);
        // Our own pages: the address may hold an order number or token, so report only the site.
        return url.origin === window.location.origin ? `${url.origin}/` : `${url.origin}${url.pathname}`;
    } catch {
        return '';
    }
};

const pageLocation = () => {
    const kept = new URLSearchParams();
    new URLSearchParams(window.location.search).forEach((value, key) => {
        if (CAMPAIGN_KEYS.includes(key)) kept.set(key, value);
    });
    const query = kept.toString();
    return window.location.origin + meta.dataset.path + (query ? `?${query}` : '');
};

const start = () => {
    const id = meta.content;
    window.dataLayer = window.dataLayer || [];
    function gtag() { window.dataLayer.push(arguments); } // gtag.js needs the Arguments object itself

    const noAds = { ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' };
    gtag('consent', 'default', { ...noAds, analytics_storage: 'granted' });
    gtag('consent', 'default', { ...noAds, analytics_storage: 'denied', region: NO_COOKIE_REGIONS });
    gtag('js', new Date());

    const page = {
        page_location: pageLocation(),
        page_referrer: cleanReferrer(),
        allow_google_signals: false,
        allow_ad_personalization_signals: false,
    };
    // Pages about one order or booking: their title can hold its number.
    if (meta.dataset.path.includes('{')) page.page_title = meta.dataset.path;
    gtag('set', page);
    gtag('config', id);

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
    document.head.appendChild(script);
};

if (meta && !isOff() && !navigator.globalPrivacyControl) {
    const whenIdle = () => (window.requestIdleCallback
        ? window.requestIdleCallback(start, { timeout: 3000 })
        : window.setTimeout(start, 1000));

    if (document.readyState === 'complete') whenIdle();
    else window.addEventListener('load', whenIdle, { once: true });
}

/* Privacy Policy page: switch visitor statistics off or on in this browser. */
const toggle = document.querySelector('[data-analytics-toggle]');

if (toggle) {
    const state = document.querySelector('[data-analytics-state]');
    const show = () => {
        const off = isOff();
        toggle.textContent = off ? 'Turn visitor statistics on' : 'Turn visitor statistics off';
        if (state) state.textContent = off ? 'Off in this browser.' : 'On in this browser.';
    };

    toggle.addEventListener('click', () => {
        try {
            if (isOff()) {
                localStorage.removeItem(OFF_KEY);
            } else {
                localStorage.setItem(OFF_KEY, '1');
                if (meta) window[`ga-disable-${meta.content}`] = true;
                // Remove the cookies Google Analytics has already set (host and parent domain).
                const parent = window.location.hostname.replace(/^www\./, '');
                document.cookie.split(';').map((cookie) => cookie.split('=')[0].trim())
                    .filter((name) => name === '_ga' || name.startsWith('_ga_'))
                    .forEach((name) => {
                        document.cookie = `${name}=; Max-Age=0; path=/`;
                        document.cookie = `${name}=; Max-Age=0; path=/; domain=.${parent}`;
                    });
            }
        } catch {
            // Storage is blocked in this browser: nothing can be remembered.
        }
        show();
    });
    show();
}
