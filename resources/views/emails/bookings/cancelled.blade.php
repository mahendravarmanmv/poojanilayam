@extends('emails.layout')

@section('title', 'Booking cancelled')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Booking cancelled" tone="alert" :title="'Your ' . strtolower($typeLabel) . ' booking is cancelled'">
        Namaste {{ $name }}, as you asked, we have cancelled this booking.
    </x-email.hero>

    <x-email.details title="Cancellation details" :rows="$details" />

    @if ($refund > 0)
        <x-email.note>
            <strong>Your refund of ₹{{ number_format($refund, 2) }}</strong> will be sent to the account you paid from.
            It usually reaches you 5 to 7 working days after it is issued.
        </x-email.note>
    @else
        <x-email.note>
            No refund is due for this booking under our cancellation policy.
            @if ($policyUrl)
                <a href="{{ $policyUrl }}" style="color:#6a160e; font-weight:bold;">Read the policy</a>.
            @endif
        </x-email.note>
    @endif

    <x-email.button :href="$url" label="View booking" secondary />
@endsection
