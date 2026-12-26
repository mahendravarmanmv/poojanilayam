/* Priest registration (/join-as-priest): one step at a time, checks before moving on, pooja rows,
   and a photo preview that also shrinks big phone photos before they are sent.
   Also runs the "update your details" page (/priest-update/...): one step, and only some of the fields. */

document.querySelectorAll('form[data-pj-form]').forEach((form) => {
    const steps = [...form.querySelectorAll('[data-pj-step]')];
    const labels = [...document.querySelectorAll('[data-pj-step-label]')];
    const errorBox = document.getElementById('joinError');
    const back = form.querySelector('[data-pj-back]');
    const next = form.querySelector('[data-pj-next]');
    const submit = form.querySelector('[data-pj-submit]');
    let current = 0;

    // ---------- Steps ----------
    const show = (index, focus = true) => {
        current = index;
        steps.forEach((step, i) => step.classList.toggle('d-none', i !== index));
        labels.forEach((label, i) => {
            label.classList.toggle('is-done', i < index);
            label.classList.toggle('is-current', i === index);
            if (i === index) label.setAttribute('aria-current', 'step'); else label.removeAttribute('aria-current');
        });
        back?.classList.toggle('d-none', index === 0);
        next?.classList.toggle('d-none', index === steps.length - 1);
        submit.classList.toggle('d-none', index !== steps.length - 1);
        if (focus) {
            document.getElementById('join-form').scrollIntoView({ block: 'start' });
            steps[index].querySelector('legend').focus({ preventScroll: true });
        }
    };

    const languages = form.querySelector('[data-pj-languages]');
    const languagesError = form.querySelector('[data-pj-languages-error]');
    const languagesMissing = (step) => !!languages && languages.dataset.pjLanguages !== 'optional' && step.contains(languages) && !languages.querySelector(':checked');

    /** Marks what is wrong in a step; true when all is well. */
    const check = (step) => {
        const fields = [...step.querySelectorAll('input, select, textarea')].filter((field) => field.type !== 'file');
        fields.forEach((field) => field.classList.toggle('is-invalid', !field.checkValidity()));
        const noLanguage = languagesMissing(step);
        if (languages && step.contains(languages)) languagesError.classList.toggle('d-block', noLanguage);

        const first = fields.find((field) => !field.checkValidity()) || (noLanguage ? languages.querySelector('input') : null);
        errorBox.classList.toggle('d-none', !first);
        first?.focus();
        return !first;
    };

    next?.addEventListener('click', () => { if (check(steps[current])) show(current + 1); });
    back?.addEventListener('click', () => { errorBox.classList.add('d-none'); show(current - 1); });

    const clear = ({ target }) => {
        if (languages?.contains(target)) languagesError.classList.remove('d-block');
        if (target.type !== 'file' && target.classList.contains('is-invalid') && target.checkValidity()) target.classList.remove('is-invalid');
        if (!form.querySelector('.is-invalid') && !languagesError?.classList.contains('d-block')) errorBox.classList.add('d-none');
    };
    form.addEventListener('input', clear);
    form.addEventListener('change', clear);

    // ---------- Pooja rows ----------
    const list = form.querySelector('[data-pj-services]');
    const template = form.querySelector('[data-pj-service-template]');
    const add = form.querySelector('[data-pj-add]');
    const max = Number(form.dataset.pjMax);
    const min = Number(form.dataset.pjMin ?? 1);
    let nextIndex = list?.children.length;

    const refreshRows = () => {
        if (!list) return;
        const rows = [...list.children];
        rows.forEach((row) => row.querySelector('[data-pj-remove]').classList.toggle('d-none', rows.length <= min));
        add.classList.toggle('d-none', rows.length >= max);
    };
    add?.addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
        refreshRows();
        list.lastElementChild.querySelector('input').focus();
    });
    list?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-pj-remove]');
        if (!button) return;
        button.closest('[data-pj-service]').remove();
        refreshRows();
        add.focus();
    });

    // ---------- Live profile card ----------
    const card = document.querySelector('[data-pj-card]');
    const cardPhoto = card.querySelector('[data-pp-portrait]');
    const emptyCardPhoto = cardPhoto.innerHTML;
    const put = (key, value) => {
        const target = card.querySelector(`[data-pj-card-${key}]`);
        target.dataset.empty ??= target.textContent;
        target.textContent = value || target.dataset.empty;
    };
    const updateCard = () => {
        const value = (name) => form.elements[name]?.value.trim();
        const years = value('experience_years');
        put('name', value('name'));
        put('title', value('specialization'));
        put('place', value('location'));
        put('years', years && `${years} ${years === '1' ? 'year' : 'years'}`);
        put('languages', [...(languages?.querySelectorAll(':checked') ?? [])].map((box) => box.nextElementSibling.textContent).join(', '));
    };
    form.addEventListener('input', updateCard);
    form.addEventListener('change', updateCard);
    updateCard();

    // ---------- Photo ----------
    const photo = form.querySelector('input[type="file"]');
    const preview = form.querySelector('[data-pj-preview]');
    const emptyPreview = preview?.innerHTML;
    let photoReady = Promise.resolve();
    let previewUrl = null;

    const setPhoto = async () => {
        const file = photo.files[0];
        photo.classList.remove('is-invalid');
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;
        preview.innerHTML = emptyPreview;
        cardPhoto.innerHTML = emptyCardPhoto;
        if (!file) return;

        const image = new Image();
        image.alt = 'Your photo';
        image.className = 'w-100 h-100 object-fit-cover';
        previewUrl = URL.createObjectURL(file);
        image.src = previewUrl;
        try {
            await image.decode();
        } catch {
            if (photo.files[0] !== file) return;
            photo.value = '';
            photo.classList.add('is-invalid');
            form.querySelector('[data-pj-photo-error]').textContent = 'Please choose a JPG, PNG or WebP photo.';
            return;
        }
        if (photo.files[0] !== file) return; // another photo was chosen meanwhile
        preview.replaceChildren(image);
        cardPhoto.replaceChildren(image.cloneNode());

        const scale = Math.min(1, 1200 / Math.max(image.naturalWidth, image.naturalHeight));
        if (scale === 1 && file.size < 1_000_000) return;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.naturalWidth * scale);
        canvas.height = Math.round(image.naturalHeight * scale);
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => { canvas.toBlob(resolve, 'image/jpeg', 0.86); });
        if (!blob || photo.files[0] !== file) return;
        const transfer = new DataTransfer();
        transfer.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
        photo.files = transfer.files;
    };
    photo?.addEventListener('change', () => { photoReady = setPhoto().catch(() => {}); });

    // ---------- Submit ----------
    let sending = false;
    const original = submit.innerHTML;
    window.addEventListener('pageshow', () => {
        sending = false;
        submit.disabled = false;
        submit.innerHTML = original;
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (sending) return;

        // Enter in an earlier step means "next", not "send".
        if (current < steps.length - 1) { next.click(); return; }

        const wrong = steps.findIndex((step) => [...step.querySelectorAll('input, select, textarea')].some((field) => !field.checkValidity()) || languagesMissing(step));
        if (wrong !== -1) {
            if (wrong !== current) show(wrong);
            check(steps[wrong]);
            return;
        }

        sending = true;
        submit.disabled = true;
        submit.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${submit.dataset.pjBusyText}`;
        await photoReady;
        form.submit();
    });

    document.querySelector('[data-pj-steps]')?.classList.remove('d-none');
    refreshRows();
    show(Number(form.dataset.pjStart) - 1, false);
});
