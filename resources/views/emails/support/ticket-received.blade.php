@extends('emails.layout')

@section('title', 'Support ticket received')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Ticket received" :title="'We are on it, ' . $name">
        Your support ticket is open. Our team will reply on the ticket, and you can follow it from your account.
    </x-email.hero>

    <x-email.details title="Ticket details" :rows="$details" />

    <x-email.button :href="$url" label="View my ticket" />
@endsection
