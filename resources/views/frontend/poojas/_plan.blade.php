{{-- Booking a pooja that priests offer: day, time and, if the customer likes, the priest. Without JavaScript the form still
     works: it goes on to a free priest on the chosen day. --}}
@php
    $planToday = \App\Services\Priests\PriestSlotService::today();
    $planLast = $planToday->copy()->addDays(\App\Services\Priests\PriestSlotService::DAYS_AHEAD - 1);
    $planDate = (string) request('date');
    $planDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) && $planDate >= $planToday->toDateString() && $planDate <= $planLast->toDateString() ? $planDate : $planToday->toDateString();
@endphp
<form action="{{ route('pooja.priest', ['slug' => $pooja['slug']]) }}" method="GET" id="availability" class="my-4 text-start" data-pd-plan data-times="{{ route('pooja.times', ['slug' => $pooja['slug']]) }}">
    @if (session('pooja_plan_error'))<div class="alert alert-warning small rounded-3 py-2" role="alert">{{ session('pooja_plan_error') }}</div>@endif
    <input type="hidden" name="service" value="" disabled data-pd-plan-service>

    <span class="ts-label text-uppercase d-block mb-2" id="pdPlanPriest">Your priest (optional)</span>
    <div class="pd-pkg d-flex align-items-center justify-content-between gap-2 rounded-3 px-3 py-2 mb-3" role="group" aria-labelledby="pdPlanPriest">
        <span class="pd-minw-0 lh-sm" aria-live="polite">
            <strong class="pd-pkg-name d-block text-break" data-pd-plan-name>Any available priest</strong>
            <span class="small pd-muted" data-pd-plan-note data-default="Lowest-priced priest who is free">Lowest-priced priest who is free</span>
        </span>
        <span class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
            <button type="button" class="btn btn-sm ts-btn-line rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#pdPriestPicker">Select priest</button>
            <button type="button" class="btn btn-link btn-sm ts-soft p-0 d-none" data-pd-plan-clear>Remove</button>
        </span>
    </div>

    <label for="pdPlanDate" class="ts-label text-uppercase mb-2">The sacred day</label>
    <input type="date" id="pdPlanDate" name="date" class="form-control ts-date rounded-3 w-100" required min="{{ $planToday->toDateString() }}" max="{{ $planLast->toDateString() }}" value="{{ $planDate }}">
    <div class="ts-result mt-3" data-pd-plan-times aria-live="polite"></div>

    <button type="submit" class="btn ts-btn btn-lg w-100 rounded-pill d-inline-flex align-items-center justify-content-center gap-2 py-2 mt-3">
        <span class="ts-om" lang="sa" aria-hidden="true">ॐ</span> Offer This Pooja
    </button>
    <p class="ts-soft small text-center mb-0 mt-2">You see your priest, the packages and the exact price before you pay.</p>
</form>

@push('scripts')
<script>
    (function () {
        var form = document.querySelector('[data-pd-plan]');
        if (!form) return;
        var find = function (name) { return form.querySelector('[data-pd-plan-' + name + ']'); };
        var service = find('service'), box = find('times'), clear = find('clear'), note = find('note'), date = form.querySelector('[name="date"]');
        var latest = 0; // only the newest answer may be shown
        var moved = false;

        var money = function (amount) { return '₹' + Number(amount).toLocaleString('en-US', { minimumFractionDigits: amount % 1 ? 2 : 0, maximumFractionDigits: 2 }); };
        var line = function (text) { var p = document.createElement('p'); p.className = 'small mb-0 text-center'; p.textContent = text; return p; };
        var load = function () {
            if (!date.value || !date.checkValidity()) { box.replaceChildren(line('Please choose a day within the next 30 days.')); return; }
            var mine = ++latest;
            var kept = (form.querySelector('[name="time"]:checked') || {}).value;
            var url = form.getAttribute('data-times') + '?date=' + date.value + (service.value ? '&service=' + service.value : '');
            box.replaceChildren(line('Checking open times…'));
            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (res) { if (!res.ok) throw res; return res.json(); })
                .then(function (data) {
                    if (mine !== latest) return;
                    if (!data.times.length) {
                        // The first visit opens on the first free day by itself.
                        if (!moved && data.next_date) { moved = true; date.value = data.next_date; load(); return; }
                        var empty = line('No open times on ' + data.date_label + '. ');
                        if (data.next_date) {
                            var next = document.createElement('button');
                            next.type = 'button';
                            next.className = 'btn btn-link pd-link p-0 align-baseline small';
                            next.textContent = 'See ' + data.next_date_label;
                            next.addEventListener('click', function () { date.value = data.next_date; load(); });
                            empty.append(next);
                        }
                        box.replaceChildren(empty);
                        return;
                    }
                    moved = true;
                    var list = document.createElement('div');
                    list.className = 'row row-cols-3 g-2';
                    list.setAttribute('role', 'radiogroup');
                    list.setAttribute('aria-label', 'Open times on ' + data.date_label);
                    data.times.forEach(function (time, i) {
                        var col = document.createElement('div');
                        col.className = 'col';
                        var input = Object.assign(document.createElement('input'), { type: 'radio', className: 'btn-check', name: 'time', id: 'pdTime' + i, value: time.value, required: true, checked: time.value === kept });
                        var label = Object.assign(document.createElement('label'), { className: 'pd-pkg d-block text-center small fw-semibold rounded-3 px-1 py-2', htmlFor: 'pdTime' + i, textContent: time.label });
                        label.append(Object.assign(document.createElement('span'), { className: 'pd-pkg-name d-block fw-normal', textContent: money(time.price) }));
                        col.append(input, label);
                        list.append(col);
                    });
                    var head = document.createElement('span');
                    head.className = 'ts-label text-uppercase d-block mb-2';
                    head.textContent = 'Choose a time (IST)';
                    box.replaceChildren(head, list);
                })
                .catch(function () { if (mine === latest) box.replaceChildren(line('Could not load the times. Please try again.')); });
        };

        var choose = function (id, name, about) {
            service.value = id;
            service.disabled = !id;
            find('name').textContent = name || 'Any available priest';
            note.textContent = about || note.getAttribute('data-default');
            clear.classList.toggle('d-none', !id);
            document.querySelectorAll('[data-pd-pick]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-pd-pick') === String(id) ? 'true' : 'false'); });
            moved = false;
            load();
        };
        document.querySelectorAll('[data-pd-pick]').forEach(function (b) {
            b.addEventListener('click', function () { choose(b.getAttribute('data-pd-pick'), b.getAttribute('data-name'), b.getAttribute('data-about')); });
        });
        clear.addEventListener('click', function () { choose('', '', ''); });
        date.addEventListener('change', load);
        // Back button: the browser may restore an older choice.
        window.addEventListener('pageshow', function (e) { if (e.persisted) load(); });
        load();
    })();
</script>
@endpush
