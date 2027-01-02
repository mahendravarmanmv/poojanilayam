@extends('frontend.cms.legal.layout')

@php
    $c = \App\Support\LegalDetails::all();
    $codOn = app(\App\Services\Store\StoreSettings::class)->codEnabled(); // admin > Store Settings > Allow Cash on Delivery

    $legal = [
        'route' => 'refund',
        'updated' => '2027-01-02', // a priest's late limit is 30 minutes, as for customers
        'title' => 'Cancellation & Refund Policy',
        'seo_title' => 'Cancellation & Refund Policy | Pooja Go',
        'description' => 'How to cancel or reschedule a pooja, priest or astrology booking, return a store order, and how quickly Pooja Go refunds you.',
        'eyebrow' => 'Cancellations & refunds',
        'summary' => 'Plans change. Here is exactly how to cancel or reschedule, what you get back, and how quickly the money reaches you, for every Pooja Go service.',
        'read_time' => 8,
        'glance_intro' => 'The key points before you book:',
        'highlights' => [
            ['bi-calendar-x', 'Full refund 24+ hours ahead', 'Cancel a pooja or priest booking more than 24 hours before the start time for a 100% refund.'],
            ['bi-arrow-repeat', 'One free reschedule', 'Move your booking once at no cost if you ask at least 48 hours before, subject to availability.'],
            ['bi-shield-check', 'Our fault, your full refund', 'If we or the priest cancel or do not join, you get a full refund or a free reschedule.'],
            ['bi-bank', 'Back to your account', 'Approved refunds go to the original payment method and usually reach you in 5 to 7 working days.'],
        ],
        'sections' => [
            'how' => 'How to cancel or request a refund',
            'poojas' => 'Pooja and priest bookings',
            'reschedule' => 'Rescheduling',
            'our-side' => 'If we cannot provide the service',
            'digital' => 'Digital poojas',
            'astrology' => 'Astrology consultations and reports',
            'store' => 'Store orders, returns and replacements',
            'donations' => 'Donations',
            'payments' => 'Failed, duplicate and pending payments',
            'timeline' => 'How and when refunds are paid',
            'changes' => 'Changes to this policy',
        ],
    ];
    $s = $legal['sections'];
@endphp

@section('legal_body')

<x-legal.section id="how" :sections="$s">
    <p>You can request a cancellation, reschedule, return or refund by:</p>
    <ul>
        <li>cancelling a pooja, priest or astrology booking yourself from <strong>My Bookings</strong> in your account: you see the refund you will get before you confirm; or</li>
        <li>writing to us through the <a href="{{ route('support.contact') }}">Contact Us</a> page, or raising a ticket from your account; or</li>
        <li>calling or emailing our support team using the details at the bottom of this page.</li>
    </ul>
    <p>Please include your <strong>booking, order or donation reference</strong> (for example PRB-… or the order number), the registered mobile number or email, and the reason. The time we <strong>receive</strong> your request (IST) is used to work out the refund amount.</p>
    <p>This policy is part of our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>.</p>
</x-legal.section>

<x-legal.section id="poojas" :sections="$s">
    <p>All poojas and priest services are currently performed <strong>online</strong>; we do not offer home visits at present. When you book, the priest reserves the time for you, so the refund depends on how early you cancel before the booked start time:</p>
    <div class="table-responsive mb-3">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th scope="col">When you cancel</th><th scope="col">Refund</th></tr>
            </thead>
            <tbody>
                <tr><td>More than 24 hours before</td><td><strong>100%</strong> of the amount paid</td></tr>
                <tr><td>Within 24 hours before, or after the sankalpa has been taken in your name</td><td>No refund</td></tr>
                <tr><td>No-show</td><td>No refund</td></tr>
            </tbody>
        </table>
    </div>
    <ul>
        <li>A <strong>no-show</strong> means you have not joined the Google Meet call within 30 minutes after the booked start time. The booking may then be treated as a no-show, and no refund is given.</li>
        <li>If the priest does not join or we cannot provide the service, you get a full refund or a free reschedule, as explained in <a href="#our-side">{{ $s['our-side'] }}</a>.</li>
        <li>Extra charges you pay to the priest on the spot (for example, for extra items you request) are between you and the priest and are not refunded through {{ $c['brand'] }}.</li>
        <li>Once a pooja or service has been performed, it cannot be cancelled or refunded.</li>
    </ul>
    <h3>Earlier bookings</h3>
    <p>Pooja and priest bookings made before this rule keep the rule they were booked under: 100% back more than 72 hours before the start time, 50% from 24 to 72 hours before, and no refund less than 24 hours before. For those bookings, samagri or items already delivered to you are not refundable once the service is cancelled within 72 hours.</p>
    <p>For every booking, <strong>My Bookings</strong> shows your exact refund before you confirm the cancellation.</p>
</x-legal.section>

<x-legal.section id="reschedule" :sections="$s">
    <ul>
        <li>You can reschedule a pooja or priest booking <strong>once, free of charge</strong>, if you ask at least <strong>48 hours</strong> before the start time. The new date must be within 90 days and depends on the priest's availability.</li>
        <li>Requests made less than 48 hours before the start time are accepted only if the priest is available, and may be treated as a cancellation under the table above if not.</li>
        <li>If the new package or service costs more, you pay the difference; if it costs less, we refund the difference.</li>
    </ul>
</x-legal.section>

<x-legal.section id="our-side" :sections="$s">
    <p>If we have to cancel your booking, the priest cannot attend, or the priest does not join the call within 30 minutes of the booked time without a replacement being arranged, you can choose:</p>
    <ul>
        <li>a <strong>100% refund</strong>, or</li>
        <li>a <strong>free reschedule</strong> with the same or an equally qualified priest.</li>
    </ul>
    <p>The same applies if a booking cannot go ahead because of a temple closure, government order, natural disaster or other event beyond anyone's control; in that case, we may deduct the cost of samagri already delivered to you.</p>
</x-legal.section>

<x-legal.section id="digital" :sections="$s">
    <ul>
        <li>Cancel more than <strong>24 hours</strong> before the scheduled pooja for a <strong>100% refund</strong>.</li>
        <li>Within 24 hours of the scheduled time, or after the sankalpa has been taken in your name, the booking cannot be refunded.</li>
        <li>If the live stream is interrupted because of a technical problem on our side, we share the recording or photos of the ritual. The ritual itself is still performed, so this is not a ground for a refund.</li>
        <li>If prasadam is lost or damaged in transit, tell us within 48 hours of delivery and we will resend it.</li>
    </ul>
</x-legal.section>

<x-legal.section id="astrology" :sections="$s">
    <ul>
        <li><strong>Consultations:</strong> cancel more than 24 hours before the slot for a 100% refund. Cancellations within 24 hours, missed calls or sessions you do not join within 10 minutes are not refunded. If the astrologer misses the session, you get a full refund or a free reschedule.</li>
        <li><strong>Reports</strong> (horoscope, kundli, match-making): can be cancelled for a full refund until work on the report starts. Once a report is prepared or delivered, it is not refundable. If it was made with wrong details because of our error, we correct it free of charge.</li>
        <li>Astrology is for guidance only. Disagreeing with a reading or prediction is not a ground for a refund.</li>
    </ul>
</x-legal.section>

<x-legal.section id="store" :sections="$s">
    <h3>Cancelling an order</h3>
    <ul>
        <li>You can cancel an order for a <strong>full refund</strong> until it is dispatched. After dispatch, you can refuse the delivery; for prepaid orders we refund the product value once the parcel returns to us, less the forward shipping charge.</li>
        <li>Unpaid online orders are cancelled automatically if payment is not completed within the payment window.</li>
    </ul>
    <h3>Damaged, defective, wrong or missing items</h3>
    <ul>
        <li>Report the problem within <strong>48 hours of delivery</strong>, with your order number and clear photos, and an unboxing video if you have one.</li>
        <li>After checking, we send a <strong>free replacement</strong> or give a <strong>full refund</strong> for the affected item, including any shipping charge for it. If we need the item back, we arrange the pickup at no cost to you.</li>
    </ul>
    <h3>Items that cannot be returned</h3>
    <p>For hygiene and religious reasons, the following cannot be returned unless they arrived damaged, defective or wrong:</p>
    <ul>
        <li>consumables such as incense, camphor, ghee, oils, kumkum, haldi, sindoor, flowers and prasadam;</li>
        <li>items that have been used, opened, energised or consecrated (for example yantras, malas and idols after prana pratishtha); and</li>
        <li>personalised or made-to-order items.</li>
    </ul>
    <p>Natural variations in colour, size or texture of handmade or natural items are not defects. Delivery times and charges are explained in our <a href="{{ route('shipping') }}">Shipping Policy</a>.</p>
</x-legal.section>

<x-legal.section id="donations" :sections="$s">
    <p>Donations are voluntary and are generally <strong>non-refundable</strong>, as they are used promptly for the cause you chose. We do refund:</p>
    <ul>
        <li>a <strong>duplicate payment</strong> for the same donation, or</li>
        <li>an <strong>amount entered wrongly</strong> (for example ₹10,000 instead of ₹1,000),</li>
    </ul>
    <p>if you tell us within <strong>7 days</strong> of the donation. If we cannot use a donation for the stated purpose, we will offer you a similar cause or a full refund.</p>
</x-legal.section>

<x-legal.section id="payments" :sections="$s">
    <ul>
        <li>If money is debited but your booking, order or donation is not confirmed, the bank or our payment partner (PayU or Razorpay) usually reverses it <strong>automatically within 5 to 7 working days</strong>. If it is not reversed, contact us with the transaction reference and we will refund it.</li>
        <li>If you are charged twice for the same booking or order, we refund the extra payment in full.</li>
        <li>A slot or item is held only for a short time while you pay. If payment is confirmed after the hold expires and the slot is no longer available, we refund you in full or offer another slot.</li>
    </ul>
</x-legal.section>

<x-legal.section id="timeline" :sections="$s">
    <ol>
        <li><strong>Review:</strong> we confirm receipt of your request and approve or decline it within <strong>3 working days</strong>, telling you the reason if declined.</li>
        <li><strong>Refund issued:</strong> approved refunds are initiated within <strong>2 working days</strong> to the <strong>original payment method</strong> (UPI, card, net banking or wallet) through PayU or Razorpay, whichever you paid with.</li>
        <li><strong>Credit:</strong> the amount usually reaches your account in <strong>5 to 7 working days</strong> after it is initiated, depending on your bank.</li>
    </ol>
    <ul>
        @if ($codOn)<li><strong>Cash on Delivery orders:</strong> we refund to your bank account or UPI ID; we will ask you for these details securely.</li>@endif
        <li>Refunds are made in Indian Rupees for the amount you paid. Any charges your own bank levies are not refunded by us.</li>
        <li>If you have not received a refund after the expected time, please contact us with the refund reference and we will follow it up with the bank.</li>
    </ul>
    <div class="lg-note rounded-3 p-3 d-flex gap-2">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>Your rights as a consumer under the Consumer Protection Act, 2019 are not affected by this policy.</span>
    </div>
</x-legal.section>

<x-legal.section id="changes" :sections="$s">
    <p>We may update this policy from time to time. The version in force when you made your booking, order or donation applies to it. The "Last updated" date at the top shows the latest version.</p>
</x-legal.section>

@endsection
