@extends('emails.layout')

@section('title', 'Welcome to Pooja Go')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Welcome" :title="'Namaste ' . $name . ', your account is ready'">
        Thank you for joining Pooja Go. Everything you need for your poojas, in one trusted place.
    </x-email.hero>

    <x-email.details title="What you can do" :rows="[
        'Book a pooja' => 'Choose a pooja, package and time slot, and pay securely online.',
        'Find a priest' => 'Book experienced priests for ceremonies at your home.',
        'Puja store' => 'Order samagri and puja essentials, delivered to your door.',
    ]" />

    <x-email.button :href="route('pooja.index')" label="Explore poojas" />

    <x-email.text>
        You can see your bookings and orders any time in <a href="{{ route('dashboard.index') }}" style="color:#6a160e; font-weight:bold;">My Account</a>.
    </x-email.text>
@endsection

@section('reason')
    You are receiving this email because a Pooja Go account was created with this email address.
@endsection
