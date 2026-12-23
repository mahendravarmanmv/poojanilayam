@extends('emails.layout')

@section('title', 'Donation receipt')
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Donation received" tone="success" :title="'Thank you for your donation, ' . $name">
        Your gift has been received. Here is your receipt; please keep it for your records.
    </x-email.hero>

    <x-email.details title="Donation receipt" :rows="$details" />
    <x-email.details :total="['Amount donated', $total]" />

    <x-email.button :href="$url" label="View / print receipt" />

    <x-email.note>
        Unless your receipt clearly states otherwise, donations made through Pooja Go are not eligible for a tax deduction
        under Section 80G of the Income-tax Act, 1961.
        <a href="{{ $termsUrl }}" style="color:#6a160e; font-weight:bold;">Read our terms</a>.
    </x-email.note>
@endsection

@section('reason')
    You are receiving this email because a donation was made on Pooja Go with this email address.
@endsection
