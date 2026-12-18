@extends('emails.layout')

@section('title', 'We have received your message')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Message received" :title="'Thank you for writing to us, ' . $name">
        Our team has your message and usually replies within one working day.
    </x-email.hero>

    <x-email.details title="Your enquiry" :rows="$details" />

    <x-email.text>
        If you need to add anything, simply contact us again using the details below. Please do not reply to this email; this inbox is not monitored.
    </x-email.text>
@endsection

@section('reason')
    You are receiving this email because this address was used on the Pooja Go Contact Us form.
@endsection
