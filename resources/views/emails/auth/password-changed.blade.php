@extends('emails.layout')

@section('title', 'Your password was changed')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Security notice" tone="info" title="Your password was changed">
        Namaste {{ $name }}, the password for your Pooja Go account was changed {{ $via }}.
    </x-email.hero>

    <x-email.details :rows="['Account' => $email, 'Changed on' => $when]" />

    <x-email.note tone="alert">
        <strong>Was this not you?</strong> Reset your password straight away using the button below and contact our support team.
    </x-email.note>

    <x-email.button :href="route('auth.forgot-password')" label="Reset my password" secondary />
@endsection
