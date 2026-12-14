/*
 * Devotee account pages (views/frontend/account): toasts for saved changes,
 * print buttons, password show/hide + strength meter, and the profile photo
 * preview on Edit Profile.
 */
const page = document.querySelector('[data-ac-page]');

if (page) {
    // Toasts: shown on load, fade away after a few seconds or on close.
    document.querySelectorAll('[data-ac-toast]').forEach((toast) => {
        const hide = () => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        };
        toast.querySelector('[data-ac-toast-close]')?.addEventListener('click', hide);
        setTimeout(hide, 6000);
    });

    // Phone/tablet pill menu: bring the current page's pill into view.
    const pills = page.querySelector('.ac-pills');
    const activePill = pills?.querySelector('.active');
    if (pills && activePill) {
        pills.scrollLeft = activePill.offsetLeft - (pills.clientWidth - activePill.offsetWidth) / 2;
    }

    page.querySelectorAll('[data-ac-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    // Show / hide password.
    page.querySelectorAll('[data-ac-toggle-pw]').forEach((button) => {
        const input = document.getElementById(button.dataset.acTogglePw);
        if (!input) return;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.querySelector('i')?.classList.toggle('bi-eye', !show);
            button.querySelector('i')?.classList.toggle('bi-eye-slash', show);
        });
    });

    // Password strength (mirrors the server rules: 8+ chars, upper, lower, number, symbol).
    const strengthInput = page.querySelector('[data-ac-strength]');
    if (strengthInput) {
        const bar = page.querySelector('[data-ac-meter]');
        const label = page.querySelector('[data-ac-meter-label]');
        const rules = {
            length: (v) => v.length >= 8,
            case: (v) => /[a-z]/.test(v) && /[A-Z]/.test(v),
            number: (v) => /\d/.test(v),
            symbol: (v) => /[^A-Za-z0-9]/.test(v),
        };
        const names = ['', 'Weak', 'Fair', 'Good', 'Strong'];
        const update = () => {
            const value = strengthInput.value;
            let passed = 0;
            Object.entries(rules).forEach(([key, test]) => {
                const ok = test(value);
                passed += ok ? 1 : 0;
                page.querySelector(`[data-ac-rule="${key}"]`)?.classList.toggle('is-ok', ok);
            });
            const level = value ? Math.max(1, passed) : 0;
            if (bar) bar.dataset.level = String(level);
            if (label) label.textContent = level ? names[level] : '';
        };
        strengthInput.addEventListener('input', update);
        update();
    }

    // Profile photo preview and remove.
    const photoInput = page.querySelector('[data-ac-photo]');
    if (photoInput) {
        const preview = page.querySelector('[data-ac-photo-preview]');
        const initials = page.querySelector('[data-ac-photo-initials]');
        const removeFlag = page.querySelector('[data-ac-photo-remove-flag]');
        const removeBtn = page.querySelector('[data-ac-photo-remove]');
        const note = page.querySelector('[data-ac-photo-note]');

        const showImage = (src) => {
            preview.src = src;
            preview.classList.remove('d-none');
            initials?.classList.add('d-none');
            removeBtn?.classList.remove('d-none');
        };

        photoInput.addEventListener('change', () => {
            const file = photoInput.files?.[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                photoInput.value = '';
                if (note) note.textContent = 'That photo is larger than 2 MB. Please choose a smaller one.';
                note?.classList.add('text-danger');
                return;
            }
            note?.classList.remove('text-danger');
            if (note) note.textContent = file.name;
            if (removeFlag) removeFlag.value = '0';
            showImage(URL.createObjectURL(file));
        });

        removeBtn?.addEventListener('click', () => {
            photoInput.value = '';
            if (removeFlag) removeFlag.value = '1';
            preview.classList.add('d-none');
            preview.removeAttribute('src');
            initials?.classList.remove('d-none');
            removeBtn.classList.add('d-none');
            if (note) note.textContent = 'Photo will be removed when you save.';
        });
    }

    // ------------------------------------------------------------------
    // "Are you sure?" dialog for forms marked data-ac-confirm (remove address,
    // family member, wishlist item). Without Bootstrap it falls back to confirm().
    // ------------------------------------------------------------------
    const confirmModalEl = document.getElementById('acConfirmModal');
    let pendingForm = null;

    page.querySelectorAll('form[data-ac-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.acConfirmed === '1') {
                return;
            }
            event.preventDefault();
            const message = form.dataset.acConfirm || 'Are you sure?';
            const Modal = window.bootstrap?.Modal;

            if (!confirmModalEl || !Modal) {
                if (window.confirm(message)) {
                    form.dataset.acConfirmed = '1';
                    form.submit();
                }
                return;
            }

            pendingForm = form;
            confirmModalEl.querySelector('[data-ac-confirm-text]').textContent = message;
            Modal.getOrCreateInstance(confirmModalEl).show();
        });
    });

    confirmModalEl?.querySelector('[data-ac-confirm-ok]')?.addEventListener('click', (event) => {
        if (!pendingForm) {
            return;
        }
        event.currentTarget.disabled = true;
        pendingForm.dataset.acConfirmed = '1';
        pendingForm.submit();
    });

    confirmModalEl?.addEventListener('hidden.bs.modal', () => {
        pendingForm = null;
        confirmModalEl.querySelector('[data-ac-confirm-ok]').disabled = false;
    });

    // A dialog with form errors opens again after the page reloads.
    page.querySelectorAll('.modal[data-ac-open-modal]').forEach((modal) => {
        window.bootstrap?.Modal.getOrCreateInstance(modal).show();
    });

    // Disable a submit button once pressed, so a booking is not cancelled twice.
    page.querySelectorAll('.modal form').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('[type="submit"]').forEach((button) => {
                button.disabled = true;
            });
        });
    });

    // ------------------------------------------------------------------
    // Address form: states follow the country, cities load for the state.
    // ------------------------------------------------------------------
    const addressForm = page.querySelector('[data-ac-address-form]');
    if (addressForm) {
        const country = addressForm.querySelector('[data-ac-country]');
        const state = addressForm.querySelector('[data-ac-state]');
        const city = addressForm.querySelector('[data-ac-city]');
        const note = addressForm.querySelector('[data-ac-city-note]');

        const filterStates = () => {
            const countryId = country?.value;
            state.querySelectorAll('option[data-country]').forEach((option) => {
                const match = !countryId || option.dataset.country === countryId;
                option.hidden = !match;
                option.disabled = !match;
            });
            if (state.selectedOptions[0]?.disabled) {
                state.value = '';
            }
        };

        const setCities = (cities, placeholder) => {
            city.replaceChildren(new Option(placeholder, ''));
            cities.forEach((item) => city.add(new Option(item.name, item.id)));
            city.disabled = cities.length === 0;
        };

        const loadCities = async () => {
            note?.classList.add('d-none');
            if (!state.value) {
                setCities([], 'Choose a state first');
                return;
            }
            setCities([], 'Loading cities…');
            try {
                const url = new URL(addressForm.dataset.citiesUrl, window.location.origin);
                url.searchParams.set('state_id', state.value);
                const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                const cities = await response.json();
                setCities(cities, cities.length ? 'Choose a city' : 'No cities listed for this state');
                if (!cities.length && note) {
                    note.textContent = 'We do not serve this state yet. Please contact support if you need help.';
                    note.classList.remove('d-none');
                }
            } catch {
                setCities([], 'Could not load cities');
                if (note) {
                    note.textContent = 'Could not load cities. Please check your connection and choose the state again.';
                    note.classList.remove('d-none');
                }
            }
        };

        country?.addEventListener('change', () => {
            filterStates();
            loadCities();
        });
        state.addEventListener('change', loadCities);
        filterStates();
    }
}
