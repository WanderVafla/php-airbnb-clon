<?php

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

test('an unknown page gets the 404 page with links to the apartments and home', function (string $url) {
    $this->get($url)
        ->assertNotFound()
        ->assertSee(['404', "This page doesn't exist", 'It may have been deleted, or the link is wrong.'])
        ->assertSee('href="'.route('apartments.index').'"', escape: false)
        ->assertSee('href="'.route('home').'"', escape: false);
})->with([
    'an unknown address' => '/does-not-exist',
    'an apartment id nobody has' => '/apartments/999999',
    'an apartment id of zero' => '/apartments/0',
    'a negative apartment id' => '/apartments/-1',
    'an apartment id that is not a number' => '/apartments/abc',
    'an apartment id too big for the column' => '/apartments/99999999999',
]);

test('a deleted apartment gets the 404 page', function () {
    $apartment = Apartment::factory()->create();
    $apartment->deleteWithPhotos();

    $this->get(route('apartments.show', $apartment))
        ->assertNotFound()
        ->assertSee("This page doesn't exist");
});

test('a signed-in user keeps the menu on the 404 page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/does-not-exist')
        ->assertNotFound()
        ->assertSee(['My bookings', 'Log out']);
});

test('an expired form gets the 419 page with a link back to the form', function () {
    Route::middleware('web')->post('/test/expired-form', fn () => abort(419));

    $this->from(route('apartments.create'))
        ->post('/test/expired-form')
        ->assertStatus(419)
        ->assertSee(['419', 'This page has expired', 'Go back, reload the page and send the form again.'])
        ->assertSee('href="'.route('apartments.create').'"', escape: false);
});

test('a server error gets the 500 page without the details of the error', function () {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/test/server-error', fn () => throw new RuntimeException('Secret details of the failure'));

    $this->get('/test/server-error')
        ->assertInternalServerError()
        ->assertSee(['500', 'Something went wrong', 'Please try again in a few minutes.'])
        ->assertSee('href="'.route('home').'"', escape: false)
        ->assertDontSee('Secret details of the failure');
});

test('the 500 page has no menu, so it does not need the signed-in user or the database', function () {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/test/server-error', fn () => throw new RuntimeException('Database is down'));

    $this->actingAs(User::factory()->create())
        ->get('/test/server-error')
        ->assertInternalServerError()
        ->assertSee('Something went wrong')
        ->assertDontSee(['My bookings', 'Log out']);
});
