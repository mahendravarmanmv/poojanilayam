{{-- Gold line-art mandala, drawn once and reused with <use href="#ppMandala">. --}}
<svg class="d-none" aria-hidden="true" focusable="false">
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
</svg>
