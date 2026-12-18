@props(['title', 'eyebrow' => null, 'tone' => 'gold'])
@php
    // tone: gold (neutral), success (green), alert (red), info (blue)
    $tones = [
        'gold' => ['#fbf1dc', '#8a5a12'],
        'success' => ['#e6f4ea', '#1e6b37'],
        'alert' => ['#fdecea', '#a12a1b'],
        'info' => ['#e8f0fb', '#1f4f8a'],
    ];
    [$pillBg, $pillFg] = $tones[$tone] ?? $tones['gold'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td class="pg-hero pg-pad" align="center" style="padding:32px 36px 22px; text-align:center;">
            @if ($eyebrow)
                <div><span style="display:inline-block; background-color:{{ $pillBg }}; color:{{ $pillFg }}; font-size:12px; line-height:16px; font-weight:bold; letter-spacing:0.06em; text-transform:uppercase; padding:6px 14px; border-radius:999px;">{{ $eyebrow }}</span></div>
            @endif
            <h1 class="pg-h1" style="margin:{{ $eyebrow ? '14px' : '0' }} 0 0; font-family:Georgia, 'Times New Roman', serif; font-size:27px; line-height:35px; font-weight:normal; color:#4a0d08;">{{ $title }}</h1>
            @if (trim($slot) !== '')
                <p style="margin:12px 0 0; font-size:15px; line-height:24px; color:#5c4a3f;">{{ $slot }}</p>
            @endif
        </td>
    </tr>
</table>
