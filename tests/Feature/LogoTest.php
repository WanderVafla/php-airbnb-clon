<?php

use App\View\Components\Logo\Wordmark;

beforeEach(function () {
    config(['app.name' => 'Airbnb Clone']);
});

test('the header links home with the keyhole wordmark and the app name for screen readers', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['<header', 'href="'.route('home').'"', 'data-logo-keyhole', '</header>'], escape: false)
        ->assertSee('<span class="sr-only">Airbnb Clone</span>', escape: false);
});

test('the footer shows the keyhole before the app name', function () {
    $this->get(route('home'))
        ->assertSeeInOrder(['<footer', 'data-logo-keyhole', 'Airbnb Clone', '</footer>'], escape: false);
});

test('the keyhole takes the place of the "o" in the blue word', function () {
    $this->blade('<x-logo.wordmark name="Airbnb Clone" />')
        ->assertSeeInOrder(['airbnb', '<span class="inline-flex', 'cl', 'data-logo-keyhole', '</svg>', 'ne', '</span>'], escape: false)
        ->assertDontSee('clone');
});

test('a name without an "o" shows no keyhole', function () {
    $this->blade('<x-logo.wordmark name="Home Swap" />')
        ->assertDontSee('data-logo-keyhole', escape: false)
        ->assertSee('<span class="sr-only">Home Swap</span>', escape: false);
});

test('every page points the browser to the keyhole favicon', function () {
    $this->get(route('home'))
        ->assertSee('<link rel="icon" href="'.asset('favicon.svg').'" type="image/svg+xml">', escape: false);

    expect(public_path('favicon.svg'))->toBeFile()
        ->and(file_get_contents(public_path('favicon.svg')))->toContain('<svg');
});

test('the wordmark uses the app name by default', function () {
    config(['app.name' => 'Casa Lido']);

    $wordmark = new Wordmark();

    expect($wordmark->plain)->toBe('casa')
        ->and($wordmark->beforeKeyhole)->toBe('lid');
});
