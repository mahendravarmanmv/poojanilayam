/* PoojaGo Store: cart, wishlist, gallery, delivery check and filters.
   Everything is progressive: pages work without JS, these handlers add instant feedback. */
(() => {
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const root = document.querySelector('[data-store]');
    if (!root) return;

    const urls = {
        login: root.dataset.loginUrl,
        cartAdd: root.dataset.cartAddUrl,
        cartUpdate: root.dataset.cartUpdateUrl,
        cartRemove: root.dataset.cartRemoveUrl,
        cartPage: root.dataset.cartUrl,
        checkout: root.dataset.checkoutUrl,
        wishAdd: root.dataset.wishlistAddUrl,
        wishRemove: root.dataset.wishlistRemoveUrl,
        serviceability: root.dataset.serviceabilityUrl,
    };
    const authed = root.dataset.authenticated === '1';

    async function send(url, method, body) {
        const response = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'same-origin',
        });
        if (response.status === 401 || response.status === 419) {
            window.location.href = urls.login;
            throw new Error('auth');
        }
        let data = {};
        try { data = await response.json(); } catch (e) { /* non-JSON error page */ }
        if (!response.ok || data.success === false) {
            const message = data.message || Object.values(data.errors || {})?.[0]?.[0] || 'Something went wrong. Please try again.';
            throw Object.assign(new Error(message), { data });
        }
        return data;
    }

    /* Toasts ------------------------------------------------------------- */
    function toast(message, type = 'success', action = null) {
        let wrap = document.querySelector('.st-toast-wrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.className = 'st-toast-wrap';
            wrap.setAttribute('aria-live', 'polite');
            document.body.appendChild(wrap);
        }
        const el = document.createElement('div');
        el.className = `toast st-toast show align-items-center text-bg-${type === 'error' ? 'danger' : 'dark'} mb-2`;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        const body = document.createElement('div');
        body.className = 'd-flex align-items-center gap-3 p-3';
        const text = document.createElement('div');
        text.className = 'small flex-grow-1';
        text.textContent = message;
        body.appendChild(text);
        if (action) {
            const link = document.createElement('a');
            link.href = action.href;
            link.className = 'btn btn-sm st-btn st-btn-gold py-1 px-2';
            link.textContent = action.label;
            body.appendChild(link);
        }
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close btn-close-white';
        close.setAttribute('aria-label', 'Close');
        close.addEventListener('click', () => el.remove());
        body.appendChild(close);
        el.appendChild(body);
        wrap.appendChild(el);
        setTimeout(() => el.remove(), 5000);
    }

    function setCartCount(count) {
        document.querySelectorAll('[data-cart-count]').forEach(node => { node.textContent = String(count ?? 0); });
    }

    function busy(button, on) {
        if (!button) return;
        if (on) {
            button.dataset.label = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border st-spinner me-2" aria-hidden="true"></span><span>Please wait</span>';
        } else {
            button.disabled = false;
            if (button.dataset.label) button.innerHTML = button.dataset.label;
        }
    }

    /* Quantity steppers --------------------------------------------------- */
    document.addEventListener('click', event => {
        const step = event.target.closest('[data-qty-step]');
        if (!step) return;
        const wrap = step.closest('.st-qty');
        const input = wrap?.querySelector('input');
        if (!input) return;
        const min = Number(input.min || 1);
        const max = Number(input.max || 999);
        const next = Math.min(max, Math.max(min, Number(input.value || min) + Number(step.dataset.qtyStep)));
        if (next !== Number(input.value)) {
            input.value = next;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        syncSteppers(wrap);
    });

    function syncSteppers(wrap) {
        const input = wrap.querySelector('input');
        wrap.querySelector('[data-qty-step="-1"]')?.toggleAttribute('disabled', Number(input.value) <= Number(input.min || 1));
        wrap.querySelector('[data-qty-step="1"]')?.toggleAttribute('disabled', Number(input.value) >= Number(input.max || 999));
    }
    document.querySelectorAll('.st-qty').forEach(syncSteppers);

    /* Add to cart / buy now ------------------------------------------------ */
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-add-to-cart]');
        if (!button || button.disabled) return;
        event.preventDefault();
        if (!authed) { window.location.href = urls.login; return; }

        const qtyInput = button.dataset.qtyInput ? document.querySelector(button.dataset.qtyInput) : null;
        const quantity = Math.max(1, Number(qtyInput?.value || 1));
        const buyNow = button.hasAttribute('data-buy-now');
        busy(button, true);
        try {
            const data = await send(urls.cartAdd, 'POST', { product_id: Number(button.dataset.productId), quantity });
            setCartCount(data.cart_count);
            if (buyNow) { window.location.href = urls.checkout; return; }
            toast(data.message, 'success', { href: urls.cartPage, label: 'View cart' });
        } catch (error) {
            if (error.message !== 'auth') toast(error.message, 'error');
        } finally {
            if (!buyNow) busy(button, false);
        }
    });

    /* Wishlist --------------------------------------------------------------- */
    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-wishlist]');
        if (!button) return;
        event.preventDefault();
        if (!authed) { window.location.href = urls.login; return; }
        const active = button.getAttribute('aria-pressed') === 'true';
        button.disabled = true;
        try {
            const data = await send(active ? urls.wishRemove : urls.wishAdd, active ? 'DELETE' : 'POST', { product_id: Number(button.dataset.productId) });
            // Every heart of this product on the page (e.g. photo + buy box) follows.
            document.querySelectorAll(`[data-wishlist][data-product-id="${button.dataset.productId}"]`).forEach(heart => {
                heart.classList.toggle('is-active', !active);
                heart.setAttribute('aria-pressed', active ? 'false' : 'true');
                heart.setAttribute('aria-label', active ? 'Save to wishlist' : 'Remove from wishlist');
                heart.querySelector('i')?.classList.toggle('bi-heart', active);
                heart.querySelector('i')?.classList.toggle('bi-heart-fill', !active);
            });
            const card = button.closest('[data-wishlist-card]');
            if (active && card) {
                card.remove();
                if (!document.querySelector('[data-wishlist-card]')) window.location.reload();
            }
            toast(data.message);
        } catch (error) {
            if (error.message !== 'auth') toast(error.message, 'error');
        } finally {
            button.disabled = false;
        }
    });

    /* Cart page --------------------------------------------------------------- */
    const cartPage = document.querySelector('[data-cart-page]');
    if (cartPage) {
        const applySummary = summary => {
            if (!summary) return;
            ['subtotal', 'tax', 'shipping', 'total'].forEach(key => {
                cartPage.querySelectorAll(`[data-summary="${key}"]`).forEach(node => { node.textContent = summary[key]; });
            });
            const freeNote = cartPage.querySelector('[data-free-shipping-note]');
            if (freeNote) {
                freeNote.classList.toggle('d-none', !summary.amount_to_free_shipping);
                const amount = freeNote.querySelector('[data-free-shipping-amount]');
                if (amount && summary.amount_to_free_shipping) amount.textContent = summary.amount_to_free_shipping;
            }
            Object.entries(summary.lines || {}).forEach(([id, line]) => {
                const row = cartPage.querySelector(`[data-cart-item="${id}"]`);
                if (!row) return;
                row.querySelector('[data-line-subtotal]').textContent = line.line_subtotal;
                const problem = row.querySelector('[data-line-problem]');
                row.classList.toggle('has-problem', !!line.problem);
                if (problem) { problem.textContent = line.problem || ''; problem.classList.toggle('d-none', !line.problem); }
            });
            const checkout = cartPage.querySelector('[data-checkout-button]');
            if (checkout) {
                checkout.classList.toggle('disabled', !!summary.has_problems);
                checkout.setAttribute('aria-disabled', summary.has_problems ? 'true' : 'false');
            }
            cartPage.querySelector('[data-problem-note]')?.classList.toggle('d-none', !summary.has_problems);
        };

        cartPage.addEventListener('change', async event => {
            const input = event.target.closest('[data-cart-qty]');
            if (!input) return;
            const row = input.closest('[data-cart-item]');
            const previous = input.dataset.previous || input.defaultValue;
            row.classList.add('is-busy');
            try {
                const data = await send(urls.cartUpdate, 'PATCH', { item_id: Number(row.dataset.cartItem), quantity: Number(input.value) });
                input.dataset.previous = input.value;
                setCartCount(data.cart_count);
                applySummary(data.summary);
            } catch (error) {
                input.value = previous;
                toast(error.message, 'error');
            } finally {
                row.classList.remove('is-busy');
                syncSteppers(input.closest('.st-qty'));
            }
        });

        cartPage.addEventListener('click', async event => {
            const remove = event.target.closest('[data-cart-remove]');
            if (!remove) return;
            const row = remove.closest('[data-cart-item]');
            row.classList.add('is-busy');
            try {
                const data = await send(urls.cartRemove, 'DELETE', { item_id: Number(row.dataset.cartItem) });
                setCartCount(data.cart_count);
                row.remove();
                if (!cartPage.querySelector('[data-cart-item]')) { window.location.reload(); return; }
                applySummary(data.summary);
                const countLabel = cartPage.querySelector('[data-cart-item-count]');
                if (countLabel) countLabel.textContent = `${data.cart_count} item${data.cart_count === 1 ? '' : 's'}`;
                toast(data.message);
            } catch (error) {
                row.classList.remove('is-busy');
                toast(error.message, 'error');
            }
        });
    }

    /* Product gallery ---------------------------------------------------------- */
    const mainImage = document.querySelector('[data-gallery-main]');
    document.querySelectorAll('[data-gallery-thumb]').forEach(thumb => {
        thumb.addEventListener('click', () => {
            if (!mainImage) return;
            mainImage.src = thumb.dataset.src;
            mainImage.alt = thumb.dataset.alt || mainImage.alt;
            document.querySelectorAll('[data-gallery-thumb]').forEach(t => { t.classList.toggle('is-active', t === thumb); t.setAttribute('aria-current', t === thumb ? 'true' : 'false'); });
        });
    });

    /* Delivery check ------------------------------------------------------------ */
    document.querySelectorAll('[data-pincode-form]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const input = form.querySelector('input');
            const result = form.parentElement.querySelector('[data-pincode-result]');
            const button = form.querySelector('button');
            busy(button, true);
            try {
                const response = await fetch(urls.serviceability, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ pincode: input.value }),
                });
                const data = await response.json();
                const ok = response.ok && data.serviceable;
                result.className = `small mt-2 ${ok ? 'text-success' : 'text-danger'}`;
                result.textContent = ok
                    ? [data.message, data.estimate, data.cod_available ? 'Cash on Delivery available.' : 'Online payment only.'].filter(Boolean).join(' ')
                    : (data.message || data.errors?.pincode?.[0] || 'Please enter a valid pincode.');
            } catch (error) {
                result.className = 'small mt-2 text-danger';
                result.textContent = 'Could not check delivery right now. Please try again.';
            } finally {
                busy(button, false);
            }
        });
    });

    /* Filters: submit on change ------------------------------------------------- */
    document.querySelectorAll('[data-autosubmit]').forEach(form => {
        form.addEventListener('change', event => {
            if (event.target.matches('input[type="number"], input[type="search"]')) return;
            form.requestSubmit ? form.requestSubmit() : form.submit();
        });
    });

    /* Grid / list layout toggle (remembered on this device) --------------------- */
    const grid = document.querySelector('[data-product-grid]');
    const viewButtons = document.querySelectorAll('[data-view]');
    if (grid && viewButtons.length) {
        const applyView = view => {
            grid.classList.toggle('is-list', view === 'list');
            viewButtons.forEach(btn => {
                const on = btn.dataset.view === view;
                btn.classList.toggle('is-active', on);
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        };
        let saved = 'grid';
        try { saved = localStorage.getItem('storeView') === 'list' ? 'list' : 'grid'; } catch (e) { /* storage blocked */ }
        applyView(saved);
        viewButtons.forEach(btn => btn.addEventListener('click', () => {
            applyView(btn.dataset.view);
            try { localStorage.setItem('storeView', btn.dataset.view); } catch (e) { /* storage blocked */ }
        }));
    }
})();
