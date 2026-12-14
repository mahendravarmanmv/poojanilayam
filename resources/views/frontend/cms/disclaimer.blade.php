@extends('frontend.cms.legal.layout')

@php
    $c = \App\Support\LegalDetails::all();

    $legal = [
        'route' => 'disclaimer',
        'title' => 'Disclaimer',
        'seo_title' => 'Disclaimer | Pooja Go – Spiritual Services & Astrology',
        'description' => 'Pooja Go poojas, astrology and content are offered in faith and for guidance only, with no guaranteed outcomes. Read the limits of our information and liability.',
        'eyebrow' => 'Please read',
        'summary' => 'Our poojas, priests, astrology and articles are offered with devotion and care. This disclaimer explains what they can and cannot promise, so you can use them with the right expectations.',
        'read_time' => 5,
        'glance_intro' => 'The essentials in plain words:',
        'highlights' => [
            ['bi-flower1', 'Offered in faith', 'Poojas and rituals are performed with sincerity, but no particular result can be promised.'],
            ['bi-moon-stars', 'Astrology is guidance', 'Readings and predictions guide you; they are not certainties or professional advice.'],
            ['bi-heart-pulse', 'Not medical, legal or financial advice', 'Always consult a qualified professional for health, legal or money matters.'],
            ['bi-calendar-event', 'Dates may vary', 'Festival and muhurat timings can differ by region, tradition and panchang.'],
        ],
        'sections' => [
            'general' => 'General',
            'spiritual' => 'Spiritual and religious services',
            'astrology' => 'Astrology, horoscopes and predictions',
            'professional' => 'Not professional advice',
            'priests' => 'Priests and service partners',
            'content' => 'Accuracy of content',
            'dates' => 'Festival, muhurat and panchang dates',
            'products' => 'Products and images',
            'testimonials' => 'Reviews and testimonials',
            'links' => 'Third-party links and services',
            'availability' => 'Website availability',
            'liability' => 'Limitation of liability',
        ],
    ];
    $s = $legal['sections'];
@endphp

@section('legal_body')

<x-legal.section id="general" :sections="$s">
    <p>The information and services on {{ $c['website'] }} (the <strong>"Platform"</strong>), run by {{ $c['entity_name'] }} as {{ $c['brand'] }}, are provided in good faith for devotional, spiritual and general information purposes. By using the Platform you accept this disclaimer, which should be read with our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>. If anything here conflicts with the Terms, the Terms apply.</p>
</x-legal.section>

<x-legal.section id="spiritual" :sections="$s">
    <ul>
        <li>Poojas, homams, japas, sankalpas and other rituals arranged through the Platform are performed according to tradition and in faith. Their spiritual benefits are matters of personal belief.</li>
        <li>We <strong>do not guarantee</strong> any specific outcome, such as health, wealth, marriage, children, success, relief from doshas or the removal of obstacles. Descriptions of the "benefits" of a pooja reflect traditional beliefs and scriptures, not promises.</li>
        <li>Ritual procedures, mantras and samagri may vary with regional traditions (for example Telugu, Tamil, Kannada or North Indian practice), the sampradaya and the priest's training.</li>
    </ul>
</x-legal.section>

<x-legal.section id="astrology" :sections="$s">
    <ul>
        <li>Horoscopes, daily rashi phal, kundli, match-making and consultations are based on Vedic astrology, which is a traditional system of interpretation, not an exact science.</li>
        <li>Readings depend on the accuracy of the birth date, time and place you provide, and different astrologers may interpret the same chart differently.</li>
        <li>Daily and general horoscopes are written for each zodiac sign as a whole and are not personal predictions.</li>
        <li>Remedies (such as gemstones, mantras, poojas or donations) are suggestions only. Please use your own judgement before acting on any reading, and never take a major decision based only on an astrological prediction.</li>
    </ul>
</x-legal.section>

<x-legal.section id="professional" :sections="$s">
    <div class="lg-note rounded-3 p-3 d-flex gap-2 mb-3">
        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
        <span>Nothing on the Platform is medical, psychological, legal, financial, investment or tax advice.</span>
    </div>
    <p>Please consult a qualified doctor, counsellor, lawyer or financial adviser for those matters. Do not stop or delay medical treatment, or ignore professional advice, because of a pooja, remedy or astrological reading. If you are in distress or have a medical emergency, contact a doctor or emergency services immediately.</p>
</x-legal.section>

<x-legal.section id="priests" :sections="$s">
    <p>Priests, astrologers, temples and other partners listed on the Platform are independent service providers, not our employees. We review their profiles before listing them, but the views, advice and predictions they give are their own. Profile details such as experience, languages and specialisations are provided by them and checked by us as far as reasonably possible.</p>
</x-legal.section>

<x-legal.section id="content" :sections="$s">
    <p>Articles, blog posts, pooja descriptions, mantras, stories and festival guides are prepared from traditional sources and believed to be accurate when published. We do not warrant that all content is complete, current or free of errors, and religious interpretations can differ. If you notice a mistake, please <a href="{{ route('support.contact') }}">tell us</a> and we will review it.</p>
</x-legal.section>

<x-legal.section id="dates" :sections="$s">
    <p>Festival dates, tithis, nakshatras, muhurat and other panchang timings shown on the Platform are calculated or collected in good faith, generally for Indian Standard Time. They can differ by location, regional calendar and tradition, and temples may announce their own timings. For important ceremonies, please confirm the muhurat with your family priest or with the priest you book.</p>
</x-legal.section>

<x-legal.section id="products" :sections="$s">
    <ul>
        <li>Product photos are for illustration. Colours may look different on your screen, and natural or handmade items such as rudraksha, gemstones, wood, brass and idols vary in size, shape, weight, colour and finish.</li>
        <li>Spiritual or astrological properties attributed to products (for example gemstones, yantras or rudraksha) are traditional beliefs, not claims of guaranteed effect.</li>
        <li>Gemstone and rudraksha certificates, where included, are issued by the stated laboratory and reflect its findings.</li>
        <li>Please read product labels and usage instructions before use, especially for oils, incense and items that involve fire.</li>
    </ul>
</x-legal.section>

<x-legal.section id="testimonials" :sections="$s">
    <p>Reviews and testimonials reflect the personal experiences of individual devotees. They are not typical or guaranteed results, and your experience may differ.</p>
</x-legal.section>

<x-legal.section id="links" :sections="$s">
    <p>The Platform may link to or embed third-party websites and services, such as payment pages, video streaming, maps and social media. We do not control them and are not responsible for their content, availability, accuracy or privacy practices. Visiting them is at your own discretion and subject to their terms.</p>
</x-legal.section>

<x-legal.section id="availability" :sections="$s">
    <p>We aim to keep the Platform available and secure, but it may sometimes be unavailable because of maintenance, updates or problems beyond our control. Live streams depend on internet connections and may be interrupted.</p>
</x-legal.section>

<x-legal.section id="liability" :sections="$s">
    <p>To the extent permitted by law, {{ $c['brand'] }} is not liable for any loss or damage arising from reliance on information on the Platform, from spiritual or astrological outcomes, or from the acts of independent partners, beyond the limits set out in our <a href="{{ route('terms') }}#liability">Terms &amp; Conditions</a>. Nothing in this disclaimer limits your rights as a consumer under the Consumer Protection Act, 2019.</p>
</x-legal.section>

@endsection
