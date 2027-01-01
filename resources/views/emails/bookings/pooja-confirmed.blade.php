@extends('emails.layout')

@section('title', $needsResolution ? 'Payment received' : 'Pooja booking confirmed')
@section('preheader', $preheader)

@section('content')
    @if ($needsResolution)
        <x-email.hero eyebrow="Payment received" tone="info" :title="'We have your payment, ' . $name">
            The time slot you chose filled up moments before your payment went through. Your money is safe:
            our team will call you to fix a new time or refund you in full.
        </x-email.hero>
    @else
        <x-email.hero eyebrow="Booking confirmed" tone="success" :title="'Your pooja is booked, ' . $name">
            Thank you. Your payment is received and your pooja is confirmed. Here are your booking details.
        </x-email.hero>
    @endif

    <x-email.meet :meet="$meet" />
    <x-email.details title="Booking details" :rows="$details" />
    <x-email.details title="Payment" :rows="$amounts" :total="['Total paid', $total]" :stack="false" />

    <x-email.button :href="$url" label="View my booking" />

    @unless ($needsResolution)
        <x-email.note>
            @if ($priest) Your priest is {{ $priest }}. My Bookings always shows who will perform your pooja. @else Our team will share the priest's details before the pooja. @endif
            Need to change or cancel? You can do it from My Bookings;
            refunds follow our cancellation policy.
        </x-email.note>
    @endunless
@endsection
