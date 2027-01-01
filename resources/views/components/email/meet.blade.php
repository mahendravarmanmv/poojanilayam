@props(['meet' => null, 'toPriest' => false])
{{-- How to join online. $meet comes from App\Services\Meetings\BookingMeetings::details(): null shows nothing. --}}
@if ($meet && $meet['url'])
<x-email.button :href="$meet['url']" label="Join on Google Meet" />
<x-email.note>
    <strong>{{ $meet['when'] }}</strong><br>
    <a href="{{ $meet['url'] }}" target="_blank" rel="noopener noreferrer" style="color:#6a160e; font-weight:bold; word-break:break-all;">{{ $meet['url'] }}</a><br>
    Open this link at the time of the pooja. It works best on a phone with the Google Meet app, or in the Chrome browser.
    No Google account is needed. Please allow the camera and microphone when you join.
    Please do not share this link with anyone else.
    @unless ($toPriest)
        <br>Tip: please join together as a family on one device. A free call with three or more devices ends after 60 minutes.
    @endunless
</x-email.note>
@elseif ($meet)
<x-email.note tone="info">
    This pooja is on Google Meet. Your link to join on {{ $meet['when'] }} will follow by email.
</x-email.note>
@endif
