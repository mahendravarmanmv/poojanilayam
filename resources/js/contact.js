/* Contact Us page: Bootstrap validation, message counter and a busy submit button.
   Driven by data attributes, so other pages are untouched. */

document.querySelectorAll('form[data-ct-form]').forEach((form) => {
    const errorBox = document.getElementById('contactError');
    const button = form.querySelector('[type="submit"][data-ct-busy-text]');

    // Live character counter: <textarea data-ct-counter="counterId" maxlength="...">
    form.querySelectorAll('[data-ct-counter]').forEach((field) => {
        const counter = document.getElementById(field.dataset.ctCounter);
        if (!counter) return;
        const update = () => { counter.textContent = `${field.value.length} / ${field.maxLength}`; };
        field.addEventListener('input', update);
        update();
    });

    // An error from the last submit goes away once that field is corrected.
    const clear = (event) => {
        const field = event.target;
        if (!field.classList?.contains('is-invalid') || !field.checkValidity()) return;
        field.classList.remove('is-invalid');
    };
    form.addEventListener('input', clear);
    form.addEventListener('change', (event) => {
        clear(event);
        if (event.target.name === 'reason') {
            form.querySelector('.ct-reason-feedback')?.classList.remove('d-block');
        }
    });

    form.addEventListener('submit', (event) => {
        if (!form.checkValidity()) {
            event.preventDefault();
            form.classList.add('was-validated');
            errorBox?.classList.remove('d-none');
            form.querySelector(':invalid')?.focus({ preventScroll: false });
            return;
        }

        errorBox?.classList.add('d-none');
        if (!button) return;

        // Coming back with the browser Back button restores the page from cache: give the button back.
        const original = button.innerHTML;
        window.addEventListener('pageshow', () => {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.innerHTML = original;
        }, { once: true });

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>${button.dataset.ctBusyText}`;
    });
});
