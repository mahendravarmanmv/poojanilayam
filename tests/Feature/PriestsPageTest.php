<?php

use App\Models\PujariProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

/** A public (active, approved) priest whose name carries $tag so tests can search for it. */
function testPriest(string $tag, array $overrides = [], bool $available = true): PujariProfile
{
    $user = User::query()->forceCreate([
        'name' => "Priest {$tag}",
        'email' => 'priest-' . Str::lower(Str::random(10)) . '@example.test',
        'password' => bcrypt(Str::random(20)),
        'status' => 'active',
    ]);

    $priest = PujariProfile::query()->forceCreate(array_merge([
        'user_id' => $user->id,
        'pujari_number' => 'TP' . Str::upper(Str::random(8)),
        'display_name' => "Sri {$tag} Sharma " . Str::random(4),
        'location' => 'Hyderabad',
        'experience_years' => 12,
        'profile_status' => 'active',
        'verification_status' => 'approved',
        'is_active' => true,
    ], $overrides));

    DB::table('pujari_experiences')->insert([
        'pujari_profile_id' => $priest->id, 'title' => 'Vedic Chanting', 'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('pujari_availabilities')->insert([
        'pujari_profile_id' => $priest->id, 'availability_type' => 'recurring', 'day_of_week' => 1,
        'start_time' => '06:00:00', 'end_time' => '20:00:00', 'status' => $available ? 'available' : 'unavailable',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return $priest;
}

beforeEach(function () {
    SystemSetting::query()->where('group', 'priests_page')->delete();
});

it('renders the premium page with the default texts', function () {
    $this->get(route('priest.index'))
        ->assertOk()
        ->assertSee('class="pr-hero', false)
        ->assertSee('Find the right priest for')
        ->assertSee('every sacred ritual')
        ->assertSee('Book a priest with confidence')
        ->assertSee('href="' . route('support.contact') . '"', false)
        ->assertSee('images/home/priests/priest-4.webp', false);
});

it('uses the texts and banner image saved in the admin panel', function () {
    $save = function (string $key, string $value) {
        SystemSetting::query()->updateOrCreate(['key' => "priests_page.{$key}"], [
            'group' => 'priests_page', 'value' => $value, 'value_type' => 'string', 'is_public' => true, 'is_active' => true,
        ]);
    };
    $save('hero_title', 'Admin Priest Title');
    $save('hero_highlight', '');
    $save('step_2_title', 'Admin Step Two');
    $save('cta_button_text', 'Admin Call Us');
    $save('hero_image', 'images/priests-page/hero-test.webp');
    $save('list_title', '   '); // blank required text falls back to the default

    $this->get(route('priest.index'))
        ->assertOk()
        ->assertSee('Admin Priest Title')
        ->assertDontSee('every sacred ritual')
        ->assertSee('Admin Step Two')
        ->assertSee('Admin Call Us')
        ->assertSee('images/priests-page/hero-test.webp', false)
        ->assertSee('Book a trusted priest');
});

it('lists public priests from the database with real ratings only', function () {
    $tag = 'Zq' . Str::lower(Str::random(6));
    $priest = testPriest($tag);
    testPriest($tag, ['verification_status' => 'pending', 'display_name' => "Hidden {$tag}"]);

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee($priest->display_name)
        ->assertDontSee("Hidden {$tag}")
        ->assertSee('Showing <strong>1</strong> priest', false)
        ->assertSee('Vedic Chanting')
        ->assertSee('Hyderabad')
        ->assertSee('12+ Years')
        ->assertSee('Available')
        ->assertSee('New')
        ->assertDontSee('4.9')
        ->assertSee('data-pr-share="' . route('priest.show', ['slug' => $priest->display_name]) . '"', false)
        ->assertSee('href="' . route('priest.book', ['slug' => $priest->display_name]) . '"', false);
});

it('pages through more than six priests with working page links', function () {
    $tag = 'Zp' . Str::lower(Str::random(6));
    foreach (range(1, 8) as $i) {
        testPriest($tag);
    }

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee('Showing <strong>8</strong> priests', false)
        ->assertSee('class="pagination', false)
        ->assertSee('page=2', false)
        ->assertDontSee('data-pn-listing', false);

    $this->get(route('priest.index', ['search' => $tag, 'page' => 2]))
        ->assertOk()
        ->assertSee('Showing <strong>8</strong> priests', false);
});

it('filters by language and shows the empty state', function () {
    $tag = 'Zx' . Str::lower(Str::random(6));
    testPriest($tag, [], false);

    $this->get(route('priest.index', ['search' => $tag]))
        ->assertOk()
        ->assertSee('Currently Unavailable')
        ->assertSee('Reset');

    $this->get(route('priest.index', ['search' => $tag, 'language' => 'No Such Language']))
        ->assertOk()
        ->assertSee('No priests found')
        ->assertSee('Show all priests');
});
