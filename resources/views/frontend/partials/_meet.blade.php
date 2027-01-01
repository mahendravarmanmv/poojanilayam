{{-- Google Meet button of one booking. $meet: App\Services\Meetings\BookingMeetings::details(); $button, $muted: the page's own classes. --}}
<div data-meet="{{ $meet['when'] }}" @if (! $meet['url']) data-meet-pending aria-live="polite" @endif>
<p class="fw-semibold mb-3"><i class="bi bi-clock me-2" aria-hidden="true"></i>{{ $meet['when'] }}</p>
@if ($meet['url'])
    <a href="{{ $meet['url'] }}" class="btn {{ $button }} rounded-pill px-4" target="_blank" rel="noopener noreferrer"><i class="bi bi-camera-video me-2" aria-hidden="true"></i>Join on Google Meet</a>
    <p class="small {{ $muted }} mt-3 mb-0">It works best on a phone with the Google Meet app, or in the Chrome browser. No Google account is needed. Please allow the camera and microphone when you join. Please do not share this link with anyone else.</p>
@else
    <p class="{{ $muted }} mb-0">Your link to join is being made. It will appear here, and we will email it to you.</p>
@endif
</div>

{{-- The customer can be back from PayU a moment before Google has made the link (PayU's own message to us is still
     being handled). So this page is read again a few times, with the same access rules, and only the block above changes. --}}
@if (! $meet['url'])
    @pushOnce('scripts')
        <script>
            (function () {
                var block = document.querySelector('[data-meet-pending]');
                if (!block || !window.fetch || !window.DOMParser) return;
                var waits = [3, 6, 12, 20, 30]; // seconds between looks; then the email brings the link

                function next() {
                    if (waits.length) setTimeout(look, waits.shift() * 1000);
                }

                function look() {
                    if (document.hidden) {
                        document.addEventListener('visibilitychange', look, { once: true });
                        return;
                    }
                    fetch(window.location.href, {
                        cache: 'no-store', credentials: 'same-origin', redirect: 'manual',
                        headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }
                    }).then(function (response) {
                        return response.ok ? response.text() : null;
                    }).then(function (html) {
                        // Signed out, another booking, or no link any more: stop, the email still comes.
                        var fresh = html && new DOMParser().parseFromString(html, 'text/html').querySelector('[data-meet]');
                        if (!fresh || fresh.dataset.meet !== block.dataset.meet) return;
                        if (fresh.hasAttribute('data-meet-pending')) return next();
                        var link = fresh.querySelector('a');
                        if (!link || link.href.indexOf('https://meet.google.com/') !== 0) return;
                        block.removeAttribute('data-meet-pending');
                        block.replaceChildren.apply(block, Array.from(fresh.childNodes, function (node) { return document.importNode(node, true); }));
                    }).catch(next);
                }

                next();
            })();
        </script>
    @endPushOnce
@endif
