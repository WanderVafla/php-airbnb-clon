<?php

use App\BookingStatus;
use App\Models\Address;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a guest sees the details of an apartment', function () {
    $owner = User::factory()->create(['first_name' => 'Camille']);
    $address = Address::factory()->create(['street' => 'Rue du Bourg 3', 'postal_code' => '1003', 'city' => 'Lausanne']);
    $apartment = Apartment::factory()->for($owner, 'owner')->for($address)->create([
        'title' => 'Old town flat',
        'description' => 'Top-floor flat with exposed beams.',
        'rooms' => 2,
        'price_per_night' => 120,
    ]);

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee([
            'Old town flat',
            'Rue du Bourg 3, 1003 Lausanne',
            '120.00 / night',
            'Top-floor flat with exposed beams.',
            'Camille',
        ]);
});

test('the details page escapes the HTML of every text the users wrote', function () {
    $owner = User::factory()->create(['first_name' => '<b>owner</b>']);
    $address = Address::factory()->create([
        'street' => '<b>street</b>',
        'postal_code' => '<b>1</b>',
        'city' => '<b>city</b>',
    ]);
    $apartment = Apartment::factory()->for($owner, 'owner')->for($address)->create([
        'title' => '<script>alert("title")</script>',
        'description' => '<script>alert("description")</script>',
    ]);

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee(['&lt;script&gt;alert(', '&lt;b&gt;owner&lt;/b&gt;', '&lt;b&gt;street&lt;/b&gt;', '&lt;b&gt;1&lt;/b&gt;', '&lt;b&gt;city&lt;/b&gt;'], escape: false)
        ->assertDontSee('<script>alert(', escape: false)
        ->assertDontSee(['<b>owner</b>', '<b>street</b>', '<b>1</b>', '<b>city</b>'], escape: false);
});

test('an apartment without description shows a message instead', function () {
    $apartment = Apartment::factory()->create(['description' => null]);

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('The owner has not written a description yet.');
});

test('with several photos, the first is the main one and each thumbnail links to its photo', function () {
    Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create();
    $firstImage = Image::factory()->for($apartment)->create();
    $secondImage = Image::factory()->for($apartment)->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSeeInOrder([
            'data-gallery-main', $firstImage->url,
            'href="'.$firstImage->url.'"', 'data-gallery-thumbnail',
            'href="'.$secondImage->url.'"', 'data-gallery-thumbnail',
        ], escape: false)
        ->assertSee(['Previous photo', 'Next photo', '1 / 2'])
        ->assertDontSee('No photo');
});

test('with one photo, there are no thumbnails and no arrows', function () {
    Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create();
    $image = Image::factory()->for($apartment)->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee($image->url)
        ->assertDontSee('data-gallery-thumbnail', escape: false)
        ->assertDontSee('Next photo');
});

test('an apartment without photo shows a placeholder', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('No photo');
});

test('the status says until when the apartment is booked', function () {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => today()->subDay(),
        'end_date' => today()->addDays(3),
    ]);

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('Booked until '.today()->addDays(3)->format('j M Y'))
        ->assertDontSee('Available now');
});

test('the status says available when no confirmed booking covers today', function (BookingStatus $status, string $start, string $end) {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => $status,
        'start_date' => today()->modify($start),
        'end_date' => today()->modify($end),
    ]);

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('Available now')
        ->assertDontSee('Booked until');
})->with([
    'cancelled, covers today' => [BookingStatus::Cancelled, '-1 day', '+2 days'],
    'pending, not accepted yet' => [BookingStatus::Pending, '-1 day', '+2 days'],
    'ends today' => [BookingStatus::Confirmed, '-3 days', 'today'],
    'starts tomorrow' => [BookingStatus::Confirmed, '+1 day', '+3 days'],
]);

test('an unknown apartment returns 404', function () {
    $this->get(route('apartments.show', 999))
        ->assertNotFound();
});

test('an id that is not a valid number returns 404', function (string $id) {
    $this->get("/apartments/{$id}")
        ->assertNotFound();
})->with([
    'letters' => ['abc'],
    'zero' => ['0'],
    'one more than the largest id' => [(string) (Apartment::MAX_ID + 1)],
    'eleven digits' => ['99999999999'],
    'too big for PHP' => ['99999999999999999999'],
]);
