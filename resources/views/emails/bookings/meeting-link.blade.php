@extends('emails.layout')

@section('title', 'Your Google Meet link')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Google Meet link" tone="success" :title="'Namaste, ' . $name">
        Here is the link to join {{ $service }} on {{ $meet['when'] }}. If you have an earlier link, please use this one instead.
    </x-email.hero>

    <x-email.meet :meet="$meet" :to-priest="$toPriest" />
    <x-email.details title="Booking details" :rows="$details" />
@endsection

@section('reason')
    @if ($toPriest) You are receiving this email because you are a priest with Pooja Go. @else You are receiving this email because you booked a pooja or a priest on Pooja Go. @endif
@endsection
