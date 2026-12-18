@extends('emails.layout')

@section('title', $heading)
@section('preheader', $preheader)

@section('content')
    <x-email.hero eyebrow="Team alert" :title="$heading">
        {{ $intro }}
    </x-email.hero>

    <x-email.details :rows="$details" />

    @if ($note)
        <x-email.note>{{ $note }}</x-email.note>
    @endif

    @if ($adminUrl)
        <x-email.button :href="$adminUrl" label="Open admin panel" />
    @endif
@endsection

@section('signoff')
    Pooja Go website
@endsection

@section('reason')
    Automatic alert for the Pooja Go team.
@endsection
