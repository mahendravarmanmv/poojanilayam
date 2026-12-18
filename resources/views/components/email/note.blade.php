@props(['tone' => 'gold'])
@php
    $tones = [
        'gold' => ['#fbf1dc', '#e9c46a', '#5c3d0c'],
        'alert' => ['#fdecea', '#e8a598', '#7a1f13'],
        'info' => ['#eef4fb', '#b9cfe9', '#1f3f66'],
    ];
    [$bg, $border, $fg] = $tones[$tone] ?? $tones['gold'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td class="pg-pad" style="padding:0 36px 22px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td style="background-color:{{ $bg }}; border-left:4px solid {{ $border }}; border-radius:8px; padding:14px 18px; font-size:14px; line-height:22px; color:{{ $fg }};">
                        {{ $slot }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
