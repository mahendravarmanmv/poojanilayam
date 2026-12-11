<?php

use App\Models\DailyHoroscope;
use App\Models\SystemSetting;
use App\Models\ZodiacSign;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function astroEntry(string $slug, string $date, array $overrides = []): DailyHoroscope
{
    $sign = ZodiacSign::query()->where('slug', $slug)->firstOrFail();

    return DailyHoroscope::query()->create(array_merge([
        'zodiac_sign_id' => $sign->id,
        'horoscope_date' => $date,
        'rating' => 4,
        'summary' => "Test summary for {$slug} on {$date}",
        'love' => 'Test love text',
        'lucky_color' => 'Test Saffron',
        'status' => 'published',
    ], $overrides));
}

beforeEach(function () {
    DailyHoroscope::query()->delete();
});

it('has the 12 zodiac signs from the migration', function () {
    expect(ZodiacSign::query()->count())->toBe(12)
        ->and(ZodiacSign::query()->pluck('slug')->all())->toContain('aries', 'pisces');
});

it('shows a graceful empty state when a date has no horoscope', function () {
    $this->get(route('astrology.index', ['date' => '2031-01-05']))
        ->assertOk()
        ->assertSee('Coming soon for 05 January')
        ->assertSee('Select Date')
        ->assertSee('id="select-date"', false)
        ->assertSee('id="todays-horoscope"', false);
});

it('shows published horoscopes for the chosen date and hides drafts', function () {
    $date = today()->addDays(2)->toDateString();
    astroEntry('aries', $date);
    astroEntry('leo', $date, ['status' => 'draft', 'summary' => 'Draft leo text']);
    astroEntry('taurus', today()->addDays(3)->toDateString(), ['summary' => 'Other day text']);

    $this->get(route('astrology.index', ['date' => $date, 'from' => today()->toDateString()]))
        ->assertOk()
        ->assertSee("Test summary for aries on {$date}")
        ->assertDontSee('Draft leo text')
        ->assertDontSee('Other day text')
        ->assertSee("This sign's reading will be published soon.", false)
        ->assertSee(route('astrology.horoscope', ['sign' => 'aries', 'date' => $date]));
});

it('keeps the date strip query links working', function () {
    $this->get('/astrology?date=' . today()->addDays(2)->toDateString() . '&from=' . today()->toDateString())
        ->assertOk()
        ->assertSee('aria-current="date"', false)
        ->assertSee('from=' . today()->toDateString(), false);
});

it('ignores a malformed date instead of failing', function () {
    $this->get('/astrology?date=not-a-date&from=2026-99-99')->assertOk();
    $this->get('/astrology/horoscope?sign=aries&date=bad')->assertOk();
});

it('uses page texts saved in the admin panel', function () {
    SystemSetting::query()->updateOrCreate(['key' => 'astrology.hero_title'], [
        'group' => 'astrology', 'value' => 'Rashiphal Test Title', 'value_type' => 'string', 'is_active' => true,
    ]);

    $this->get(route('astrology.index'))->assertOk()->assertSee('Rashiphal Test Title');
});

it('shows a sign reading with its life areas and lucky details', function () {
    $date = today()->toDateString();
    astroEntry('aries', $date, ['overview' => 'Test overview text']);

    $this->get(route('astrology.horoscope', ['sign' => 'aries', 'date' => $date]))
        ->assertOk()
        ->assertSee("Test summary for aries on {$date}")
        ->assertSee('Test overview text')
        ->assertSee('Test love text')
        ->assertSee('Test Saffron');
});

it('shows a coming soon message for a sign without a reading', function () {
    $this->get(route('astrology.horoscope', ['sign' => 'pisces', 'date' => '2031-01-05']))
        ->assertOk()
        ->assertSee('Pisces reading coming soon');
});

it('keeps the original horoscope page when no sign is given', function () {
    $this->get(route('astrology.horoscope'))->assertOk();
    $this->get(route('astrology.horoscope', ['sign' => 'unknown']))->assertOk();
});
