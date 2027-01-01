@extends('frontend.cms.legal.layout')

@php
    $c = \App\Support\LegalDetails::all();

    $legal = [
        'route' => 'privacy',
        'updated' => '2026-12-24', // Razorpay added
        'title' => 'Privacy Policy',
        'seo_title' => 'Privacy Policy | Pooja Go – How We Protect Your Data',
        'description' => 'How Pooja Go collects, uses, shares and protects your personal data, and your rights under India\'s Digital Personal Data Protection Act, 2023.',
        'eyebrow' => 'Your privacy',
        'summary' => 'Your devotion is personal, and so is your data. This policy explains what we collect, why we need it, who we share it with and how you stay in control, in line with Indian data protection law.',
        'read_time' => 11,
        'glance_intro' => 'What matters most about your data:',
        'highlights' => [
            ['bi-bag-x', 'We never sell your data', 'Your details are used only to provide and improve our services, never sold or rented.'],
            ['bi-people', 'Shared only to serve you', 'Priests, couriers and our payment partner get only what they need for your booking or order.'],
            ['bi-credit-card-2-front', 'No card details stored', 'Payments are handled by PayU and Razorpay. We never see your full card number, CVV or UPI PIN.'],
            ['bi-person-gear', 'You stay in control', 'Ask to see, correct or delete your data, or withdraw consent, at any time.'],
        ],
        'sections' => [
            'scope' => 'Who we are and what this covers',
            'collect' => 'Personal data we collect',
            'use' => 'How we use your data',
            'consent' => 'Consent and legal basis',
            'sharing' => 'Who we share it with',
            'payments' => 'Payments',
            'cookies' => 'Cookies and similar technologies',
            'retention' => 'How long we keep your data',
            'security' => 'How we protect your data',
            'rights' => 'Your rights and choices',
            'children' => 'Children',
            'transfers' => 'Where your data is processed',
            'links' => 'Third-party links',
            'grievance' => 'Grievance Officer',
            'changes' => 'Changes to this policy',
        ],
    ];
    $s = $legal['sections'];
@endphp

@section('legal_body')

<x-legal.section id="scope" :sections="$s">
    <p>This Privacy Policy describes how <strong>{{ $c['entity_name'] }}</strong>, registered at {{ $c['registered_address'] }}, which runs {{ $c['brand'] }} ({{ $c['website'] }}) (<strong>"we"</strong>, <strong>"us"</strong>), handles your personal data when you use our website and services.</p>
    <p>We are the <strong>Data Fiduciary</strong> for your personal data under the Digital Personal Data Protection Act, 2023 (<strong>"DPDP Act"</strong>) and the rules made under it. We also follow the Information Technology Act, 2000 and the Information Technology (Reasonable Security Practices and Procedures and Sensitive Personal Data or Information) Rules, 2011.</p>
    <p>By using {{ $c['brand'] }} you agree to this policy. Please also read our <a href="{{ route('terms') }}">Terms &amp; Conditions</a>.</p>
</x-legal.section>

<x-legal.section id="collect" :sections="$s">
    <h3>Information you give us</h3>
    <ul>
        <li><strong>Account details:</strong> name, mobile number, email address and password (stored only in encrypted, hashed form).</li>
        <li><strong>Booking and sankalpa details:</strong> names of the devotee and family members, gotra, nakshatra, rashi, occasion, preferred language, and the date, time and address of the service.</li>
        <li><strong>Astrology details:</strong> date, time and place of birth, and the questions or concerns you share for a consultation, horoscope, kundli or match-making report.</li>
        <li><strong>Delivery details:</strong> name, phone number and shipping address for store orders and prasadam.</li>
        <li><strong>Donation details:</strong> name, contact details, the occasion or dedication you choose, and any message.</li>
        <li><strong>Communications:</strong> messages, support tickets, feedback, reviews, ratings and photos you send us.</li>
        <li><strong>Preferences:</strong> wishlist, saved addresses and how you like to be contacted (email, SMS, WhatsApp or notifications).</li>
    </ul>
    <h3>Information collected automatically</h3>
    <ul>
        <li><strong>Transaction records:</strong> booking, order and donation history, amounts, payment status and transaction references from our payment partner.</li>
        <li><strong>Technical data:</strong> IP address, browser and device type, pages visited, date and time of access, and security logs.</li>
        <li><strong>Cookies:</strong> small files that keep you signed in, protect your session and, if visitor statistics are on, count visits (see <a href="#cookies">Cookies</a>).</li>
    </ul>
    <div class="lg-note rounded-3 p-3 d-flex gap-2">
        <i class="bi bi-heart" aria-hidden="true"></i>
        <span>Religious details such as gotra and nakshatra, and birth details for astrology, are personal to you. We ask for them only to perform the service you book, and treat them with extra care.</span>
    </div>
</x-legal.section>

<x-legal.section id="use" :sections="$s">
    <p>We use your personal data only for clear, specific purposes:</p>
    <ul>
        <li>to create and manage your account and verify your mobile number or email with OTPs;</li>
        <li>to take, confirm, perform and support your bookings, including sharing sankalpa details with the priest or temple performing the ritual;</li>
        <li>to prepare astrology consultations and reports;</li>
        <li>to process and deliver store orders and prasadam;</li>
        <li>to process payments, refunds and donations, and issue invoices and receipts;</li>
        <li>to send booking confirmations, reminders, live-stream links, order updates and service messages;</li>
        <li>to answer your questions, handle complaints and resolve disputes;</li>
        <li>to keep the Platform secure and prevent fraud and misuse;</li>
        <li>to understand how the Platform is used so we can improve it;</li>
        <li>to send offers and festival updates, <strong>only if you have agreed</strong>; you can unsubscribe at any time; and</li>
        <li>to meet our legal, tax and accounting obligations.</li>
    </ul>
</x-legal.section>

<x-legal.section id="consent" :sections="$s">
    <ul>
        <li>We process your personal data on the basis of your <strong>consent</strong>, which you give when you create an account, book a service, place an order or donate, and for the "legitimate uses" the DPDP Act allows, such as complying with law or responding to a medical emergency.</li>
        <li>When you enter details of family members or other people (for example in a sankalpa), you confirm that they know and agree, or that you are their parent or lawful guardian.</li>
        <li>You can <strong>withdraw your consent</strong> at any time by writing to <span class="text-break">{{ $c['privacy_email'] }}</span> or through your account settings. Withdrawal does not affect processing already done, and we may be unable to provide services that need that data.</li>
    </ul>
</x-legal.section>

<x-legal.section id="sharing" :sections="$s">
    <p>We <strong>never sell or rent</strong> your personal data. We share it only as needed to serve you, under confidentiality obligations:</p>
    <div class="table-responsive mb-3">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th scope="col">Who</th><th scope="col">What they receive</th><th scope="col">Why</th></tr>
            </thead>
            <tbody>
                <tr><td>Priests, astrologers and temples</td><td>Name, phone, date and time, sankalpa or birth details</td><td>To perform your booked service</td></tr>
                <tr><td>Courier and delivery partners</td><td>Name, phone and delivery address</td><td>To deliver orders and prasadam</td></tr>
                <tr><td>PayU and Razorpay</td><td>Name, contact details, amount and order reference</td><td>To process payments and refunds</td></tr>
                <tr><td>Email, SMS and messaging providers</td><td>Name, email or phone number and message</td><td>To send OTPs, confirmations and updates</td></tr>
                <tr><td>Google (Google Analytics)</td><td>Pages visited, approximate location (city), device and browser type, and how you reached us; never your name, contact details or booking details</td><td>To count visitors and improve the website</td></tr>
                <tr><td>Google (Google Meet)</td><td>We do not send your booking details. When you join, Google receives the name you join with, your sound and video, and technical data such as your IP address and device type</td><td>To hold your online pooja as a video call</td></tr>
                <tr><td>Hosting and IT service providers</td><td>Data stored on our systems</td><td>To run and secure the Platform</td></tr>
            </tbody>
        </table>
    </div>
    <p>We may also disclose data when required by law, a court order or a government authority, to protect the rights, safety or property of our users, partners or {{ $c['brand'] }}, or in connection with a merger or transfer of our business, in which case this policy will continue to apply.</p>
</x-legal.section>

<x-legal.section id="payments" :sections="$s">
    <p>Online payments are processed by <strong>PayU</strong> or, for store orders, by <strong>Razorpay</strong> if you choose it. Both are payment aggregators regulated by the Reserve Bank of India and compliant with PCI-DSS. Card numbers, CVV, UPI PIN and net-banking passwords are entered on their secure pages and are <strong>never stored by us</strong>. We keep only the transaction reference, amount and status. Their own privacy policies apply to the data they process.</p>
</x-legal.section>

<x-legal.section id="cookies" :sections="$s">
    <p>We use a small number of cookies that are <strong>essential</strong> for the website to work:</p>
    <ul>
        <li><strong>Session cookie</strong> to keep you signed in and remember your cart while you browse;</li>
        <li><strong>Security (XSRF) cookie</strong> to protect forms against cross-site request forgery; and</li>
        <li><strong>"Remember me" cookie</strong>, only if you choose to stay signed in.</li>
    </ul>
    <p>We also use <strong>Google Analytics</strong> to count visitors and see which pages are useful. It sets cookies whose names start with <code>_ga</code>, which last up to 2 years and give your browser a random number. We do not send Google your name, contact details, or order and booking numbers, and its advertising features are switched off. Google may process this data outside India; see <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">how Google uses this data</a>.</p>
    <div class="lg-note rounded-3 p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><strong>Visitor statistics:</strong> <span data-analytics-state aria-live="polite">you can switch them off for this browser at any time.</span></span>
        <button type="button" class="btn pg-btn-outline btn-sm rounded-pill px-3" data-analytics-toggle>Turn visitor statistics off</button>
    </div>
    <p>We do not use advertising cookies. You can block or delete cookies in your browser settings, but signing in and checkout will not work without essential cookies.</p>
</x-legal.section>

<x-legal.section id="retention" :sections="$s">
    <p>We keep personal data only as long as needed for the purpose it was collected, or as the law requires:</p>
    <ul>
        <li><strong>Account and profile data:</strong> while your account is active. When you ask us to delete your account, we erase or anonymise it unless we must keep it by law.</li>
        <li><strong>Booking, order, payment, invoice and donation records:</strong> for the period required by tax and accounting laws (generally up to 8 years).</li>
        <li><strong>Astrology birth details and sankalpa details:</strong> while your account is active, so you can reuse them, or until you ask us to delete them.</li>
        <li><strong>Security and access logs:</strong> for at least one year, as required by law.</li>
        <li><strong>Marketing preferences:</strong> until you unsubscribe or withdraw consent.</li>
    </ul>
</x-legal.section>

<x-legal.section id="security" :sections="$s">
    <p>We use reasonable security practices and procedures to protect your data, including:</p>
    <ul>
        <li>encrypted connections (HTTPS) across the website;</li>
        <li>hashed passwords and OTP verification;</li>
        <li>access to personal data limited to staff and partners who need it, under confidentiality duties;</li>
        <li>protection against common web attacks, limits on repeated login attempts, and regular backups.</li>
    </ul>
    <p>No system is completely secure. If a personal data breach occurs, we will inform the Data Protection Board of India and affected users as required by law, and take steps to limit the harm.</p>
</x-legal.section>

<x-legal.section id="rights" :sections="$s">
    <p>Under the DPDP Act you have the right to:</p>
    <ul>
        <li><strong>Access:</strong> get a summary of the personal data we hold about you and how we use it, and the identities of those we have shared it with;</li>
        <li><strong>Correction and updating:</strong> correct inaccurate or incomplete data and update it; most details can be edited in your account;</li>
        <li><strong>Erasure:</strong> ask us to delete data that is no longer needed, unless we must keep it by law;</li>
        <li><strong>Withdraw consent</strong> at any time, as easily as you gave it;</li>
        <li><strong>Grievance redressal:</strong> complain to our Grievance Officer, and if you are not satisfied, to the Data Protection Board of India; and</li>
        <li><strong>Nominate</strong> a person to exercise your rights if you die or become unable to do so.</li>
    </ul>
    <p>To use any of these rights, write to <span class="text-break">{{ $c['privacy_email'] }}</span> from your registered email or contact us with your registered mobile number. We may verify your identity before acting, and we respond within the time set by law. You can also change your notification preferences in your account at any time. Please give us accurate information and do not file false or frivolous complaints, as the DPDP Act also sets out duties for users.</p>
</x-legal.section>

<x-legal.section id="children" :sections="$s">
    <p>{{ $c['brand'] }} is meant for adults. We do not knowingly create accounts for, or collect data directly from, anyone under 18. A parent or guardian may include a child's name and details in a sankalpa or booking; by doing so they consent on the child's behalf. We do not use children's data for tracking, behavioural monitoring or targeted advertising. If you believe a child has given us personal data without consent, contact us and we will delete it.</p>
</x-legal.section>

<x-legal.section id="transfers" :sections="$s">
    <p>Your data is mainly stored and processed in India. Some service providers (for example email or cloud services) may process data outside India. Where this happens, we transfer data only to countries not restricted by the Government of India, and require the provider to protect it to the standard described in this policy.</p>
</x-legal.section>

<x-legal.section id="links" :sections="$s">
    <p>The Platform may link to other websites, payment pages, video platforms or social media. Their privacy practices are their own, and we are not responsible for them. Please read their privacy policies before sharing data with them.</p>
</x-legal.section>

<x-legal.section id="grievance" :sections="$s">
    <p>For any question, request or complaint about your personal data or this policy, please contact our Grievance Officer:</p>
    <div class="lg-note rounded-3 p-3 mb-3">
        <p class="mb-1"><strong>{{ $c['grievance_officer']['name'] }}</strong>, {{ $c['grievance_officer']['designation'] }}</p>
        <p class="mb-1">{{ $c['entity_name'] }}, {{ $c['registered_address'] }}</p>
        <p class="mb-0">Email: {{ $c['grievance_officer']['email'] }} &middot; Phone: {{ $c['grievance_officer']['phone'] }}</p>
    </div>
    <p>We acknowledge complaints within 24 hours and aim to resolve them within 15 days. If you are not satisfied with our response, you may approach the Data Protection Board of India.</p>
</x-legal.section>

<x-legal.section id="changes" :sections="$s">
    <p>We may update this policy when our services or the law change. The "Last updated" date at the top shows the latest version. If a change significantly affects how we use your data, we will notify you on the Platform or by email and, where required, ask for your consent again.</p>
</x-legal.section>

@endsection
