{{-- The golden temple doorway drawn over the pooja photo. The opening is a real hole, so the photo
     behind it stays an ordinary <img> (alt text, preload and gallery switching keep working). --}}
@php
    $opening = 'M210 610V300C210 262 226 250 236 236C232 206 256 184 278 184C286 156 312 140 334 146C346 128 360 116 380 102C400 116 414 128 426 146C448 140 474 156 482 184C504 184 528 206 524 236C534 250 550 262 550 300V610Z';
@endphp
<svg class="ts-doorway position-relative w-100 h-auto d-block" viewBox="20 -40 720 800" aria-hidden="true" focusable="false">
    <defs>
        <radialGradient id="tsShade" cx=".5" cy=".4" r=".72"><stop offset=".6" stop-color="#1a0402" stop-opacity="0"/><stop offset="1" stop-color="#1a0402" stop-opacity=".8"/></radialGradient>
        <path id="tsPetal" d="M0-232C-22-250-18-280 0-300C18-280 22-250 0-232Z" fill="url(#tsGold)" stroke="#6e3f0c"/>
    </defs>
    @for ($i = 0; $i < 17; $i++)
        <g transform="translate(380 330) rotate({{ round(-76 + $i * 9.5, 1) }})"><use href="#tsPetal"/><circle cy="-258" r="6" fill="#b01c18" stroke="#fff0c0" stroke-width="1.5"/></g>
    @endfor
    <path fill-rule="evenodd" d="M150 662V300C150 130 270 70 380 34C490 70 610 130 610 300V662Z {{ $opening }}" fill="url(#tsGold)" stroke="#fff0c0" stroke-width="2"/>
    <path fill-rule="evenodd" d="M172 662V302C172 152 282 94 380 60C478 94 588 152 588 302V662Z {{ $opening }}" fill="#5c0f0a" stroke="#8a4a14" stroke-width="3"/>
    @for ($i = 0; $i < 19; $i++)
        @php $angle = M_PI * (1 - $i / 18); @endphp
        <circle cx="{{ round(380 + 190 * cos($angle), 1) }}" cy="{{ round(302 - 222 * sin($angle), 1) }}" r="5" fill="url(#tsGold)"/>
    @endfor
    <path d="{{ $opening }}" fill="url(#tsShade)" stroke="url(#tsGold)" stroke-width="9"/>
    <path d="{{ $opening }}" fill="none" stroke="#fff6d8" stroke-width="1.5"/>
    <use href="#tsPillar" x="74" y="240" width="104" height="424"/>
    <use href="#tsPillar" x="582" y="240" width="104" height="424"/>
    <path d="M380-34c-7 10-7 16 0 22c7-6 7-12 0-22zM366-10h28l-5 9h-18zM358 14c0-14 10-17 22-17s22 3 22 17c0 15-9 24-22 24s-22-9-22-24z" fill="url(#tsGold)" stroke="#6e3f0c"/>
    <path d="M70 662H690V688H70Z" fill="url(#tsBrass)"/>
    <path d="M46 688H714V718H46Z" fill="#6d160f" stroke="#e2b04a" stroke-width="2"/>
    <path d="M24 718H736V752H24Z" fill="#4c0d08" stroke="#e2b04a" stroke-width="2"/>
    @foreach ([110, 200, 290, 380, 470, 560, 650] as $x)
        <use href="#tsBowl" x="{{ $x - 34 }}" y="648" width="68" height="71"/><use href="#tsFlame" x="{{ $x - 34 }}" y="648" width="68" height="71"/>
    @endforeach
</svg>
