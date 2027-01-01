@extends('emails.layout')

@section('title', $underReview ? 'Payment received' : 'Priest booking confirmed')
@section('preheader', $preheader)

@section('content')
    @if ($underReview)
        <x-email.hero eyebrow="Payment received" tone="info" :title="'We have your payment, ' . $name">
            Another booking reached this priest's time at the same moment, so our team is confirming the slot.
            We will contact you shortly; if it cannot be kept, you get a full refund.
        </x-email.hero>
    @else
        <x-email.hero eyebrow="Booking confirmed" tone="success" :title="'Your priest is booked, ' . $name">
            Thank you. Your payment is received and your priest booking is confirmed.
        </x-email.hero>
    @endif

    <x-email.meet :meet="$meet" />
    <x-email.details title="Booking details" :rows="$details" />
    <x-email.details title="Payment" :rows="$amounts" :total="['Total paid', $total]" :stack="false" />

    <x-email.button :href="$url" label="View my booking" />

    @unless ($underReview)
        <x-email.note>
            Please keep the pooja items ready as advised by the priest. Need to cancel? You can do it from My Bookings;
            refunds follow our cancellation policy.
        </x-email.note>
    @endunless
@endsection
