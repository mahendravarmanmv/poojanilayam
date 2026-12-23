@extends('emails.layout')

@section('title', 'We have received your registration')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Registration received" :title="'Namaste, ' . $name">
        Thank you for registering as a priest with Pooja Go. Our team will call you to check your details.
    </x-email.hero>

    <x-email.details title="Your details" :rows="$details" />

    <x-email.text>
        Your profile is not on the website yet. It goes live after our team approves it. If something above is wrong, please tell us when we call.
    </x-email.text>
@endsection

@section('reason')
    You are receiving this email because this address was used on the Pooja Go priest registration form.
@endsection
