@props(['rows' => [], 'title' => null, 'total' => null, 'stack' => true])
{{-- Label / value table. $rows: [label => value]; empty values are skipped. $total: [label, value] shown as the last, bold row. --}}
@php
    $rows = array_filter($rows, fn ($value) => $value !== null && $value !== '');
@endphp
@if ($rows || $total)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td class="pg-pad" style="padding:0 36px 22px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #efe1c6; border-radius:12px; background-color:#fffaf1;">
                @if ($title)
                    <tr>
                        <td colspan="2" style="padding:14px 18px 6px; font-family:Georgia, 'Times New Roman', serif; font-size:17px; line-height:22px; color:#6a160e;">{{ $title }}</td>
                    </tr>
                @endif
                @foreach ($rows as $label => $value)
                    <tr @if ($stack) class="pg-stack" @endif>
                        <td class="pg-label" width="40%" valign="top" style="padding:9px 10px 9px 18px; font-size:13px; line-height:20px; color:#8a7566; {{ $loop->first && ! $title ? '' : 'border-top:1px solid #f3e7d0;' }}">{{ $label }}</td>
                        <td class="pg-value" valign="top" style="padding:9px 18px 9px 10px; font-size:14px; line-height:20px; color:#3b2a22; font-weight:bold; {{ $loop->first && ! $title ? '' : 'border-top:1px solid #f3e7d0;' }}">{!! nl2br(e($value)) !!}</td>
                    </tr>
                @endforeach
                @if ($total)
                    <tr>
                        <td style="padding:12px 10px 14px 18px; font-size:14px; line-height:20px; color:#4a0d08; font-weight:bold; border-top:2px solid #e9c46a;">{{ $total[0] }}</td>
                        <td align="right" style="padding:12px 18px 14px 10px; font-size:17px; line-height:22px; color:#4a0d08; font-weight:bold; border-top:2px solid #e9c46a;">{{ $total[1] }}</td>
                    </tr>
                @endif
            </table>
        </td>
    </tr>
</table>
@endif
