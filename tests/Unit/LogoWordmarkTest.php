<?php

use App\View\Components\Logo\Wordmark;

test('it splits the app name around the keyhole "o" of the last word', function (?string $name, string $plain, string $beforeKeyhole, string $afterKeyhole, bool $hasKeyhole) {
    $wordmark = new Wordmark($name);

    expect($wordmark->plain)->toBe($plain)
        ->and($wordmark->beforeKeyhole)->toBe($beforeKeyhole)
        ->and($wordmark->afterKeyhole)->toBe($afterKeyhole)
        ->and($wordmark->hasKeyhole)->toBe($hasKeyhole);
})->with([
    'the app name' => ['Airbnb Clone', 'airbnb', 'cl', 'ne', true],
    'three words: only the last one is blue' => ['Big Old Houses', 'big old', 'h', 'uses', true],
    'one word' => ['Roomio', '', 'r', 'omio', true],
    'an "o" as the first letter' => ['Our Oasis', 'our', '', 'asis', true],
    'an "o" as the last letter' => ['Casa Lido', 'casa', 'lid', '', true],
    'two "o": only the first one is a keyhole' => ['Casa Rondo', 'casa', 'r', 'ndo', true],
    'no "o" in the last word' => ['Home Swap', 'home', 'swap', '', false],
    'extra spaces' => ['  Airbnb    Clone  ', 'airbnb', 'cl', 'ne', true],
    'an empty name' => ['', '', '', '', false],
]);
