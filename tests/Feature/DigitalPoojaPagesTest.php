<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;

uses(DatabaseTransactions::class);

it('no longer has the sample pages', function (string $page, string $view) {
    $this->get('/digital-pooja/ganapathi-digital-pooja/' . $page)->assertNotFound();
    $this->get('/digital-pooja/x/' . $page)->assertNotFound();
    expect(view()->exists('frontend.digital-poojas.' . $view))->toBeFalse();
})->with([['booking-success', 'booking-success'], ['live', 'live'], ['join-live', 'join'], ['recording', 'recording']]);

it('keeps the digital pooja page', function () {
    $this->get(route('digital-pooja.index'))->assertOk();
});

it('shows a scheduled digital booking without the link to a sample page', function () {
    $this->actingAs(accountUser())->get(route('dashboard.digital-bookings'))->assertOk();

    $booking = ['id' => 'DP-1', 'pooja' => 'Ganapathi Pooja', 'date' => '1 January 2027', 'time' => '07:00 AM', 'status' => 'Scheduled', 'status_class' => 'primary',
        'amount' => 251.0, 'priest' => 'Not assigned', 'sankalp' => 'Pending', 'photo_video' => 'Pending', 'icon' => 'bi-camera-video'];
    $this->view('frontend.dashboard.digital-bookings', ['digitalBookings' => new LengthAwarePaginator([$booking], 1, 10), 'scheduledBookings' => collect([$booking]),
        'completedBookings' => collect(), 'mediaAvailable' => collect()])->assertSee('View Details')->assertDontSee('View Session')->assertDontSee('join-live');
});

it('has every digital pooja and sitemap route name the website uses', function () {
    $missing = [];
    foreach ([app_path(), resource_path('views'), base_path('routes')] as $folder) {
        foreach (Illuminate\Support\Facades\File::allFiles($folder) as $file) {
            if ($file->getExtension() === 'php' && preg_match_all('~(?<![>\w])(?:route|to_route)\(\s*\'([a-z0-9.\-_]+)\'\s*[,)]~i', $file->getContents(), $names)) {
                foreach ($names[1] as $name) {
                    if (str_starts_with($name, 'digital-pooja.') || str_starts_with($name, 'sitemap')) {
                        Illuminate\Support\Facades\Route::has($name) || $missing[] = $name . ' in ' . $file->getRelativePathname();
                    }
                }
            }
        }
    }
    expect($missing)->toBe([]);
});
