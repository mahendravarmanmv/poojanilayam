<?php

use App\Models\ContactEnquiry;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function contactPayload(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Lakshmi',
        'last_name' => 'Sharma',
        'email' => 'lakshmi@example.test',
        'mobile' => '9876543210',
        'reason' => 'pooja_booking',
        'subject' => 'Change my pooja date',
        'message' => 'Please move my booking to Sunday.',
        'consent' => '1',
    ], $overrides);
}

it('renders the contact page with SEO tags, ContactPage data and one h1', function () {
    $html = $this->get(route('support.contact'))->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<link rel="canonical" href="' . route('support.contact') . '">')
        ->and($html)->toContain('"@type":"ContactPage"')
        ->and($html)->toContain('"@type":"ContactPoint"')
        ->and($html)->toContain('id="contactForm"')
        ->and($html)->toContain('href="mailto:')
        ->and($html)->toContain('href="tel:')
        ->and($html)->not->toContain('not configured')
        ->and($html)->not->toContain('reason-digital_pooja')
        ->and($html)->not->toContain('reason-temple_services')
        ->and($html)->not->toContain('style="');
});

it('saves a valid enquiry with its enquiry type', function () {
    $this->post(route('support.contact.submit'), contactPayload())
        ->assertRedirect(route('support.contact') . '#contact-form')
        ->assertSessionHas('success');

    $enquiry = ContactEnquiry::query()->where('email', 'lakshmi@example.test')->latest('id')->first();

    expect($enquiry)->not->toBeNull()
        ->and($enquiry->name)->toBe('Lakshmi Sharma')
        ->and($enquiry->status)->toBe('new')
        ->and($enquiry->message)->toStartWith("Enquiry Type: Pooja Booking\n\n");
});

it('rejects an unknown enquiry type, a bad mobile and missing consent', function () {
    $this->from(route('support.contact'))
        ->post(route('support.contact.submit'), contactPayload(['reason' => 'hack', 'mobile' => 'abc', 'consent' => null]))
        ->assertRedirect(route('support.contact'))
        ->assertSessionHasErrors(['reason', 'mobile', 'consent']);

    expect(ContactEnquiry::query()->where('email', 'lakshmi@example.test')->exists())->toBeFalse();
});

it('shows errors next to the fields and keeps what was typed', function () {
    $html = $this->followingRedirects()
        ->from(route('support.contact'))
        ->post(route('support.contact.submit'), contactPayload(['email' => 'not-an-email']))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('value="Lakshmi"')
        ->and($html)->toContain('is-invalid');
});

it('quietly drops spam that fills the hidden field', function () {
    $this->post(route('support.contact.submit'), contactPayload(['website' => 'http://spam.test']))
        ->assertRedirect(route('support.contact') . '#contact-form');

    expect(ContactEnquiry::query()->where('email', 'lakshmi@example.test')->exists())->toBeFalse();
});
