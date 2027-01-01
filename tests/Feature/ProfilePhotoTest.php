<?php

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Storage::fake('public');
    $this->devotee = User::create(['name' => 'Photo Devotee', 'email' => 'photo-' . uniqid() . '@example.test', 'mobile' => '9' . random_int(100000000, 999999999), 'password' => 'Secret#12345', 'status' => 'active']);
    $this->devotee->forceFill(['email_verified_at' => now()])->save();
    $this->form = [
        'first_name' => 'Photo', 'last_name' => 'Devotee', 'email' => $this->devotee->email, 'mobile' => $this->devotee->mobile,
        'preferred_language_id' => DB::table('languages')->value('id')
            ?? DB::table('languages')->insertGetId(['name' => 'Zqlang', 'code' => 'zq', 'created_at' => now(), 'updated_at' => now()]),
    ];
});

it('saves, shows, changes and removes the devotee photo', function () {
    $this->actingAs($this->devotee)
        ->put(route('dashboard.profile.update'), $this->form + ['profile_photo' => UploadedFile::fake()->image('me.jpg', 300, 300)])
        ->assertSessionHasNoErrors()->assertRedirect(route('dashboard.profile'));

    $first = $this->devotee->fresh()->profile->profile_photo;
    Storage::disk('public')->assertExists($first);
    $this->actingAs($this->devotee->fresh())->get(route('dashboard.profile'))->assertOk()
        ->assertSee('/dashboard/profile/photo?v=' . substr(sha1($first), 0, 10), false);

    $response = $this->get(route('dashboard.profile.photo'))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    expect($response->headers->get('Cache-Control'))->toContain('private');

    $this->actingAs($this->devotee->fresh())
        ->put(route('dashboard.profile.update'), $this->form + ['profile_photo' => UploadedFile::fake()->image('new.png', 200, 200)])
        ->assertSessionHasNoErrors();
    expect($this->devotee->fresh()->profile->profile_photo)->not->toBe($first);
    Storage::disk('public')->assertMissing($first);

    $this->actingAs($this->devotee->fresh())
        ->put(route('dashboard.profile.update'), $this->form + ['remove_profile_photo' => '1'])->assertSessionHasNoErrors();
    expect($this->devotee->fresh()->profile->profile_photo)->toBeNull();
    $this->actingAs($this->devotee->fresh())->get(route('dashboard.profile.photo'))->assertNotFound();
});

it('asks visitors to sign in and never opens a file outside the photo folder', function () {
    $this->get(route('dashboard.profile.photo'))->assertRedirect('/login');

    Storage::disk('public')->put('other/secret.txt', 'x');
    $this->devotee->profile()->create(['first_name' => 'Photo', 'profile_photo' => 'other/secret.txt']);
    $this->actingAs($this->devotee)->get(route('dashboard.profile.photo'))->assertNotFound();
});

it('shows a priest photo from the public images', function () {
    $this->devotee->profile()->create(['first_name' => 'Photo', 'profile_photo' => 'images/priests/me.webp']);

    $this->actingAs($this->devotee)->get(route('dashboard.profile'))->assertOk()->assertSee(asset('images/priests/me.webp'), false);
});
