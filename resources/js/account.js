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
}
