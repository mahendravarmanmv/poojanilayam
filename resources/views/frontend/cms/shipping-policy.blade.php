@extends('frontend.cms.legal.layout')

@php
    $c = \App\Support\LegalDetails::all();
    $codOn = app(\App\Services\Store\StoreSettings::class)->codEnabled(); // admin > Store Settings > Allow Cash on Delivery

    $legal = [
        'route' => 'shipping',
        'updated' => '2026-12-24', // Cash on Delivery follows the admin switch
        'title' => 'Shipping Policy',
        'seo_title' => 'Shipping Policy | Pooja Go – Delivery Across India',
        'description' => 'Where Pooja Go delivers, dispatch and delivery times, shipping charges, ' . ($codOn ? 'Cash on Delivery, ' : '') . 'order tracking, failed deliveries and prasadam shipping in India.',
        'eyebrow' => 'Shipping & delivery',
        'summary' => 'From sacred samagri to idols and prasadam, here is how we pack, ship and deliver your order across India, what it costs and how to track it.',
        'read_time' => 6,
        'glance_intro' => 'What to expect after you order:',
        'highlights' => [
            ['bi-geo-alt', 'Delivery within India', 'We ship to serviceable pincodes in India. Check your pincode on the product or checkout page.'],
            ['bi-box-seam', 'Usually 3 to 7 working days', 'Orders are dispatched in 1 to 2 working days; the delivery estimate for your pincode is shown at checkout.'],
            $codOn
                ? ['bi-cash-coin', 'Online payment or COD', 'Pay securely online or choose Cash on Delivery where it is available for your pincode.']
                : ['bi-shield-lock', 'Secure online payment', 'Pay safely online with UPI, cards, net banking or wallets.'],
            ['bi-truck', 'Track every order', 'Get tracking details once your order ships and follow it from your account or the Track Order page.'],
        ],
        'sections' => [
            'scope' => 'What this policy covers',
            'areas' => 'Where we deliver',
            'dispatch' => 'Processing and dispatch',
            'delivery-time' => 'Delivery times',
            'charges' => 'Shipping charges',
            ...($codOn ? ['cod' => 'Cash on Delivery'] : []),
            'tracking' => 'Tracking your order',
            'receiving' => 'Receiving your order',
            'failed' => 'Failed delivery and returned parcels',
            'damaged' => 'Damaged, wrong or missing items',
            'prasadam' => 'Prasadam and pooja samagri',
            'digital' => 'Digital products and services',
            'delays' => 'Delays beyond our control',
        ],
    ];
    $s = $legal['sections'];
@endphp

@section('legal_body')

<x-legal.section id="scope" :sections="$s">
    <p>This Shipping Policy applies to products bought from the {{ $c['brand'] }} store and to prasadam or samagri we send for your pooja bookings. It is part of our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>. Returns and refunds are covered in our <a href="{{ route('refund') }}">Cancellation &amp; Refund Policy</a>.</p>
</x-legal.section>

<x-legal.section id="areas" :sections="$s">
    <ul>
        <li>We deliver <strong>only within India</strong>, to addresses with a valid 6-digit pincode. We do not ship internationally at present.</li>
        <li>Enter your pincode on a product page or at checkout to see whether we deliver there, the expected delivery time{{ $codOn ? ', the shipping charge and whether Cash on Delivery is available' : ' and the shipping charge' }}.</li>
        <li>Some remote areas may not be serviceable, or may take longer. If we cannot deliver to your pincode, checkout will tell you before you pay.</li>
        <li>We do not deliver to PO boxes. Please give a complete address with a landmark and a reachable mobile number.</li>
    </ul>
</x-legal.section>

<x-legal.section id="dispatch" :sections="$s">
    <ul>
        <li>{{ $codOn ? 'Online orders are processed once payment is confirmed. Cash on Delivery orders are processed once confirmed by our team.' : 'Orders are processed once payment is confirmed.' }}</li>
        <li>We usually pack and dispatch orders within <strong>1 to 2 working days</strong>. Working days are Monday to Saturday, excluding public holidays and major festivals.</li>
        <li>Made-to-order, personalised or energised items may need more time; any extra time is shown on the product page.</li>
        <li>An order with several items may arrive in more than one parcel. You will not be charged extra for this.</li>
        <li>Items are packed carefully, with extra protection for fragile items such as idols, glass and brass, and liquids such as ghee and oils are sealed against leaks.</li>
    </ul>
</x-legal.section>

<x-legal.section id="delivery-time" :sections="$s">
    <p>Most orders arrive within <strong>3 to 7 working days</strong> of dispatch. The estimate for your pincode is shown at checkout.</p>
    <div class="table-responsive mb-3">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th scope="col">Destination</th><th scope="col">Typical delivery</th></tr>
            </thead>
            <tbody>
                <tr><td>Metro cities</td><td>3 to 5 working days</td></tr>
                <tr><td>Other cities and towns</td><td>4 to 7 working days</td></tr>
                <tr><td>Remote areas, hill states, North-East, islands</td><td>7 to 12 working days</td></tr>
            </tbody>
        </table>
    </div>
    <p>Delivery times are estimates from our courier partners, not guarantees. If an item must arrive before a specific pooja or festival date, please order early or contact us before ordering.</p>
</x-legal.section>

<x-legal.section id="charges" :sections="$s">
    <ul>
        <li>The shipping charge for your order is shown in the cart and at checkout <strong>before you pay</strong>. It depends on your pincode and may be a standard flat fee.</li>
        <li>When a free-shipping offer is active, orders above the stated amount ship free; the cart shows how much more you need to add.</li>
        <li>Digital products do not have a shipping charge.</li>
        @if ($codOn)<li>We do not add any extra fee for Cash on Delivery.</li>@endif
        <li>Prices include applicable taxes unless shown otherwise. No customs duty applies, as we ship only within India.</li>
    </ul>
</x-legal.section>

@if ($codOn)
<x-legal.section id="cod" :sections="$s">
    <ul>
        <li>Cash on Delivery (COD) is offered where it is available for your pincode and order. If it is not available, checkout will ask you to pay online.</li>
        <li>Please keep the exact amount ready. Couriers may not carry change; some offer UPI payment at the door.</li>
        <li>We may confirm a COD order by phone or message before dispatch, and may limit COD for addresses or accounts with repeated refused deliveries.</li>
    </ul>
</x-legal.section>
@endif

<x-legal.section id="tracking" :sections="$s">
    <ul>
        <li>When your order ships, we share the <strong>courier name and tracking number</strong> (and a tracking link where available) by email or message.</li>
        <li>You can follow your order any time from <strong>My Orders</strong> in your account, or on the <a href="{{ route('store.track-order') }}">Track Order</a> page with your order number.</li>
        <li>Tracking updates can take up to 24 hours to appear after dispatch.</li>
    </ul>
</x-legal.section>

<x-legal.section id="receiving" :sections="$s">
    <ul>
        <li>Please check that the outer package is sealed and undamaged before accepting it. If it is visibly damaged, tampered with or much lighter than expected, refuse it or note this with the courier, and tell us.</li>
        <li>We recommend recording a short <strong>unboxing video</strong>, especially for idols and fragile items. It helps us resolve any claim quickly.</li>
        <li>If you are not home, the courier may hand the parcel to someone at the address, a security desk or a neighbour you name. Once delivered as instructed, the order is treated as received.</li>
    </ul>
</x-legal.section>

<x-legal.section id="failed" :sections="$s">
    <ul>
        <li>Couriers usually make up to <strong>3 delivery attempts</strong>. If they cannot reach you or the address is wrong or incomplete, the parcel is returned to us (return to origin).</li>
        <li><strong>Prepaid orders:</strong> once the parcel returns, we can re-ship it (you pay the shipping charge again) or refund the product value less the forward shipping charge.</li>
        @if ($codOn)<li><strong>COD orders</strong> that are refused or undeliverable are cancelled. Repeated refusals may stop COD on your account.</li>@endif
        <li>Want to change the delivery address? Contact us before dispatch. After dispatch, changes depend on the courier and may not be possible.</li>
    </ul>
</x-legal.section>

<x-legal.section id="damaged" :sections="$s">
    <p>If your order arrives damaged, defective, wrong or with items missing, report it within <strong>48 hours of delivery</strong> through the <a href="{{ route('support.contact') }}">Contact Us</a> page, with your order number and clear photos (and the unboxing video if you have one). We will send a free replacement or refund the affected item, as set out in the <a href="{{ route('refund') }}#store">Cancellation &amp; Refund Policy</a>.</p>
</x-legal.section>

<x-legal.section id="prasadam" :sections="$s">
    <ul>
        <li>Where a pooja booking includes prasadam, we send it to the address you give after the pooja is performed. Delivery times are the same as for store orders.</li>
        <li>Prasadam is packed to stay fresh for normal transit times. Sweets and food prasadam should be consumed soon after delivery; please check the packaging for guidance.</li>
        <li>Pooja samagri that the priest uses for your online pooja is not shipped to you; the priest has it ready on the day of the service.</li>
        <li>If prasadam is lost or arrives damaged, tell us within 48 hours of delivery and we will resend it.</li>
    </ul>
</x-legal.section>

<x-legal.section id="digital" :sections="$s">
    <p>Digital products, e-books, reports and online services are delivered to your account or email and are not shipped. Astrology reports and digital pooja videos or photos are shared as described on the service page.</p>
</x-legal.section>

<x-legal.section id="delays" :sections="$s">
    <p>Deliveries can be delayed by events beyond our control, such as extreme weather, floods, strikes, festival rush, government restrictions or courier network problems. We will keep you informed. If an order is badly delayed, contact us and we will help, including cancelling and refunding an undelivered prepaid order where the courier confirms it is lost.</p>
</x-legal.section>

@endsection
