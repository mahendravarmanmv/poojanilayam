/* PoojaGo sign-in pages: show/hide password, strength meter, copy dev reset code, busy submit button.
   Everything is driven by data attributes, so pages without them are untouched. */

// Show / hide password: <button data-pg-password-toggle="inputId">
document.querySelectorAll('[data-pg-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.pgPasswordToggle);
    if (!input) return;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.querySelector('i')?.classList.replace(show ? 'bi-eye' : 'bi-eye-slash', show ? 'bi-eye-slash' : 'bi-eye');
    });
});

// Password strength: <input data-pg-strength="meterId">
const strengthLevels = [
    { width: 'w-25', colour: 'bg-danger', label: 'Weak' },
    { width: 'w-50', colour: 'bg-warning', label: 'Fair' },
    { width: 'w-75', colour: 'bg-info', label: 'Good' },
    { width: 'w-100', colour: 'bg-success', label: 'Strong' },
];
const allLevelClasses = strengthLevels.flatMap((l) => [l.width, l.colour]);

document.querySelectorAll('[data-pg-strength]').forEach((input) => {
    const meter = document.getElementById(input.dataset.pgStrength);
    if (!meter) return;
    const bar = meter.querySelector('.progress-bar');
    const progress = meter.querySelector('.progress');
    const label = meter.querySelector('.pg-auth-strength-label');

    input.addEventListener('input', () => {
        const value = input.value;
        meter.classList.toggle('d-none', value === '');
        if (value === '') return;

        let score = 0;
        if (value.length >= 8) score++;
        if (value.length >= 12) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value)) score++;
        if (/[^A-Za-z0-9]/.test(value)) score++;
        const level = value.length < 8 ? 0 : Math.min(3, Math.max(1, score - 1));
        const { width, colour, label: text } = strengthLevels[level];

        bar.classList.remove(...allLevelClasses);
        bar.classList.add(width, colour);
        progress.setAttribute('aria-valuenow', String(level + 1));
        label.textContent = value.length < 8 ? 'Too short: use at least 8 characters' : `${text} password`;
    });
});

// Copy a value between fields: <button data-pg-fill-from="a" data-pg-fill-to="b">
document.querySelectorAll('[data-pg-fill-from]').forEach((button) => {
    button.addEventListener('click', () => {
        const from = document.getElementById(button.dataset.pgFillFrom);
        const to = document.getElementById(button.dataset.pgFillTo);
        if (from && to) {
            to.value = from.value;
            to.focus();
        }
    });
});

// Busy state so a slow network can't cause a double submit: <form data-pg-auth-form>, <button data-pg-busy-text>
document.querySelectorAll('form[data-pg-auth-form]').forEach((form) => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('[type="submit"][data-pg-busy-text]');
        if (!button) return;
        const original = button.innerHTML;
        // Coming back with the browser Back button restores the page from cache: give the button back.
        window.addEventListener('pageshow', () => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.innerHTML = original;
        }, { once: true });
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${button.dataset.pgBusyText}`;
    });
});

// An error shown after the last submit goes away as soon as that field is filled in (typing or browser autofill),
// so a corrected form never shows "Enter your password." next to a password that is already there.
document.querySelectorAll('form[data-pg-auth-form]').forEach((form) => {
    const clear = (field) => {
        if (field.classList?.contains('is-invalid') && field.value.trim() !== '') {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-describedby');
        }
    };
    form.addEventListener('input', (event) => clear(event.target));
    form.addEventListener('change', (event) => clear(event.target));
    // Autofill can fill fields without an input event, so check again on submit.
    form.addEventListener('submit', () => form.querySelectorAll('.is-invalid').forEach(clear));
});
