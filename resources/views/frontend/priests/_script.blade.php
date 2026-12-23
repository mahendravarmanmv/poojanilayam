<script>
    (function () {
        var page = document.querySelector('[data-pd-page]');
        if (!page) return;
        var token = document.querySelector('meta[name="csrf-token"]');
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        var toastEl = document.querySelector('[data-pd-toast]');
        var toastTimer;
        var toast = function (text) {
            if (!toastEl) return;
            toastEl.textContent = text;
            toastEl.classList.add('is-visible');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 2200);
        };

        // Wishlist hearts (portrait and the other priests).
        document.querySelectorAll('[data-pd-wish]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.disabled) return;
                var url = btn.getAttribute('data-pd-wish');
                btn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (res) {
                    if (res.status === 401 || res.status === 419) { window.location.reload(); throw new Error('session'); }
                    if (!res.ok) throw new Error('failed');
                    return res.json();
                }).then(function (data) {
                    btn.classList.toggle('is-active', data.saved);
                    btn.setAttribute('aria-pressed', data.saved ? 'true' : 'false');
                    var label = btn.getAttribute('aria-label') || '';
                    btn.setAttribute('aria-label', data.saved ? label.replace(/^Save (.*)to wishlist$/, 'Remove $1from wishlist') : label.replace(/^Remove (.*)from wishlist$/, 'Save $1to wishlist'));
                    if (btn.hasAttribute('title')) btn.setAttribute('title', data.saved ? 'Saved to wishlist' : 'Save to wishlist');
                    btn.querySelector('i').className = 'bi ' + (data.saved ? 'bi-heart-fill' : 'bi-heart');
                    toast(data.saved ? 'Saved to your wishlist' : 'Removed from your wishlist');
                }).catch(function (e) {
                    if (e.message !== 'session') { btn.classList.add('is-error'); setTimeout(function () { btn.classList.remove('is-error'); }, 1200); }
                }).finally(function () { btn.disabled = false; });
            });
        });

        // Share: the phone's share sheet, else copy the link.
        var share = document.querySelector('[data-pd-share]');
        if (share) share.addEventListener('click', function () {
            var data = { title: share.getAttribute('data-title'), url: share.getAttribute('data-url') };
            if (navigator.share) { navigator.share(data).catch(function () {}); return; }
            if (navigator.clipboard) {
                navigator.clipboard.writeText(data.url).then(function () { toast('Link copied'); }, function () { toast(data.url); });
            } else {
                toast(data.url);
            }
        });

        // In-page jumps respect reduced motion.
        document.querySelectorAll('[data-pd-jump]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                var target = document.querySelector(link.getAttribute('href'));
                if (!target) return;
                e.preventDefault();
                target.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
            });
        });

        var more = document.querySelector('[data-pd-more-reviews]');
        if (more) more.addEventListener('click', function () {
            document.querySelectorAll('[data-pd-review-more="1"]').forEach(function (r) { r.classList.remove('d-none'); });
            more.remove();
        });

        // Section tabs: highlight the section in view.
        var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-pd-tab]'));
        if (tabs.length && 'IntersectionObserver' in window) {
            var setActive = function (id) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('href') === '#' + id;
                    t.classList.toggle('active', on);
                    if (on) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current');
                });
            };
            var spy = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) { if (entry.isIntersecting) setActive(entry.target.id); });
            }, { rootMargin: '-35% 0px -60% 0px' });
            tabs.forEach(function (t) { var s = document.querySelector(t.getAttribute('href')); if (s) spy.observe(s); });
        }

        // Sticky booking bar: shown once the hero buttons scroll out of view.
        var bar = document.querySelector('[data-pd-bar]');
        var cta = document.querySelector('[data-pd-cta]');
        if (bar && cta && 'IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                var show = !entries[0].isIntersecting && entries[0].boundingClientRect.top < 0;
                bar.classList.toggle('is-visible', show);
                bar.setAttribute('aria-hidden', show ? 'false' : 'true');
                bar.querySelectorAll('a').forEach(function (a) { a.tabIndex = show ? 0 : -1; });
                document.body.classList.toggle('pd-bar-on', show);
            }).observe(cta);
        }
    })();
</script>
