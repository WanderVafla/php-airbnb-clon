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

test('a guest sees the apartments list page', function () {
    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee('Filter and sort apartments');
});

test('the list is split into pages with links between them', function () {
    config(['apartments.list.per_page' => 2]);
    $apartments = Apartment::factory()
        ->count(3)
        ->sequence(fn ($sequence): array => [
            'title' => "Apartment number {$sequence->index}",
            'price_per_night' => 100 + $sequence->index,
        ])
        ->create();

    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee('3 results')
        ->assertSee($apartments[0]->title)
        ->assertDontSee($apartments[2]->title)
        ->assertSee(route('apartments.index', ['page' => 2]));

    $this->get(route('apartments.index', ['page' => 2]))
        ->assertOk()
        ->assertSee($apartments[2]->title)
        ->assertDontSee($apartments[0]->title)
        ->assertSee(route('apartments.index', ['page' => 1]));
});

test('the pagination keeps the filters in its links', function () {
    config(['apartments.list.per_page' => 2]);
    Apartment::factory()->count(3)->create();

    $this->get(route('apartments.index', ['sort' => 'rooms_desc']))
        ->assertSee(route('apartments.index', ['sort' => 'rooms_desc', 'page' => 2]));
});

test('a page after the last one redirects to the last page with the same filters', function () {
    config(['apartments.list.per_page' => 2]);
    Apartment::factory()->count(3)->for(Address::factory()->state(['city' => 'Lausanne']))->create();

    $this->get(route('apartments.index', ['location' => 'Lausanne', 'page' => 999]))
        ->assertRedirect(route('apartments.index', ['location' => 'Lausanne', 'page' => 2]));
});

test('a page after the last one redirects to page 1 when nothing matches', function () {
    $this->get(route('apartments.index', ['location' => 'Nowhere', 'page' => 3]))
        ->assertRedirect(route('apartments.index', ['location' => 'Nowhere', 'page' => 1]));
});

test('the location filter finds a part of the city name, ignoring case', function () {
    $lausanne = Apartment::factory()->for(Address::factory()->state(['city' => 'Lausanne']))->create();
    $geneva = Apartment::factory()->for(Address::factory()->state(['city' => 'Geneva']))->create();

    $this->get(route('apartments.index', ['location' => 'laus']))
        ->assertOk()
        ->assertSee($lausanne->title)
        ->assertDontSee($geneva->title);
});

test('the location filter reads % as a plain character', function () {
    Apartment::factory()->for(Address::factory()->state(['city' => 'Lausanne']))->create();

    $this->get(route('apartments.index', ['location' => '%']))
        ->assertOk()
        ->assertSee('No apartments match your filters');
});

test('"My apartments" shows only the apartments of the signed-in user', function () {
    $user = User::factory()->create();
    $mine = Apartment::factory()->for($user, 'owner')->create();
    $other = Apartment::factory()->create();

    $this->actingAs($user)
        ->get(route('apartments.index', ['scope' => 'mine']))
        ->assertOk()
        ->assertSee($mine->title)
        ->assertDontSee($other->title);
});

test('"My bookings" shows the apartments the user booked, without cancelled bookings', function () {
    $user = User::factory()->create();
    $pending = Apartment::factory()->create();
    $confirmed = Apartment::factory()->create();
    $cancelled = Apartment::factory()->create();
    $bookedByOther = Apartment::factory()->create();

    Booking::factory()->for($user)->for($pending)->create(['status' => BookingStatus::Pending]);
    Booking::factory()->for($user)->for($confirmed)->create(['status' => BookingStatus::Confirmed]);
    Booking::factory()->for($user)->for($cancelled)->create(['status' => BookingStatus::Cancelled]);
    Booking::factory()->for($bookedByOther)->create(['status' => BookingStatus::Confirmed]);

    $this->actingAs($user)
        ->get(route('apartments.index', ['scope' => 'booked']))
        ->assertOk()
        ->assertSee([$pending->title, $confirmed->title])
        ->assertDontSee($cancelled->title)
        ->assertDontSee($bookedByOther->title);
});

test('a guest does not see the personal filters and cannot use them', function (string $scope) {
    $this->get(route('apartments.index'))
        ->assertDontSee('My apartments')
        ->assertDontSee('name="scope" value="booked"', escape: false);

    $this->get(route('apartments.index', ['scope' => $scope]))
        ->assertRedirect(route('apartments.index'))
        ->assertSessionHasErrors('scope');
})->with(['mine', 'booked']);

test('an unknown sort is refused', function () {
    $this->get(route('apartments.index', ['sort' => 'title_asc']))
        ->assertRedirect(route('apartments.index'))
        ->assertSessionHasErrors('sort');
});

test('the list is sorted by price or by rooms', function (string $sort, array $expectedOrder) {
    Apartment::factory()->create(['title' => 'Cheap and big', 'price_per_night' => 50, 'rooms' => 3]);
    Apartment::factory()->create(['title' => 'Expensive and small', 'price_per_night' => 150, 'rooms' => 1]);
    Apartment::factory()->create(['title' => 'Middle', 'price_per_night' => 100, 'rooms' => 2]);

    $this->get(route('apartments.index', ['sort' => $sort]))
        ->assertOk()
        ->assertSeeInOrder($expectedOrder);
})->with([
    'price ascending' => ['price_asc', ['Cheap and big', 'Middle', 'Expensive and small']],
    'price descending' => ['price_desc', ['Expensive and small', 'Middle', 'Cheap and big']],
    'rooms ascending' => ['rooms_asc', ['Expensive and small', 'Middle', 'Cheap and big']],
    'rooms descending' => ['rooms_desc', ['Cheap and big', 'Middle', 'Expensive and small']],
]);

test('each card links to the page of its apartment', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee('href="'.route('apartments.show', $apartment).'"', escape: false);
});

test('each card shows the first photo of its apartment', function () {
    Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create();
    $firstImage = Image::factory()->for($apartment)->create();
    $secondImage = Image::factory()->for($apartment)->create();

    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee($firstImage->url)
        ->assertDontSee($secondImage->url);
});

test('a card without photo shows a placeholder', function () {
    Apartment::factory()->create();

    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee('No photo');
});

test('the badge says Booked only when a confirmed booking covers today', function (BookingStatus $status, string $start, string $end, string $expectedBadge) {
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => $status,
        'start_date' => today()->modify($start),
        'end_date' => today()->modify($end),
    ]);

    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee($expectedBadge)
        ->assertDontSee($expectedBadge === 'Booked' ? 'Available' : 'Booked');
})->with([
    'confirmed, covers today' => [BookingStatus::Confirmed, '-1 day', '+2 days', 'Booked'],
    'confirmed, starts today' => [BookingStatus::Confirmed, 'today', '+1 day', 'Booked'],
    'pending, not accepted yet' => [BookingStatus::Pending, '-1 day', '+2 days', 'Available'],
    'cancelled, covers today' => [BookingStatus::Cancelled, '-1 day', '+2 days', 'Available'],
    'ends today' => [BookingStatus::Confirmed, '-3 days', 'today', 'Available'],
    'starts tomorrow' => [BookingStatus::Confirmed, '+1 day', '+3 days', 'Available'],
]);

test('an empty list shows a message to clear the filters', function () {
    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee('No apartments match your filters')
        ->assertSee('Clear filters');
});

test('the filter and the sort show the names of their choices', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('apartments.index'))
        ->assertOk()
        ->assertSeeInOrder(['All', 'My apartments', 'My bookings'])
        ->assertSeeInOrder(['Price: low to high', 'Price: high to low', 'Rooms: fewest first', 'Rooms: most first']);
});

test('a guest sees only the "All" choice of the filter', function () {
    $this->get(route('apartments.index'))
        ->assertOk()
        ->assertSee('All')
        ->assertDontSee('My apartments');
});
