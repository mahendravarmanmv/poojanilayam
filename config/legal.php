<?php

/*
|--------------------------------------------------------------------------
| Legal pages (Terms, Privacy Policy, Refund Policy)
|--------------------------------------------------------------------------
| Business details shown on the three policy pages. Replace every value in
| [square brackets] with the real details (or set the matching .env key)
| before publishing. Phone, email, support hours and address for customer
| support come from the admin "contact" settings, the same ones the footer
| and Contact page use.
*/

return [
    // Date the current text took effect (Y-m-d). Change it whenever the text changes.
    'last_updated' => '2026-12-14',

    'brand' => 'Pooja Go',
    'website' => 'poojago.com',

    // Registered business behind Pooja Go (sole proprietorship, LLP or Pvt Ltd name).
    'entity_name' => env('LEGAL_ENTITY_NAME', '[Legal Entity Name]'),
    'registered_address' => env('LEGAL_REGISTERED_ADDRESS', '[Registered Address]'),
    'gstin' => env('LEGAL_GSTIN', '[GSTIN, if registered]'),

    // Courts that hear disputes, e.g. "Hyderabad, Telangana".
    'jurisdiction_city' => env('LEGAL_JURISDICTION_CITY', '[City, State]'),

    // Grievance Officer (IT Rules 2021, Consumer Protection (E-Commerce) Rules 2020, DPDP Act 2023).
    'grievance_officer' => [
        'name' => env('LEGAL_GRIEVANCE_NAME', '[Grievance Officer Name]'),
        'designation' => env('LEGAL_GRIEVANCE_DESIGNATION', '[Designation]'),
        'email' => env('LEGAL_GRIEVANCE_EMAIL', env('MAIL_SUPPORT_ADDRESS', 'info@poojago.com')),
        'phone' => env('LEGAL_GRIEVANCE_PHONE', '[Grievance Officer Phone]'),
    ],

    // Email for privacy and data requests (access, correction, erasure).
    'privacy_email' => env('LEGAL_PRIVACY_EMAIL', env('MAIL_SUPPORT_ADDRESS', 'info@poojago.com')),
];
