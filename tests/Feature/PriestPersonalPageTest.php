<?php

use App\Models\PriestPageLink;
use App\Models\PujariProfile;
use App\Models\User;
use App\Support\WebsiteAnalytics;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

uses(DatabaseTransactions::class);

function pagePriest(string $name, array $overrides = []): PujariProfile
{
    $user = User::query()->forceCreate([
        'name' => $name, 'email' => 'page-' . Str::lower(Str::random(10)) . '@example.test',
        'password' => bcrypt(Str::random(20)), 'status' => 'active',
    ]);

    return PujariProfile::query()->forceCreate(array_merge([
        'user_id' => $user->id, 'pujari_number' => 'PG' . Str::upper(Str::random(8)), 'display_name' => $name,
        'location' => 'Hyderabad, Telangana', 'experience_years' => 9,
        'profile_status' => 'active', 'verification_status' => 'approved', 'is_active' => true,
    ], $overrides));
}

function pageTag(): string
{
    return 'zk' . Str::lower(preg_replace('/\d/', 'x', Str::random(8)));
}

it('opens an approved priest at a short address with their services, on the first visit', function () {
    $tag = pageTag();
    $priest = pagePriest("Sri {$tag} Sharma");
    DB::table('pujari_services')->insert([
        'pujari_profile_id' => $priest->id, 'service_name' => 'Griha Pravesham', 'price' => 5100,
        'duration_minutes' => 120, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
    ]);

    $html = $this->get("/{$tag}sharma")->assertOk()->getContent();
    $url = url("/{$tag}sharma");

    expect($html)
        ->toContain("Sri {$tag} Sharma")->toContain('Griha Pravesham')->toContain('₹5,100')
        ->toContain('<link rel="canonical" href="' . $url . '">')
        ->toContain('"@id":"' . $url . '"')
        ->toContain('https://wa.me/?text=')
        ->toContain('href="' . route('priest.book', ['slug' => $priest->slug]) . '"')
        ->not->toContain('id="pgHeader"')
        ->not->toContain('Other trusted priests')
        ->not->toContain('style="')
        ->and(substr_count($html, '<h1'))->toBe(1);

    // The directory profile points search engines to the same address.
    $this->get(route('priest.show', ['slug' => $priest->slug]))->assertOk()
        ->assertSee('<link rel="canonical" href="' . $url . '">', false)
        ->assertSee('id="pgHeader"', false);
});

it('gives priests with the same name different addresses', function () {
    $tag = pageTag();
    $handles = collect(range(1, 3))->map(fn () => PriestPageLink::handleFor(pagePriest("Pandit {$tag} Rao")));

    expect($handles->all())->toBe(["{$tag}rao", "{$tag}raohyderabad", "{$tag}rao2"]);
});

it('hides priests who are not public', function (array $state) {
    $tag = pageTag();
    $priest = pagePriest("Sri {$tag}", $state);
    PriestPageLink::assign($priest, $tag);

    $this->get("/{$tag}")->assertNotFound();
})->with([
    'pending' => [['verification_status' => 'pending']],
    'rejected' => [['verification_status' => 'rejected']],
    'inactive' => [['is_active' => false]],
    'incomplete' => [['profile_status' => 'incomplete']],
]);

it('redirects earlier addresses, capitals and hyphens to the current address', function () {
    $tag = pageTag();
    $priest = pagePriest("Sri {$tag} Sharma");
    PriestPageLink::handleFor($priest);
    PriestPageLink::assign($priest, "{$tag}garu");

    $this->get("/{$tag}sharma?ref=card")->assertRedirect(url("/{$tag}garu?ref=card"));
    $this->get('/' . Str::upper($tag) . '-Garu')->assertRedirect(url("/{$tag}garu"));

    // Going back to the first address works too.
    PriestPageLink::assign($priest, "{$tag}sharma");
    $this->get("/{$tag}sharma")->assertOk();
    $this->get("/{$tag}garu")->assertRedirect(url("/{$tag}sharma"));
    expect(PriestPageLink::query()->where('pujari_profile_id', $priest->id)->where('is_current', true)->count())->toBe(1);
});

it('never lets a priest take an address the website uses', function () {
    // A priest's address has no dot, so /sitemap.xml counts as "sitemap", like the files below.
    $routes = collect(Route::getRoutes()->getRoutes())
        ->map(fn ($route) => pathinfo(explode('/', trim($route->uri(), '/'))[0], PATHINFO_FILENAME))
        ->filter(fn ($part) => $part !== '' && !str_contains($part, '{'));
    $files = collect(scandir(public_path()))->map(fn ($name) => pathinfo($name, PATHINFO_FILENAME));

    $free = $routes->merge($files)->map(fn ($part) => PriestPageLink::normalize($part))->unique()
        ->filter(fn ($part) => PriestPageLink::problemWith($part) === null)->values()->all();

    expect($free)->toBe([])
        ->and(PriestPageLink::handleFor(pagePriest('Sri Store')))->not->toBe('store');
    $this->get('/store')->assertOk()->assertDontSee('pp-site-bar', false);
});

it('gives unknown addresses the normal not-found page', function () {
    $this->get('/' . pageTag())->assertNotFound()->assertSee('id="pgHeader"', false);
    $this->get('/wp-login.php')->assertNotFound();
});

it('reports the page name to Analytics', function () {
    $request = Request::create('/karthiksharma');
    $request->setRouteResolver(fn () => Route::getRoutes()->match($request));

    expect(WebsiteAnalytics::pagePath($request))->toBe('/karthiksharma');
});

it('shows neighbouring days with the same hours as one line', function () {
    $day = '6:00 AM - 12:00 PM';
    $group = fn (array $hours) => \App\Services\Priests\PriestProfilePage::groupHours($hours);

    expect($group([['Monday', $day], ['Tuesday', $day], ['Thursday', $day], ['Friday', '4:00 PM - 9:00 PM']]))
        ->toBe([['Monday – Tuesday', $day], ['Thursday', $day], ['Friday', '4:00 PM - 9:00 PM']])
        ->and($group(array_map(fn ($name) => [$name, $day], ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])))
        ->toBe([['Every day', $day]])
        ->and($group([]))->toBe([]);
});
