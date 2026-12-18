<?php

use App\Recommendations\RentedLocation;
use App\BookingStatus;
use App\Models\Address;
use App\Models\Apartment;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

/**
 * Create an apartment in this city, with a known title.
 */
function apartmentIn(string $city, string $title): Apartment
{
    return Apartment::factory()
        ->for(Address::factory()->state(['city' => $city]))
        ->create(['title' => $title]);
}

/**
 * Give the apartment this number of bookings with this status.
 */
function bookApartment(Apartment $apartment, int $count, BookingStatus $status = BookingStatus::Confirmed): void
{
    Booking::factory()->count($count)->for($apartment)->create(['status' => $status]);
}

/**
 * Get the home page locations as "city: bookings count" lines, to compare the ranking in one assertion.
 *
 * @param  Collection<int, RentedLocation>  $locations
 * @return list<string>
 */
function rankingOf(Collection $locations): array
{
    return $locations
        ->map(fn (RentedLocation $location): string => "{$location->city}: {$location->bookingsCount}")
        ->all();
}

test('the home page shows the 3 cities with the most confirmed bookings, the most rented first', function () {
    bookApartment(apartmentIn('Bern', 'Bern flat'), 2);
    bookApartment(apartmentIn('Lausanne', 'Lausanne flat'), 4);
    bookApartment(apartmentIn('Zurich', 'Zurich flat'), 1);
    bookApartment(apartmentIn('Sion', 'Sion flat'), 3);

    $response = $this->get(route('home'))->assertOk();

    expect(rankingOf($response->viewData('locations')))->toBe(['Lausanne: 4', 'Sion: 3', 'Bern: 2']);
    $response
        ->assertSeeInOrder(['Lausanne', '4 bookings', 'Sion', '3 bookings', 'Bern', '2 bookings'])
        ->assertDontSee('Zurich');
});

test('pending and cancelled bookings do not make a city rented', function () {
    $requested = apartmentIn('Sion', 'Sion flat');
    bookApartment($requested, 5, BookingStatus::Pending);
    bookApartment($requested, 5, BookingStatus::Cancelled);
    bookApartment(apartmentIn('Bern', 'Bern flat'), 1);

    $response = $this->get(route('home'));

    expect(rankingOf($response->viewData('locations')))->toBe(['Bern: 1']);
});

test('pending bookings count when the config adds them to the counted statuses', function () {
    config(['recommendations.home.booking_statuses' => [BookingStatus::Confirmed, BookingStatus::Pending]]);
    bookApartment(apartmentIn('Sion', 'Sion flat'), 3, BookingStatus::Pending);
    bookApartment(apartmentIn('Bern', 'Bern flat'), 1);
    bookApartment(apartmentIn('Geneva', 'Geneva flat'), 2, BookingStatus::Cancelled);

    $response = $this->get(route('home'));

    expect(rankingOf($response->viewData('locations')))->toBe(['Sion: 3', 'Bern: 1']);
});

test('cities with as many bookings are ordered by name', function () {
    bookApartment(apartmentIn('Geneva', 'Geneva flat'), 2);
    bookApartment(apartmentIn('Bern', 'Bern flat'), 2);

    $response = $this->get(route('home'));

    expect(rankingOf($response->viewData('locations')))->toBe(['Bern: 2', 'Geneva: 2']);
});

test('the same city written with another case or spaces counts as one city', function () {
    bookApartment(apartmentIn('Lausanne', 'Lake flat'), 1);
    bookApartment(apartmentIn(' lausanne ', 'Old town studio'), 2);

    $response = $this->get(route('home'));

    expect(rankingOf($response->viewData('locations')))->toBe(['Lausanne: 3']);
});

test('each city suggests its most booked apartments, up to the configured number', function () {
    config(['recommendations.home.apartments_per_location' => 2]);
    $mostBooked = apartmentIn('Lausanne', 'Most booked flat');
    $second = apartmentIn('Lausanne', 'Second flat');
    $leastBooked = apartmentIn('Lausanne', 'Least booked flat');
    bookApartment($leastBooked, 1);
    bookApartment($mostBooked, 3);
    bookApartment($second, 2);

    $this->get(route('home'))
        ->assertSeeInOrder([$mostBooked->title, $second->title])
        ->assertDontSee($leastBooked->title);
});

test('an apartment without confirmed bookings can fill the suggestions of a rented city', function () {
    bookApartment(apartmentIn('Lausanne', 'Booked flat'), 1);
    $onlyRequested = apartmentIn('Lausanne', 'Only requested flat');
    bookApartment($onlyRequested, 3, BookingStatus::Pending);

    $this->get(route('home'))
        ->assertSeeInOrder(['Booked flat', 'Only requested flat']);
});

test('the home page shows an empty state when no booking is confirmed', function () {
    bookApartment(apartmentIn('Lausanne', 'Lausanne flat'), 2, BookingStatus::Pending);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('No popular locations yet')
        ->assertDontSee('Lausanne flat');
});

test('each city links to the apartments list filtered by that city', function () {
    bookApartment(apartmentIn('Lausanne', 'Lausanne flat'), 1);

    $this->get(route('home'))
        ->assertSee(route('apartments.index', ['location' => 'Lausanne']), false);
});
