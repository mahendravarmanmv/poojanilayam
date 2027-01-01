@extends('emails.layout')

@section('title', $cancelled ? 'Booking cancelled' : 'New booking for you')
@section('preheader', $preheader)

@section('content')
    @if ($cancelled)
        <x-email.hero eyebrow="Booking cancelled" tone="alert" :title="'Namaste, ' . $name">
            The {{ $service }} on {{ $when }} is cancelled. You do not need to do anything, and your time is free again.
        </x-email.hero>
    @else
        <x-email.hero eyebrow="New booking" tone="success" :title="'Namaste, ' . $name">
            You have a new booking: {{ $service }} on {{ $when }}. Please keep this time free.
        </x-email.hero>
    @endif

    <x-email.meet :meet="$meet" :to-priest="true" />
    <x-email.details title="Booking details" :rows="$details" />
    <x-email.details title="Sankalpam" :rows="$sankalpam" />

    @unless ($cancelled)
        <x-email.note>
            Not available at this time? Please reply to this email or call us as soon as possible, so that we can arrange another priest.
            Use the devotee's details only for this pooja.
        </x-email.note>
    @endunless
@endsection

@section('reason')
    You are receiving this email because you are a priest with Pooja Go.
@endsection
