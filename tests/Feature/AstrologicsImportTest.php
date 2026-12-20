<?php

use App\Models\DailyHoroscope;
use App\Models\ZodiacSign;
use App\Services\Astrology\AstrologicsHoroscopeImporter;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Sleep;

uses(DatabaseTransactions::class);

function astrologicsSign(string $sign, array $overrides = []): array
{
    return array_replace_recursive([
        'sign' => $sign,
        'sign_label' => ucfirst($sign),
        'period' => 'daily',
        'reading' => "A steady day for {$sign}. Plans you made earlier start to move. Keep your word and stay patient.",
        'scores' => ['love' => 66, 'career' => 58, 'health' => 37, 'money' => 51],
        'score_notes' => ['love' => 'Strong', 'career' => 'Favourable', 'health' => 'Take care', 'money' => 'Steady'],
        'lucky' => ['color' => 'Saffron', 'number' => '7', 'day' => 'Monday', 'gem' => 'Ruby', 'time' => '5-7 PM', 'mood' => 'Focused'],
    ], $overrides);
}

function fakeAstrologics(?array $signs = null, int $status = 200): void
{
    $signs ??= ZodiacSign::query()->pluck('slug')->map(fn ($slug) => astrologicsSign($slug))->all();

    Http::fake([
        'api.astrologics.in/*' => Http::response(
            $status === 200 ? ['data' => ['period' => 'daily', 'signs' => $signs], 'meta' => [], 'warnings' => []] : ['error' => 'nope'],
            $status,
        ),
    ]);
}

beforeEach(function () {
    DailyHoroscope::query()->delete();
    config(['services.astrologics.key' => 'al_test_key', 'services.astrologics.base_url' => 'https://api.astrologics.in']);
});

it('does nothing and calls nothing without an API key', function () {
    config(['services.astrologics.key' => null]);
    Http::fake();

    expect(app(AstrologicsHoroscopeImporter::class)->importDate(today()))->toBe(0);
    Http::assertNothingSent();
    $this->artisan('astrology:import-horoscopes')->expectsOutputToContain('ASTROLOGICS_API_KEY is not set')->assertSuccessful();
});

it('imports all 12 signs for a date with mapped fields', function () {
    fakeAstrologics();
    $date = today()->addDay();

    expect(app(AstrologicsHoroscopeImporter::class)->importDate($date))->toBe(12);

    $aries = DailyHoroscope::query()->whereDate('horoscope_date', $date)
        ->whereHas('sign', fn ($q) => $q->where('slug', 'aries'))->firstOrFail();

    expect($aries->status)->toBe('published')
        ->and($aries->summary)->toBe('A steady day for aries.')
        ->and($aries->overview)->toBe('Plans you made earlier start to move. Keep your word and stay patient.')
        ->and($aries->rating)->toBe(4.0)
        ->and($aries->love)->toBe('A strong day for love. Make the most of it.')
        ->and($aries->health)->toBe('Take care with health today. Be patient and avoid big decisions.')
        ->and($aries->finance)->toBe('Steady for money matters today. Keep a calm, even pace.')
        ->and($aries->family)->toBeNull()
        ->and($aries->lucky_number)->toBe('7')
        ->and($aries->lucky_color)->toBe('Saffron')
        ->and($aries->lucky_time)->toBe('5-7 PM');

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer al_test_key')
        && str_starts_with($request->url(), 'https://api.astrologics.in/v1/horoscope?')
        && $request['period'] === 'daily'
        && $request['date'] === $date->toDateString());
});

it('never overwrites readings written in the admin panel, drafts included', function () {
    fakeAstrologics();
    $date = today();
    $aries = ZodiacSign::query()->where('slug', 'aries')->firstOrFail();
    $leo = ZodiacSign::query()->where('slug', 'leo')->firstOrFail();
    DailyHoroscope::query()->create(['zodiac_sign_id' => $aries->id, 'horoscope_date' => $date, 'summary' => 'Admin aries text', 'status' => 'published']);
    DailyHoroscope::query()->create(['zodiac_sign_id' => $leo->id, 'horoscope_date' => $date, 'summary' => 'Admin leo draft', 'status' => 'draft']);

    expect(app(AstrologicsHoroscopeImporter::class)->importDate($date))->toBe(10);

    expect(DailyHoroscope::query()->where('zodiac_sign_id', $aries->id)->whereDate('horoscope_date', $date)->value('summary'))->toBe('Admin aries text')
        ->and(DailyHoroscope::query()->where('zodiac_sign_id', $leo->id)->whereDate('horoscope_date', $date)->value('status'))->toBe('draft');
});

it('skips the API call when a date already has all 12 readings', function () {
    fakeAstrologics();
    $importer = app(AstrologicsHoroscopeImporter::class);
    $importer->importDate(today());

    expect($importer->importDate(today()))->toBe(0);
    Http::assertSentCount(1);
});

it('imports the configured number of days through the console command', function () {
    fakeAstrologics();

    $this->artisan('astrology:import-horoscopes', ['--days' => 3])
        ->expectsOutputToContain('Added 36 horoscope reading(s).')
        ->assertSuccessful();

    expect(DailyHoroscope::query()->distinct()->count('horoscope_date'))->toBe(3);
    Http::assertSentCount(3);
});

it('adds nothing and does not fail when the API is down', function () {
    Sleep::fake();
    fakeAstrologics(status: 500);

    expect(app(AstrologicsHoroscopeImporter::class)->importDate(today()))->toBe(0)
        ->and(DailyHoroscope::query()->count())->toBe(0);
    Http::assertSentCount(2); // first try plus one retry
});

it('skips readings with missing text or unknown signs', function () {
    fakeAstrologics([
        astrologicsSign('aries', ['reading' => '']),
        astrologicsSign('unknown-sign'),
        'not an array',
        astrologicsSign('taurus', ['scores' => 'n/a', 'score_notes' => null, 'lucky' => ['number' => [3, 9]]]),
    ]);
    expect(app(AstrologicsHoroscopeImporter::class)->importDate(today()))->toBe(1);

    $taurus = DailyHoroscope::query()->firstOrFail();
    expect($taurus->rating)->toBeNull()
        ->and($taurus->love)->toBeNull()
        ->and($taurus->lucky_number)->toBe('3, 9');
});

it('strips markup and keeps the summary within its column', function () {
    fakeAstrologics([astrologicsSign('aries', ['reading' => '<b>'.str_repeat('word ', 120).'</b>'])]);
    app(AstrologicsHoroscopeImporter::class)->importDate(today());

    $row = DailyHoroscope::query()->firstOrFail();
    expect($row->overview)->not->toContain('<b>')
        ->and(mb_strlen($row->summary))->toBeLessThanOrEqual(300);
});

it('registers the nightly import in the scheduler', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_starts_with((string) $event->description, 'astrology:import-horoscopes'));

    expect($events)->toHaveCount(2)
        ->and($events->pluck('expression')->all())->toBe(['10 0 * * *', '10 6 * * *']);
});

it('shows imported readings with the disclaimer and four life areas', function () {
    if (! Route::has('astrology.index')) {
        $this->markTestSkipped('The Astrology pages are temporarily hidden.');
    }

    fakeAstrologics();
    app(AstrologicsHoroscopeImporter::class)->importDate(today());

    $this->get(route('astrology.index'))
        ->assertOk()
        ->assertSee('A steady day for aries.')
        ->assertSee('not a prediction or professional advice')
        ->assertSee('row-cols-md-4', false)
        ->assertDontSee('>Family<', false);

    $this->get(route('astrology.horoscope', ['sign' => 'aries', 'date' => today()->toDateString()]))
        ->assertOk()
        ->assertSee('A strong day for love.')
        ->assertSee('Steady for money matters today.')
        ->assertSee('Saffron')
        ->assertSee('not a prediction or professional advice');
});

it('maps the score range onto 2 to 5 stars and keeps longer notes as written', function () {
    fakeAstrologics([
        astrologicsSign('aries', ['scores' => ['love' => 72, 'career' => 69, 'health' => 71, 'money' => 70]]),
        astrologicsSign('taurus', ['scores' => ['love' => 30, 'career' => 30, 'health' => 30, 'money' => 30], 'score_notes' => ['love' => 'A gentle talk clears the air tonight.']]),
    ]);
    app(AstrologicsHoroscopeImporter::class)->importDate(today());

    $rows = DailyHoroscope::query()->with('sign')->get()->keyBy(fn ($row) => $row->sign->slug);
    expect($rows['aries']->rating)->toBe(5.0)
        ->and($rows['taurus']->rating)->toBe(2.0)
        ->and($rows['taurus']->love)->toBe('A gentle talk clears the air tonight.');
});
