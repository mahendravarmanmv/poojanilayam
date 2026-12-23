<?php

use App\Mail\AdminAlertMail;
use App\Mail\PriestRegistrationReceivedMail;
use App\Models\Language;
use App\Models\PujariProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

uses(DatabaseTransactions::class);

function joinPayload(array $overrides = []): array
{
    $language = Language::query()->firstOrCreate(['name' => 'Telugu'], ['code' => 'te']);

    return array_merge([
        'name' => 'Zqkarthik  Sharma',
        'mobile' => '+91 98123 45670',
        'email' => 'Zqkarthik@Example.test',
        'location' => 'Hyderabad',
        'experience_years' => '12',
        'specialization' => 'Vedic Poojas',
        'languages' => [$language->id],
        'bio' => 'Studied in Tirupati.',
        'services' => [
            ['name' => 'Ganapathi Homam', 'price' => '3100', 'duration' => '90'],
            ['name' => '', 'price' => '', 'duration' => ''],
        ],
        'consent' => '1',
    ], $overrides);
}

function joinedPriest(): ?PujariProfile
{
    return PujariProfile::query()->whereHas('user', fn ($q) => $q->where('email', 'zqkarthik@example.test'))->first();
}

it('renders the registration page with SEO tags and no inline styles', function () {
    $html = $this->get('/join-as-priest')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<link rel="canonical" href="' . route('priest.join') . '">')
        ->and($html)->toContain('og:image')
        ->and($html)->toContain('"@type":"BreadcrumbList"')
        ->and($html)->not->toContain('style="');
});

it('links to the registration page from the priests page, footer and sign-up page', function () {
    expect(substr_count($this->get(route('priest.index'))->assertOk()->getContent(), route('priest.join')))->toBeGreaterThanOrEqual(2);
    $this->get(route('auth.register'))->assertOk()->assertSee('I am a priest');
});

it('saves a registration as pending, with services, and emails the priest and the team', function () {
    Mail::fake();

    $this->post(route('priest.join.store'), joinPayload())
        ->assertRedirect(route('priest.join') . '#join-form')
        ->assertSessionHas('priest_registered', 'Zqkarthik Sharma');

    $priest = joinedPriest();
    expect($priest)->not->toBeNull()
        ->and($priest->verification_status)->toBe('pending')
        ->and($priest->is_active)->toBeFalse()
        ->and($priest->location)->toBe('Hyderabad')
        ->and($priest->user->mobile)->toBe('9812345670')
        ->and($priest->services)->toHaveCount(1)
        ->and($priest->services[0]->duration_minutes)->toBe(90)
        ->and($priest->languages)->toHaveCount(1)
        ->and($priest->verifications)->toHaveCount(1);

    Mail::assertSent(PriestRegistrationReceivedMail::class, fn ($mail) => $mail->hasTo('zqkarthik@example.test'));
    Mail::assertSent(AdminAlertMail::class, 1);
});

it('renders both emails', function () {
    $this->post(route('priest.join.store'), joinPayload());

    $html = (new PriestRegistrationReceivedMail(joinedPriest()->load(['user', 'experiences', 'languages.language', 'services'])))->render();
    expect($html)->toContain('Ganapathi Homam')->and($html)->toContain('not on the website yet');
});

it('keeps a new registration off every public page until it is approved', function () {
    $this->post(route('priest.join.store'), joinPayload());
    $priest = joinedPriest();

    $this->get(route('priest.show', $priest->slug))->assertNotFound();
    $this->get(route('priest.book', $priest->slug))->assertNotFound();
    $this->get(route('priest.index', ['search' => 'Zqkarthik']))->assertOk()->assertDontSee('Zqkarthik Sharma');
    $this->get(route('home'))->assertOk()->assertDontSee('Zqkarthik Sharma');
    $this->get(route('search', ['q' => 'Zqkarthik']))->assertOk()->assertDontSee('Zqkarthik Sharma');

    $priest->update(['verification_status' => 'approved', 'is_active' => true, 'profile_status' => 'active']);
    $this->get(route('priest.show', $priest->slug))->assertOk()->assertSee('Ganapathi Homam');
});

it('never lets the form approve itself', function () {
    $this->post(route('priest.join.store'), joinPayload(['verification_status' => 'approved', 'is_active' => 1, 'profile_status' => 'active']));

    expect(joinedPriest()->verification_status)->toBe('pending')->and(joinedPriest()->is_active)->toBeFalse();
});

it('rejects bad details and says which', function () {
    $this->from(route('priest.join'))
        ->post(route('priest.join.store'), joinPayload([
            'name' => 'http://spam.test', 'mobile' => '12345', 'email' => 'nope', 'languages' => [999999],
            'services' => [['name' => 'Homam', 'price' => '-5', 'duration' => '7'], ['name' => 'homam', 'price' => '10', 'duration' => '60']],
            'consent' => null,
        ]))
        ->assertRedirect(route('priest.join'))
        ->assertSessionHasErrorsIn('priest', ['name', 'mobile', 'email', 'languages.0', 'services.0.price', 'services.0.duration', 'services.1.name', 'consent']);

    $this->post(route('priest.join.store'), joinPayload(['services' => [['name' => '']]]))->assertSessionHasErrorsIn('priest', ['services']);
    $this->post(route('priest.join.store'), joinPayload(['services' => 'x', 'name' => ['a'], 'mobile' => ['b'], 'email' => ['c']]))->assertSessionHasErrorsIn('priest', ['services', 'name', 'mobile', 'email']);
});

it('shows server errors on the page without repeating them in the newsletter form', function () {
    $html = $this->followingRedirects()->from(route('priest.join'))
        ->post(route('priest.join.store'), joinPayload(['experience_years' => '']))->assertOk()->getContent();

    expect($html)->toContain('data-pj-start="2"')->and($html)->toContain('Zqkarthik Sharma')->and($html)->toContain('value="Ganapathi Homam"');
});

it('refuses a mobile or email that is already registered, however it was typed', function () {
    User::query()->forceCreate(['name' => 'Old', 'email' => 'zqkarthik@example.test', 'mobile' => '+91 9812345670', 'password' => 'x', 'status' => 'active']);

    $this->post(route('priest.join.store'), joinPayload())->assertSessionHasErrorsIn('priest', ['mobile', 'email']);
    expect(joinedPriest())->toBeNull();
});

it('redraws the photo, so nothing hidden in the file is kept', function () {
    $file = UploadedFile::fake()->image('me.jpg', 1600, 1200);
    file_put_contents($file->getRealPath(), '<?php echo "hidden"; ?>', FILE_APPEND);

    $this->post(route('priest.join.store'), joinPayload(['photo' => $file]))->assertSessionHasNoErrors();

    $path = public_path(joinedPriest()->user->profile->profile_photo);
    try {
        [$width, $height] = getimagesize($path);
        expect([$width, $height])->toBe([1000, 750])
            ->and(file_get_contents($path))->not->toContain('<?php')
            ->and(pathinfo($path, PATHINFO_EXTENSION))->toBeIn(['webp', 'jpg']);
    } finally {
        @unlink($path);
    }
});

it('refuses a file that is not a photo', function () {
    $this->post(route('priest.join.store'), joinPayload(['photo' => UploadedFile::fake()->createWithContent('me.php', '<?php echo 1;')]))
        ->assertSessionHasErrorsIn('priest', ['photo']);
    expect(joinedPriest())->toBeNull();
});

it('quietly drops spam that fills the hidden field', function () {
    $this->post(route('priest.join.store'), joinPayload(['website' => 'http://spam.test']))->assertRedirect();
    expect(joinedPriest())->toBeNull();
});

it('offers Login, Register and priest registration on the home page to visitors only', function () {
    $user = User::query()->create(['name' => 'Zq Devotee', 'email' => 'zqdevotee@example.test', 'password' => bcrypt('secret-pass-1'), 'status' => 'active']);

    $this->get('/')->assertOk()
        ->assertSee('Join as a Priest')->assertSee('I am a devotee')->assertSee('I am a priest')
        ->assertSee(route('auth.login'))->assertSee(route('auth.register'))->assertSee(route('priest.join'));

    // Signed-in people keep their account menu.
    $this->actingAs($user)->get('/')->assertOk()->assertDontSee('I am a devotee')->assertSee('Zq');
});
