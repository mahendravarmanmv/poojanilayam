@props(['href', 'label', 'secondary' => false])
@php
    $bg = $secondary ? '#ffffff' : '#6a160e';
    $fg = $secondary ? '#6a160e' : '#ffffff';
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td align="center" class="pg-pad" style="padding:6px 36px 24px;">
            <table role="presentation" class="pg-btn" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td align="center" bgcolor="{{ $bg }}" style="border-radius:999px; background-color:{{ $bg }}; border:2px solid #6a160e;">
                        <a href="{{ $href }}" target="_blank" style="display:inline-block; padding:13px 34px; font-family:Arial, Helvetica, sans-serif; font-size:15px; line-height:20px; font-weight:bold; color:{{ $fg }}; text-decoration:none; border-radius:999px;">{{ $label }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
