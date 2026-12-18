<?php

use App\Recommendations\RentedLocation;
use App\BookingStatus;
use App\Models\Address;
use App\Models\Apartment;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

/**
 * Count every booking by default, whatever the period in config/recommendations.php:
 * most tests use factory bookings with random dates. The period tests set their own value.
 */
beforeEach(function () {
    config(['recommendations.home.booking_period_days' => null]);
});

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
 * Give the apartment confirmed bookings that start this many days from today (negative: in the past)
 * and last 2 nights, so the booking period can be tested with known dates.
 */
function bookApartmentFrom(Apartment $apartment, int $daysFromToday, int $count = 1): void
{
    $startDate = today()->addDays($daysFromToday);

    Booking::factory()->count($count)->for($apartment)->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => $startDate,
        'end_date' => $startDate->copy()->addDays(2),
    ]);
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

test('the booking period counts only the bookings that start in it', function (?int $days, array $expected) {
    config(['recommendations.home.booking_period_days' => $days]);
    $lookBack = $days ?? 365;
    bookApartmentFrom(apartmentIn('Lausanne', 'Lausanne flat'), -$lookBack);
    bookApartmentFrom(apartmentIn('Bern', 'Bern flat'), -$lookBack - 1);
    bookApartmentFrom(apartmentIn('Sion', 'Sion flat'), 10);

    $response = $this->get(route('home'));

    expect(rankingOf($response->viewData('locations')))
        ->toBe($expected, 'period: '.var_export($days, true).' days');
})->with([
    'random period 1' => [fn (): int => fake()->numberBetween(1, 365), ['Lausanne: 1', 'Sion: 1']],
    'random period 2' => [fn (): int => fake()->numberBetween(1, 365), ['Lausanne: 1', 'Sion: 1']],
    'random period 3' => [fn (): int => fake()->numberBetween(1, 365), ['Lausanne: 1', 'Sion: 1']],
    'all time (null)' => [null, ['Bern: 1', 'Lausanne: 1', 'Sion: 1']],
]);

test('a wrong booking period logs an error and counts every booking', function (mixed $days) {
    Log::spy();
    config(['recommendations.home.booking_period_days' => $days]);
    bookApartmentFrom(apartmentIn('Bern', 'Bern flat'), -730);
    bookApartmentFrom(apartmentIn('Lausanne', 'Lausanne flat'), -1);

    $response = $this->get(route('home'))->assertOk();

    expect(rankingOf($response->viewData('locations')))->toBe(['Bern: 1', 'Lausanne: 1']);
    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => str_contains($message, 'booking_period_days')
            && $context['value'] === $days);
})->with([
    'zero' => [0],
    'negative' => [-5],
    'number as a string' => ['30'],
    'text' => ['thirty'],
]);

test('the suggestions of a city only count the bookings of the period', function () {
    config(['recommendations.home.booking_period_days' => 30]);
    bookApartmentFrom(apartmentIn('Lausanne', 'Old favourite flat'), -60, count: 3);
    bookApartmentFrom(apartmentIn('Lausanne', 'Recently booked flat'), -5);

    $this->get(route('home'))
        ->assertSeeInOrder(['Recently booked flat', 'Old favourite flat']);
});
