{{-- Drawings of the Temple Sanctum page, defined once and reused with <use>.
     Zero-sized instead of d-none: a gradient inside a hidden svg does not paint in every browser. --}}
<svg class="position-absolute" width="0" height="0" aria-hidden="true" focusable="false">
    <linearGradient id="tsGold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff0c0"/><stop offset=".35" stop-color="#e9bd55"/><stop offset=".7" stop-color="#a86c1c"/><stop offset="1" stop-color="#e2b04a"/></linearGradient>
    <linearGradient id="tsBrass" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#6e3f0c"/><stop offset=".3" stop-color="#f7d98a"/><stop offset=".5" stop-color="#c98f2e"/><stop offset=".75" stop-color="#fbe5a6"/><stop offset="1" stop-color="#6e3f0c"/></linearGradient>
    <linearGradient id="tsFire" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#ff7a1a"/><stop offset=".45" stop-color="#ffc23c"/><stop offset="1" stop-color="#fffbe0"/></linearGradient>
    <linearGradient id="tsClay" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d9773a"/><stop offset="1" stop-color="#7a2c10"/></linearGradient>
    <radialGradient id="tsGlow"><stop offset="0" stop-color="#ffd873" stop-opacity=".85"/><stop offset=".4" stop-color="#ffb13c" stop-opacity=".3"/><stop offset="1" stop-color="#ff9a1a" stop-opacity="0"/></radialGradient>
    <symbol id="tsFlame" viewBox="-60 -80 120 125">
        <circle r="58" cy="-14" fill="url(#tsGlow)"/>
        <path fill="url(#tsFire)" d="M0 14C-13 9-13-8-5-21C-2-28 0-34 1-42C10-28 16-14 12 0C10 9 6 13 0 14Z"/>
        <path fill="#fff" fill-opacity=".75" d="M0 12C-6 8-5-3 1-13C6-3 7 8 0 12Z"/>
    </symbol>
    <symbol id="tsBowl" viewBox="-60 -80 120 125">
        <path d="M-42 8C-30 14 30 14 42 8C40 34 18 42 0 42S-40 34-42 8Z" fill="url(#tsClay)"/>
        <ellipse cy="9" rx="42" ry="6.5" fill="#f3b562"/><ellipse cy="10" rx="33" ry="4" fill="#7a3a10"/>
        <path d="M-30 24Q0 36 30 24" stroke="#ffd98a" stroke-width="2" fill="none" stroke-dasharray="1 6" stroke-linecap="round"/>
    </symbol>
    <symbol id="tsBell" viewBox="-40 0 80 330">
        <path d="M0 0V215" stroke="#d8a544" stroke-width="5" stroke-dasharray="9 4"/>
        <circle cy="218" r="8" fill="none" stroke="#e2b04a" stroke-width="4"/>
        <circle cy="304" r="8" fill="url(#tsGold)"/>
        <path d="M-9 228C-24 234-22 268-34 288H34C22 268 24 234 9 228Z" fill="url(#tsBrass)"/>
        <rect x="-37" y="286" width="74" height="9" rx="4.5" fill="url(#tsBrass)"/>
        <path d="M-25 262H25M-22 250H22" stroke="#7a4a10" stroke-width="1.5"/>
    </symbol>
    <symbol id="tsPillar" viewBox="-52 240 104 424">
        <rect x="-26" y="292" width="52" height="330" fill="url(#tsBrass)"/>
        @foreach ([330, 420, 510, 580] as $y)
            <rect x="-32" y="{{ $y }}" width="64" height="13" rx="6" fill="url(#tsBrass)" stroke="#6e3f0c" stroke-width=".8"/>
        @endforeach
        @foreach ([352, 442, 532] as $y)
            <path d="M0 {{ $y }}l15 26l-15 26l-15-26z" fill="#7a1410" stroke="#fbe5a6" stroke-width="2"/>
        @endforeach
        <path d="M-26 292L-46 262H46L26 292Z" fill="url(#tsGold)"/>
        <rect x="-50" y="248" width="100" height="16" rx="4" fill="url(#tsBrass)"/>
        <path d="M-38 640H38L46 662H-46ZM-30 622H30V640H-30Z" fill="url(#tsBrass)"/>
    </symbol>
</svg>
