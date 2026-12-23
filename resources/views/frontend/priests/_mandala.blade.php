{{-- Gold line-art mandala and the golden lotus around the portrait, drawn once and reused with <use>.
     Zero-sized instead of d-none: a gradient inside a hidden svg does not paint in every browser. --}}
<svg class="position-absolute" width="0" height="0" aria-hidden="true" focusable="false">
    <symbol id="ppMandala" viewBox="-200 -200 400 400">
        <g fill="none" stroke="currentColor" stroke-width="1">
            <circle r="198"/><circle r="192" stroke-dasharray="1 7" stroke-width="3" stroke-linecap="round"/><circle r="150"/><circle r="104"/><circle r="99"/><circle r="58"/>
            @for ($i = 0; $i < 24; $i++)
                <path transform="rotate({{ $i * 15 }})" d="M0 -150 C-19 -162 -15 -177 0 -188 C15 -177 19 -162 0 -150Z"/>
            @endfor
            @for ($i = 0; $i < 16; $i++)
                <path transform="rotate({{ $i * 22.5 }})" d="M0 -104 C-26 -120 -20 -138 0 -149 C20 -138 26 -120 0 -104Z M0 -112 C-11 -122 -9 -132 0 -139 C9 -132 11 -122 0 -112Z"/>
            @endfor
            @for ($i = 0; $i < 12; $i++)
                <path transform="rotate({{ $i * 30 }})" d="M0 -58 C-19 -70 -15 -86 0 -98 C15 -86 19 -70 0 -58Z"/>
            @endfor
        </g>
    </symbol>
    <linearGradient id="ppPetal" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#fff1c9"/><stop offset=".35" stop-color="#e9c46a"/><stop offset="1" stop-color="#8a4a14"/>
    </linearGradient>
    <symbol id="ppLotus" viewBox="-200 -200 400 400">
        @for ($i = 0; $i < 16; $i++)
            <g transform="rotate({{ $i * 22.5 }})" stroke="#6b1a10" stroke-width="1.5">
                <path fill="url(#ppPetal)" d="M0 -112 C-46 -132 -30 -172 0 -196 C30 -172 46 -132 0 -112Z"/>
                <path fill="currentColor" fill-opacity=".5" d="M0 -112 C-46 -132 -30 -172 0 -196 C30 -172 46 -132 0 -112Z"/>
                <path fill="none" stroke="#fffbe9" stroke-opacity=".55" d="M-19 -146C-17 -162 -10 -176 0 -186C10 -176 17 -162 19 -146"/>
            </g>
        @endfor
    </symbol>
</svg>
