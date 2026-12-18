{{-- Existing auth notifications (verification code, password reset link) on the Pooja Go layout. --}}
@extends('emails.layout')

@section('title', $title ?? 'Pooja Go')
@section('preheader', $preheader ?? '')

@section('content')
    <x-email.hero :eyebrow="$eyebrow ?? null" :title="$title ?? 'Pooja Go'">
        {{ $greeting ?? '' }}
    </x-email.hero>

    <x-email.text>
        {{ $lead }}
    </x-email.text>

    @if (! empty($code))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td align="center" class="pg-pad" style="padding:0 36px 22px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                        <tr>
                            <td class="pg-code" align="center" style="background-color:#fbf1dc; border:1px dashed #c8962e; border-radius:12px; padding:16px 28px; font-family:'Courier New', Courier, monospace; font-size:36px; line-height:40px; font-weight:bold; letter-spacing:12px; color:#4a0d08;">{{ $code }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    @if (! empty($actionUrl))
        <x-email.button :href="$actionUrl" :label="$actionText" />
    @endif

    @foreach ($notes ?? [] as $note)
        <x-email.text>{{ $note }}</x-email.text>
    @endforeach

    @if (! empty($actionUrl))
        <x-email.text>
            <span style="font-size:12px; line-height:18px; color:#8a7566;">If the button does not work, copy this link into your browser:<br>
            <a href="{{ $actionUrl }}" style="color:#6a160e; word-break:break-all;">{{ $actionUrl }}</a></span>
        </x-email.text>
    @endif
@endsection
