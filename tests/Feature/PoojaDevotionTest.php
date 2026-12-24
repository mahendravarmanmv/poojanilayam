<?php

use App\Support\PoojaDevotion;

it('chooses the shloka from the pooja name', function (string $name, string $starts) {
    expect(PoojaDevotion::for($name)['shloka'][0])->toStartWith($starts);
})->with([
    ['Ganapathi Pooja', 'वक्रतुण्ड'],
    ['Ganapati Pooja', 'वक्रतुण्ड'],
    ['Maha Mrityunjaya Homam', 'ॐ त्र्यम्बकं'],
    ['Some Brand New Pooja', 'सर्वे भवन्तु'],
]);

it('gives every pooja a complete shloka and prayer', function () {
    foreach (PoojaDevotion::all() as $text) {
        expect($text['shloka'])->toHaveCount(2)
            ->and($text['deity'])->not->toBeEmpty()
            ->and($text['prayer'])->not->toBeEmpty();
    }
});
