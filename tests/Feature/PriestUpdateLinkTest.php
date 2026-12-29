<?php

use App\Mail\AdminAlertMail;
use App\Models\Language;
use App\Models\PriestUpdate;
use App\Models\PujariProfile;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

beforeEach(fn () => Mail::fake());

it('shows nothing about the priest until the registered mobile number is entered', function () {
    $token = PriestUpdate::issue(linkPriest());

    $response = $this->get(route('priest.update', $token))->assertOk()
        ->assertDontSee('Zqkarthik')->assertDontSee('Ganapathi Homam')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'same-origin');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    // Sending without the check changes nothing.
    $this->post(route('priest.update.store', $token), ['location' => 'Chennai'])->assertRedirect();
    expect(PriestUpdate::query()->where('token_hash', hash('sha256', $token))->first()->details)->toBeNull();

    $this->post(route('priest.update.confirm', $token), ['mobile' => '9812345670']);
    $html = $this->get(route('priest.update', $token))->assertOk()->assertSee('Zqkarthik Sharma')->assertSee('Ganapathi Homam')
        ->assertDontSee('zqlink@example.test')->assertDontSee('9812345670')->getContent();
    expect($html)->not->toContain('style="')->and(substr_count($html, '<h1'))->toBe(1);
});

it('stops the link after five wrong numbers, and when it ends or is replaced', function () {
    $priest = linkPriest();
    $token = PriestUpdate::issue($priest);
    foreach (['9999999999', '', '12345', '9812345671', '9812345672'] as $wrong) {
        $this->post(route('priest.update.confirm', $token), ['mobile' => $wrong])->assertSessionHasErrorsIn('priest', 'mobile');
    }
    $this->post(route('priest.update.confirm', $token), ['mobile' => '9812345670']);
    $this->get(route('priest.update', $token))->assertNotFound()->assertSee('This link has ended');

    $first = openLink($this, $priest);
    $this->get(route('priest.update', $first))->assertOk()->assertSee('Zqkarthik');
    $second = PriestUpdate::issue($priest);
    $this->get(route('priest.update', $first))->assertNotFound();
    // A new link asks for the number again, also in the same browser.
    $this->get(route('priest.update', $second))->assertOk()->assertDontSee('Zqkarthik');

    $this->travel(PriestUpdate::LINK_DAYS)->days();
    $this->travel(1)->minutes();
    $this->get(route('priest.update', $second))->assertNotFound();
    $this->get('/priest-update/' . str_repeat('a', 40))->assertNotFound()->assertSee('This link has ended');
});

it('keeps edits waiting for the team, without touching the website', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $service = $priest->services()->first();
    $griha = centralPooja('Zqgriha Pravesham');

    $form = linkForm($this, $token, [
        'location' => 'Chennai', 'bio' => "Studied in Tirupati.\r\nServed 5 temples.",
        'services' => [poojaRow('keep', [['price' => '3500']], ['id' => $service->id]), poojaRow($griha->id, [['price' => '5000', 'discount' => '4500', 'samagri' => '1']]), ['pooja' => '']],
        'days' => ['1', '0'], 'from1' => '06:00', 'to1' => '12:00', 'from2' => '16:00', 'to2' => '20:00',
        // Locked and internal fields are never read.
        'name' => 'Someone Else', 'display_name' => 'Someone Else', 'mobile' => '9000000000', 'email' => 'x@example.test', 'verification_status' => 'approved', 'photo_path' => 'x',
    ]);
    $this->post(route('priest.update.store', $token), $form)->assertSessionHasNoErrors()->assertSessionHas('priest_update_result', 'sent');

    $update = PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first();
    expect($update->details)->toEqual([
        'location' => 'Chennai', 'bio' => "Studied in Tirupati.\nServed 5 temples.",
        'services' => ['rows' => [
            ['id' => $service->id, 'pooja_id' => null, 'name' => 'Ganapathi Homam', 'duration' => 90, 'packages' => [['type' => 'standard', 'title' => 'Standard', 'price' => 3500, 'discount' => null, 'description' => '', 'samagri' => false]]],
            ['id' => null, 'pooja_id' => $griha->id, 'name' => 'Zqgriha Pravesham', 'duration' => 90, 'packages' => [['type' => 'standard', 'title' => 'Standard', 'price' => 5000, 'discount' => 4500, 'description' => '', 'samagri' => true]]],
        ], 'removed' => []],
        'times' => ['days' => [0, 1], 'windows' => [['06:00', '12:00'], ['16:00', '20:00']]],
    ])->and($update->submitted_at)->not->toBeNull();
    Mail::assertSent(AdminAlertMail::class, 1);

    $fresh = PujariProfile::query()->find($priest->id);
    expect($fresh->location)->toBe('Hyderabad')->and($fresh->user->mobile)->toBe('+91 9812345670')->and($fresh->display_name)->toBe('Zqkarthik Sharma')
        ->and((float) $service->fresh()->price)->toBe(3100.0)->and($fresh->availabilities()->count())->toBe(0);
    $this->get(route('priest.show', $priest->slug))->assertOk()->assertDontSee('Chennai')->assertDontSee('Zqgriha Pravesham');

    // Coming back shows what was sent; putting the old values back takes it back.
    $this->get(route('priest.update', $token))->assertSee('Chennai')->assertSee('Zqgriha Pravesham')->assertSee('value="4500"', false)->assertSee('Waiting for our team to check');
    $this->post(route('priest.update.store', $token), linkForm($this, $token))->assertSessionHas('priest_update_result', 'removed');
    expect($update->fresh()->details)->toBeNull()->and($update->fresh()->submitted_at)->toBeNull();
    $this->post(route('priest.update.store', $token), linkForm($this, $token))->assertSessionHas('priest_update_result', 'nothing');
});

it('does not let a saved detail be emptied, or a bad value in', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $id = $priest->services()->value('id');

    $this->post(route('priest.update.store', $token), linkForm($this, $token, ['location' => ' ', 'experience_years' => '', 'specialization' => '<b>x', 'languages' => [], 'services' => []]))
        ->assertSessionHasErrorsIn('priest', ['location', 'experience_years', 'specialization', 'languages', 'services']);
    $this->post(route('priest.update.store', $token), linkForm($this, $token, [
        'services' => [poojaRow('', [['price' => '']], ['id' => $id]), poojaRow('new:Zqhomam', [['price' => '-1']], ['duration' => 7])], 'languages' => [999999], 'days' => ['9'], 'from1' => ['x'], 'location' => ['a'], 'bio' => ['b'],
    ]))->assertSessionHasErrorsIn('priest', ['services.0.pooja', 'services.0.packages.0.price', 'services.1.packages.0.price', 'services.1.duration', 'languages.0', 'times', 'location', 'bio']);

    foreach ([['days' => ['1']], ['from1' => '06:00', 'to1' => '08:00'], ['days' => ['1'], 'from1' => '08:00', 'to1' => '06:00'],
        ['days' => ['1'], 'from1' => '06:00', 'to1' => '12:00', 'from2' => '11:00', 'to2' => '14:00'], ['days' => ['1'], 'from1' => '06:00', 'to1' => '12:00', 'from2' => '13:00']] as $times) {
        $this->travel(2)->minutes();
        $this->post(route('priest.update.store', $token), linkForm($this, $token, $times))->assertSessionHasErrorsIn('priest', 'times');
    }

    // The page repeats what was typed, with the reason (checked without a session assertion before it, which empties the errors).
    $this->post(route('priest.update.store', $token), linkForm($this, $token, ['location' => 'Typed Town', 'days' => ['1'], 'from1' => '06:00', 'to1' => '12:00', 'from2' => '13:00']));
    $this->get(route('priest.update', $token))->assertOk()->assertSee('Please choose both times')->assertSee('Typed Town');
    expect(PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first()->details)->toBeNull();
});

it('treats another priest\'s pooja as a new one', function () {
    $priest = linkPriest();
    $other = Illuminate\Support\Facades\DB::table('pujari_services')->where('pujari_profile_id', '!=', $priest->id)->first();
    $token = openLink($this, $priest);
    $own = $priest->services()->first();
    $stolen = centralPooja('Zqstolen');

    $this->post(route('priest.update.store', $token), linkForm($this, $token, ['services' => [
        poojaRow('keep', more: ['id' => $own->id]), poojaRow($stolen->id, more: ['id' => $other->id ?? 999999]),
    ]]))->assertSessionHasNoErrors();
    expect(PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first()->details['services'])->toEqual(['removed' => [], 'rows' => [['id' => null, 'pooja_id' => $stolen->id, 'name' => 'Zqstolen', 'duration' => 90, 'packages' => [['type' => 'standard', 'title' => 'Standard', 'price' => 3100, 'discount' => null, 'description' => '', 'samagri' => false]]]]]);
});

it('never offers an old value back when the team corrected the profile meanwhile', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $form = linkForm($this, $token, ['bio' => 'New']);
    PujariProfile::query()->whereKey($priest->id)->update(['location' => 'Warangal']);

    $this->post(route('priest.update.store', $token), $form)->assertSessionHas('priest_update_result', 'refreshed');
    expect(PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first()->details)->toBeNull();
    $this->get(route('priest.update', $token))->assertSee('Our team updated your details')->assertSee('Warangal');
});

it('keeps, replaces and removes the photo sent, and leaves no files behind', function () {
    $priest = linkPriest();
    $token = openLink($this, $priest);
    $row = fn () => PriestUpdate::query()->where('pujari_profile_id', $priest->id)->first();
    $photos = [];

    try {
        $this->post(route('priest.update.store', $token), linkForm($this, $token, ['photo' => UploadedFile::fake()->image('a.jpg', 400, 400)]))->assertSessionHasNoErrors();
        $photos[] = $first = $row()->details['photo'];
        expect(is_file(public_path($first)))->toBeTrue();

        // Sending something else keeps the photo.
        $this->post(route('priest.update.store', $token), linkForm($this, $token, ['location' => 'Chennai']));
        expect($row()->details)->toEqual(['photo' => $first, 'location' => 'Chennai']);

        $this->post(route('priest.update.store', $token), linkForm($this, $token, ['photo' => UploadedFile::fake()->image('b.jpg', 300, 300)]));
        $photos[] = $second = $row()->details['photo'];
        expect($second)->not->toBe($first)->and(is_file(public_path($first)))->toBeFalse()->and(is_file(public_path($second)))->toBeTrue();

        $this->post(route('priest.update.store', $token), linkForm($this, $token, ['remove_photo' => '1']));
        expect($row()->details)->toBeNull()->and(is_file(public_path($second)))->toBeFalse()
            ->and($priest->user->profile->fresh()->profile_photo)->toBeNull();

        $this->post(route('priest.update.store', $token), linkForm($this, $token, ['photo' => UploadedFile::fake()->createWithContent('x.php', '<?php')]))->assertSessionHasErrorsIn('priest', 'photo');
    } finally {
        array_map(fn ($photo) => @unlink(public_path($photo)), $photos);
    }
});
