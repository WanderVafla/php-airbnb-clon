<?php

use App\FlashType;
use App\Models\Address;
use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a signed-in user sees the booking page of an apartment', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', $apartment))
        ->assertOk()
        ->assertSee('Confirm your booking')
        ->assertSee('href="'.route('apartments.show', $apartment).'"', escape: false);
});

test('a guest is sent to the login page', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.bookings.create', $apartment))
        ->assertRedirect(route('login'));
});

test('the Book button of the apartment page opens the booking page, without a date picker', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('href="'.route('apartments.bookings.create', $apartment).'"', escape: false)
        ->assertDontSee('type="date"', escape: false);
});

test('the dates chosen on the apartment page fill the booking form', function () {
    $apartment = Apartment::factory()->create();
    $checkIn = today()->addMonthNoOverflow()->startOfMonth()->addDays(2);
    $checkOut = $checkIn->copy()->addDays(3);

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => $checkIn->toDateString(), 'end_date' => $checkOut->toDateString()]))
        ->assertOk()
        ->assertSee('name="start_date" value="'.$checkIn->toDateString().'"', escape: false)
        ->assertSee('value="'.$checkOut->toDateString().'" checked', escape: false)
        ->assertSee('name="end_date" value="'.$checkOut->toDateString().'"', escape: false);
});

test('dates sent as a list are ignored instead of breaking the page', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => ['x'], 'end_date' => ['y']]))
        ->assertOk()
        ->assertSee('Choose your check-in day')
        ->assertDontSee('" checked', escape: false);
});

test('the booking page shows the summary of the apartment', function () {
    Storage::fake(Apartment::photosDisk());
    $owner = User::factory()->create(['first_name' => 'Camille']);
    $address = Address::factory()->create(['city' => 'Lausanne']);
    $apartment = Apartment::factory()->for($owner, 'owner')->for($address)->create([
        'title' => 'Old town flat',
        'rooms' => 2,
        'price_per_night' => 120,
    ]);
    $coverImage = Image::factory()->for($apartment)->create();
    $secondImage = Image::factory()->for($apartment)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', $apartment))
        ->assertOk()
        ->assertSee(['Old town flat', 'Lausanne · 2 rooms · Owner: Camille', '120.00</strong> / night', $coverImage->url], escape: false)
        ->assertDontSee($secondImage->url);
});

test('the booking page escapes the HTML of every text the users wrote', function () {
    $owner = User::factory()->create(['first_name' => '<b>owner</b>']);
    $address = Address::factory()->create(['city' => '<b>city</b>']);
    $apartment = Apartment::factory()->for($owner, 'owner')->for($address)->create(['title' => '<b>title</b>']);

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', $apartment))
        ->assertOk()
        ->assertSee(['&lt;b&gt;title&lt;/b&gt;', '&lt;b&gt;city&lt;/b&gt;', '&lt;b&gt;owner&lt;/b&gt;'], escape: false)
        ->assertDontSee(['<b>title</b>', '<b>city</b>', '<b>owner</b>'], escape: false);
});

test('an apartment without photo shows a placeholder on the booking page', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', $apartment))
        ->assertOk()
        ->assertSee('No photo');
});

test('the booking page shows the nights and the total of the chosen dates', function () {
    $apartment = Apartment::factory()->create(['price_per_night' => 120.5]);

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [
            $apartment,
            'start_date' => today()->addDays(10)->toDateString(),
            'end_date' => today()->addDays(13)->toDateString(),
        ]))
        ->assertOk()
        ->assertSeeInOrder(['120.50 × 3 nights', '361.50', 'Total', '361.50'])
        ->assertDontSee('Choose your dates to see the total.');
});

test('the booking page shows no total without two valid dates in order', function (array $days) {
    $apartment = Apartment::factory()->create();
    $dates = array_map(fn (int|string $day): string => is_int($day) ? today()->addDays($day)->toDateString() : $day, $days);

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, ...$dates]))
        ->assertOk()
        ->assertSee('Choose your dates to see the total.')
        ->assertDontSee('Total');
})->with([
    'no dates' => [[]],
    'only check-in' => [['start_date' => 10]],
    'check-out before check-in' => [['start_date' => 15, 'end_date' => 10]],
    'same day' => [['start_date' => 10, 'end_date' => 10]],
    'not a date' => [['start_date' => 'abc', 'end_date' => 10]],
    'day that does not exist' => [['start_date' => '2027-02-31', 'end_date' => '2027-03-05']],
]);

test('the owner does not see the Book button of their apartment', function () {
    $owner = User::factory()->create();
    $apartment = Apartment::factory()->for($owner, 'owner')->create();

    $this->actingAs($owner)
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('This is your apartment, so you cannot book it.')
        ->assertDontSee('href="'.route('apartments.bookings.create', $apartment).'"', escape: false);
});

test('the owner who opens the booking page goes back to the apartment page with an error', function () {
    $owner = User::factory()->create();
    $apartment = Apartment::factory()->for($owner, 'owner')->create();

    $this->actingAs($owner)
        ->get(route('apartments.bookings.create', $apartment))
        ->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHas(FlashType::Error->value, 'You cannot book your own apartment.');
});
