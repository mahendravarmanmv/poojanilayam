@extends('frontend.cms.legal.layout')

@php
    $c = \App\Support\LegalDetails::all();
    $codOn = app(\App\Services\Store\StoreSettings::class)->codEnabled(); // admin > Store Settings > Allow Cash on Delivery

    $legal = [
        'route' => 'terms',
        'updated' => '2027-01-01', // poojas and priest services are online
        'title' => 'Terms & Conditions',
        'seo_title' => 'Terms & Conditions | Pooja Go – Pooja, Priest & Store Bookings',
        'description' => 'Terms for using Pooja Go: booking poojas, priests and astrology consultations, store orders, donations, payments and cancellations in India.',
        'eyebrow' => 'Legal',
        'summary' => 'These terms explain how Pooja Go works, what you can expect from us and what we expect from you when you book a pooja or priest, consult an astrologer, buy from our store or make a donation.',
        'read_time' => 12,
        'glance_intro' => 'The most important points in plain words:',
        'highlights' => [
            ['bi-person-check', 'You must be 18 or older', 'Bookings and purchases are for adults. Keep your login and OTPs private.'],
            ['bi-calendar2-check', 'Confirmed after payment', 'A booking or order is confirmed only after payment succeeds' . ($codOn ? ' (or a Cash on Delivery order is accepted).' : '.')],
            ['bi-arrow-counterclockwise', 'Clear cancellation rules', 'Cancellations, rescheduling and refunds follow our Cancellation & Refund Policy.'],
            ['bi-stars', 'Spiritual services, no guarantees', 'Poojas and astrology are performed in faith. We cannot promise any particular result.'],
        ],
        'sections' => [
            'about' => 'About these Terms',
            'eligibility' => 'Eligibility and your account',
            'services' => 'Our services',
            'bookings' => 'Pooja and priest bookings',
            'digital' => 'Digital poojas and live sessions',
            'astrology' => 'Astrology consultations and reports',
            'store' => 'Store orders and delivery',
            'donations' => 'Donations',
            'payments' => 'Prices and payments',
            'cancellations' => 'Cancellations, rescheduling and refunds',
            'conduct' => 'Your responsibilities and acceptable use',
            'partners' => 'Priests, astrologers and service partners',
            'reviews' => 'Reviews and content you share',
            'ip' => 'Intellectual property',
            'liability' => 'Disclaimers and limitation of liability',
            'indemnity' => 'Indemnity',
            'termination' => 'Suspension and termination',
            'force-majeure' => 'Events beyond our control',
            'law' => 'Governing law and disputes',
            'grievance' => 'Grievance redressal',
            'changes' => 'Changes to these Terms',
        ],
    ];
    $s = $legal['sections'];
@endphp

@section('legal_body')

<x-legal.section id="about" :sections="$s">
    <p>Welcome to {{ $c['brand'] }}. The website {{ $c['website'] }} and its related services (together, the <strong>"Platform"</strong>) are operated by <strong>{{ $c['entity_name'] }}</strong>, having its registered office at {{ $c['registered_address'] }} (<strong>"{{ $c['brand'] }}"</strong>, <strong>"we"</strong>, <strong>"us"</strong> or <strong>"our"</strong>).</p>
    <p>These Terms &amp; Conditions (<strong>"Terms"</strong>) form a binding agreement between you and us. By creating an account, booking a service, placing an order, making a donation or otherwise using the Platform, you agree to these Terms, our <a href="{{ route('privacy') }}">Privacy Policy</a> and our <a href="{{ route('refund') }}">Cancellation &amp; Refund Policy</a>. If you do not agree, please do not use the Platform.</p>
    <p>These Terms are an electronic record under the Information Technology Act, 2000 and the rules made under it, and do not need a physical or digital signature.</p>
</x-legal.section>

<x-legal.section id="eligibility" :sections="$s">
    <ul>
        <li>You must be at least <strong>18 years old</strong> and able to enter into a binding contract under the Indian Contract Act, 1872. A parent or guardian may book on behalf of a minor and include the minor's name in a sankalpa.</li>
        <li>Give accurate and complete details when you register, book or order, and keep them up to date. Wrong names, gotra, address, date or contact details can affect how a service is performed or delivered.</li>
        <li>Your account is personal. Keep your password and one-time passwords (OTPs) confidential. You are responsible for activity on your account; tell us at once if you suspect misuse.</li>
        <li>We may verify your mobile number or email address before allowing bookings or purchases.</li>
    </ul>
</x-legal.section>

<x-legal.section id="services" :sections="$s">
    <p>{{ $c['brand'] }} helps devotees arrange Hindu religious and spiritual services and buy related products. Through the Platform you can:</p>
    <ul>
        <li>book poojas, homams and other rituals performed online;</li>
        <li>book a priest (pandit, purohit) for a service of your choice, performed online;</li>
        <li>take part in digital poojas performed on your behalf, with photos, video or live streaming where offered;</li>
        <li>book astrology consultations and request horoscope or kundli reports;</li>
        <li>buy pooja items, idols, books and other products from our store; and</li>
        <li>make donations for causes and occasions listed on the Platform.</li>
    </ul>
    <p>Some services are performed by independent priests, astrologers, temples and other partners whom we list and coordinate with (see <a href="#partners">section {{ array_search('partners', array_keys($s)) + 1 }}</a>). Service descriptions, inclusions (for example, samagri), duration and photos are given in good faith. Actual rituals may vary slightly with regional traditions and the priest's practice.</p>
</x-legal.section>

<x-legal.section id="bookings" :sections="$s">
    <h3>Placing a booking</h3>
    <ul>
        <li>Choose a pooja or priest, a package or service, a date and an available time slot, and enter the devotee and sankalpa details.</li>
        <li>While you complete payment, we hold your slot for a short time (currently about 15 minutes). If payment is not completed in that time, the slot is released.</li>
        <li>Your booking is <strong>confirmed only after successful payment</strong>. Some priest bookings are reviewed by our team after payment and confirmed shortly after; we will tell you if we cannot confirm and refund you in full.</li>
        <li>All times shown are Indian Standard Time (IST).</li>
    </ul>
    <h3>On the day of the service</h3>
    <ul>
        <li>All poojas and priest services are currently performed <strong>online</strong>. We do not offer home visits at present.</li>
        <li>Please be ready to join the Google Meet call at the booked start time, using the link we send you.</li>
        <li>Items listed as "to be arranged by the devotee" must be ready before the start time. Samagri included in your package is provided as described on the service page.</li>
        <li>Special arrangements or extra items you request on the spot may cost extra; the priest or our team will tell you before any such charge.</li>
        <li>If you have not joined the Google Meet call within 30 minutes after the booked start time, the booking may be treated as a no-show, and no refund is given under the <a href="{{ route('refund') }}#poojas">Cancellation &amp; Refund Policy</a>.</li>
        <li>If the priest does not join or we cannot provide the service, you get a full refund or a free reschedule.</li>
    </ul>
</x-legal.section>

<x-legal.section id="digital" :sections="$s">
    <ul>
        <li>For a digital (online) pooja, the ritual and sankalpa are performed on your behalf at a temple or by a priest, using the names and details you provide.</li>
        <li>Where the service includes a live stream, recording or photos, we share links or files through the Platform, email or messaging. Stream quality depends on internet connections at both ends; a short interruption does not affect the performance of the ritual.</li>
        <li>Prasadam, where included, is sent to the address you give. Delivery times depend on your location and our courier partners.</li>
    </ul>
</x-legal.section>

<x-legal.section id="astrology" :sections="$s">
    <p>Astrology consultations, horoscopes, kundli and match-making reports are based on traditional Vedic astrology and the birth details you give. They are offered <strong>for spiritual and personal guidance only</strong>.</p>
    <ul>
        <li>We do not guarantee any outcome, prediction or result, and nothing on the Platform is a promise of health, wealth, marriage, success or any other benefit.</li>
        <li>Astrology is not a substitute for professional medical, psychological, legal or financial advice. Please consult a qualified professional for such matters and never stop medical treatment based on an astrological reading.</li>
        <li>The accuracy of a reading depends on accurate birth date, time and place.</li>
    </ul>
</x-legal.section>

<x-legal.section id="store" :sections="$s">
    <ul>
        <li>Product photos are for illustration. Natural items (such as rudraksha, gemstones, wood, brass and handmade items) can vary slightly in colour, size, weight and finish.</li>
        <li>An order is a request to buy. It is accepted when we confirm it after payment{{ $codOn ? ' (or, for Cash on Delivery, when we confirm and dispatch it)' : '' }}. We may cancel an order and refund any amount paid if an item is out of stock, wrongly priced or cannot be delivered to your pincode.</li>
        <li>Delivery estimates (usually 3 to 7 working days) and shipping charges are shown at checkout. Delays caused by couriers, weather or other events beyond our control may happen.</li>
        <li>Quantity limits may apply per item. Orders placed for resale may be refused.</li>
        <li>Returns, replacements and refunds for damaged, defective or wrong items are covered in the <a href="{{ route('refund') }}#store">Cancellation &amp; Refund Policy</a>; shipping details are in our <a href="{{ route('shipping') }}">Shipping Policy</a>.</li>
    </ul>
</x-legal.section>

<x-legal.section id="donations" :sections="$s">
    <ul>
        <li>Donations are voluntary contributions used for the purpose or occasion you choose, such as annadanam or seva, as described on the Platform.</li>
        <li>Donations are generally <strong>non-refundable</strong>, except for duplicate or wrong payments as set out in the <a href="{{ route('refund') }}#donations">Cancellation &amp; Refund Policy</a>.</li>
        <li>Unless your receipt clearly states otherwise, donations made through the Platform are <strong>not eligible for a tax deduction</strong> under Section 80G of the Income-tax Act, 1961.</li>
        <li>Please donate only from your own funds and lawful sources. We may decline or return a donation that we cannot accept by law.</li>
    </ul>
</x-legal.section>

<x-legal.section id="payments" :sections="$s">
    <ul>
        <li>All prices are in Indian Rupees (INR). Applicable taxes (such as GST) and any delivery charges are shown before you pay.</li>
        <li>Online payments are processed securely by our payment partners, <strong>PayU</strong> and, for store orders, <strong>Razorpay</strong>, through UPI, debit or credit cards, net banking and wallets.@if ($codOn) Store orders may also offer <strong>Cash on Delivery</strong> where available.@endif</li>
        <li>We do not see or store your full card number, CVV, UPI PIN or net-banking password. Your payment is also subject to the terms of the payment partner you use and your bank.</li>
        <li>If your account is debited but your booking or order is not confirmed, the amount is usually reversed automatically by the bank or gateway. Please contact us with the transaction details if it is not.</li>
        <li>If a price is shown wrongly because of an obvious error, we may cancel the booking or order and refund you in full, or offer it at the correct price.</li>
        <li>Invoices or receipts are available in your account or by email.</li>
    </ul>
</x-legal.section>

<x-legal.section id="cancellations" :sections="$s">
    <p>How to cancel or reschedule, what you get back and how long a refund takes are explained in our <a href="{{ route('refund') }}">Cancellation &amp; Refund Policy</a>, which forms part of these Terms. In short:</p>
    <ul>
        <li>Cancel a pooja, priest or consultation booking more than <strong>24 hours</strong> before the start time for a <strong>100% refund</strong>. Within 24 hours, there is no refund.</li>
        <li>Pooja and priest bookings made before this rule keep the rule they were booked under, as set out in the policy.</li>
        <li>If we or the priest cancel, or the priest does not join, you get a full refund or a free reschedule.</li>
        <li>Approved refunds go back to the original payment method.</li>
    </ul>
</x-legal.section>

<x-legal.section id="conduct" :sections="$s">
    <p>Please treat priests, astrologers, our team and other devotees with respect. You agree not to:</p>
    <ul>
        <li>give false information, impersonate anyone, or book or pay using someone else's account or payment details without permission;</li>
        <li>harass, abuse or threaten any priest, partner or staff member, or ask them to do anything unlawful, unsafe or against religious practice;</li>
        <li>contact a priest found through the Platform to arrange the same booking directly in order to avoid the Platform;</li>
        <li>post content that is false, defamatory, obscene, hateful, hurts religious sentiments, infringes anyone's rights or is otherwise unlawful under Rule 3 of the Information Technology (Intermediary Guidelines and Digital Media Ethics Code) Rules, 2021;</li>
        <li>copy, scrape or misuse the Platform, its listings or its content, or interfere with its security or operation (for example by introducing malware or overloading our systems); or</li>
        <li>use the Platform for any unlawful purpose.</li>
    </ul>
</x-legal.section>

<x-legal.section id="partners" :sections="$s">
    <ul>
        <li>Priests, astrologers, temples and other service partners listed on the Platform are <strong>independent</strong> and are not our employees. We review their profiles before listing them and expect them to follow our service standards.</li>
        <li>We match your booking with a suitable partner. If the assigned priest becomes unavailable, we may arrange an equally qualified replacement; if you do not accept the replacement, you can reschedule or cancel for a full refund.</li>
        <li>Please report any concern about a partner's conduct to us at once so we can act on it.</li>
    </ul>
</x-legal.section>

<x-legal.section id="reviews" :sections="$s">
    <ul>
        <li>You may post ratings and reviews of services and products you have used. Reviews must be honest and based on your own experience.</li>
        <li>By posting a review, photo or other content, you give us a non-exclusive, royalty-free, worldwide licence to use, display and share it on the Platform and in our marketing, with your first name or display name.</li>
        <li>We may moderate, refuse or remove content that breaks these Terms. We do not edit reviews to change their meaning or publish paid reviews.</li>
    </ul>
</x-legal.section>

<x-legal.section id="ip" :sections="$s">
    <p>The Platform, including its name, logo, design, text, images, videos, software and the selection and arrangement of content, belongs to us or our licensors and is protected by Indian and international intellectual property laws. You may view and use it for your personal, non-commercial use only. You may not copy, reproduce, sell or create derivative works from it without our written permission. Mantras, scriptures and traditional knowledge in the public domain remain free for all.</p>
</x-legal.section>

<x-legal.section id="liability" :sections="$s">
    <ul>
        <li>We work hard to keep the Platform available and accurate, but we provide it on an "as is" and "as available" basis and do not promise that it will always be uninterrupted or error-free.</li>
        <li>Spiritual services are performed in faith; we are not responsible for any particular spiritual, astrological or personal result.</li>
        <li>To the extent permitted by law, we are not liable for indirect, incidental, special or consequential loss (such as loss of profit, opportunity or goodwill).</li>
        <li>To the extent permitted by law, our total liability for any claim relating to a booking, order or donation is limited to the amount you paid us for that booking, order or donation.</li>
        <li>Nothing in these Terms limits any right you have as a consumer under the Consumer Protection Act, 2019, or any liability that cannot be limited by law.</li>
    </ul>
</x-legal.section>

<x-legal.section id="indemnity" :sections="$s">
    <p>You agree to indemnify and hold harmless {{ $c['brand'] }}, its owners, employees and partners from claims, losses and costs (including reasonable legal fees) arising from your breach of these Terms, your misuse of the Platform, or your violation of any law or anyone else's rights.</p>
</x-legal.section>

<x-legal.section id="termination" :sections="$s">
    <p>We may suspend or close your account, or cancel a booking or order, if you break these Terms, misuse the Platform, act abusively towards a priest or our team, or if required by law. Where we cancel a paid booking or order for reasons not caused by you, we refund you in full. You may close your account at any time by contacting us; records we must keep by law are retained as described in our <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
</x-legal.section>

<x-legal.section id="force-majeure" :sections="$s">
    <p>We are not responsible for delay or failure caused by events beyond our reasonable control, such as natural disasters, extreme weather, epidemics, government orders, strikes, riots, temple closures, internet or power failures. If such an event affects your booking, we will offer you a reschedule or a refund as set out in the <a href="{{ route('refund') }}">Cancellation &amp; Refund Policy</a>.</p>
</x-legal.section>

<x-legal.section id="law" :sections="$s">
    <p>These Terms are governed by the laws of India. Please contact us first so we can try to resolve any dispute amicably within 30 days. If it is not resolved, the courts at <strong>{{ $c['jurisdiction_city'] }}</strong> have jurisdiction, without affecting your right to approach a consumer commission under the Consumer Protection Act, 2019.</p>
</x-legal.section>

<x-legal.section id="grievance" :sections="$s">
    <p>In line with the Information Technology Act, 2000, the rules made under it, and the Consumer Protection (E-Commerce) Rules, 2020, we have appointed a Grievance Officer. You can raise a complaint about a service, an order, a payment, content on the Platform or your personal data with:</p>
    <div class="lg-note rounded-3 p-3 mb-3">
        <p class="mb-1"><strong>{{ $c['grievance_officer']['name'] }}</strong>, {{ $c['grievance_officer']['designation'] }}</p>
        <p class="mb-1">{{ $c['entity_name'] }}, {{ $c['registered_address'] }}</p>
        <p class="mb-0">Email: {{ $c['grievance_officer']['email'] }} &middot; Phone: {{ $c['grievance_officer']['phone'] }}</p>
    </div>
    <p>We acknowledge complaints within 24 hours and aim to resolve them within 15 days of receipt. Please include your booking or order reference so we can help you faster.</p>
</x-legal.section>

<x-legal.section id="changes" :sections="$s">
    <p>We may update these Terms from time to time, for example when we add services or when the law changes. The "Last updated" date at the top shows when they last changed. Important changes will be shown on the Platform or sent to you by email. Bookings and orders already confirmed are governed by the Terms in force when they were made.</p>
</x-legal.section>

@endsection
