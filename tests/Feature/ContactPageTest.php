<?php

use App\Models\ContactEnquiry;
use App\Support\ContactSpamGuard;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;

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
        'form_opened' => Crypt::encryptString((string) now()->subMinute()->timestamp),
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

it('refuses web links in the name, subject or message', function (string $field, string $value) {
    $this->from(route('support.contact'))
        ->post(route('support.contact.submit'), contactPayload([$field => $value]))
        ->assertRedirect(route('support.contact'))
        ->assertSessionHasErrors([$field]);

    expect(ContactEnquiry::query()->where('email', 'lakshmi@example.test')->exists())->toBeFalse();
})->with([
    'link in first name' => ['first_name', 'Hi http://poojago.com/glinomes0711 Owner'],
    'website as last name' => ['last_name', 'cheap-seo.com'],
    'link in subject' => ['subject', 'Pooja Booking www.spam.example'],
    'link in message' => ['message', 'Hello http://poojago.com/glinomes0711 Administrator'],
    'link without http' => ['message', 'See bit.ly/abc123 now'],
    'HTML link' => ['message', 'Click <a href=//spam.example>here</a>'],
]);

it('accepts the way real customers write', function (array $fields) {
    $this->post(route('support.contact.submit'), contactPayload($fields))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');
})->with([
    'initials' => [['first_name' => 'Dr.S.Kumar', 'last_name' => 'S/O Rama Rao']],
    'Telugu' => [['first_name' => 'లక్ష్మి', 'last_name' => 'శర్మ', 'message' => 'నా పూజ తేదీ మార్చండి.']],
    'site, email and amounts in words' => [['subject' => 'Payment on poojago.com failed', 'message' => "I paid Rs.500/- on poojago.com.Please check.\nMail me at lakshmi.r@gmail.com/9876543210. Mr.Rao/Mrs.Rao, 10.30am/11am, order PN-2026/12."]],
]);

it('holds a form sent within seconds and accepts it on the next try', function () {
    $stamp = ContactSpamGuard::stamp();

    // The page comes back with the original stamp and what was typed, so sending again a little later works.
    $this->followingRedirects()
        ->from(route('support.contact'))
        ->post(route('support.contact.submit'), contactPayload(['form_opened' => $stamp]))
        ->assertOk()
        ->assertSee('press Send enquiry again')
        ->assertSee('value="' . $stamp . '"', false)
        ->assertSee('value="Lakshmi"', false);
    expect(ContactEnquiry::query()->where('email', 'lakshmi@example.test')->exists())->toBeFalse();

    $this->travel(ContactSpamGuard::MIN_SECONDS)->seconds();
    $this->followingRedirects()->post(route('support.contact.submit'), contactPayload(['form_opened' => $stamp]))->assertOk()->assertSee('Thank you for contacting us.');
});

it('refuses a form without a stamp from this site', function (mixed $stamp) {
    $this->post(route('support.contact.submit'), contactPayload(['form_opened' => $stamp]))->assertSessionHasErrors('form_opened');
})->with(['missing' => [null], 'made up' => ['1700000000'], 'array' => [['x']]]);
