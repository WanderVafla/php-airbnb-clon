<?php

use App\BookingStatus;
use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Get a day of next month, so the calendar tests never touch today or the past.
 */
function dayOfNextMonth(int $day): CarbonImmutable
{
    return today()->toImmutable()->addMonthNoOverflow()->startOfMonth()->setDay($day);
}

/**
 * Create an apartment with a confirmed booking from the 10th to the 15th of next month.
 */
function apartmentBookedFrom10To15(): Apartment
{
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => BookingStatus::Confirmed,
        'start_date' => dayOfNextMonth(10),
        'end_date' => dayOfNextMonth(15),
    ]);

    return $apartment;
}

test('the check-in calendar disables the booked nights and keeps the departure day free', function () {
    $apartment = apartmentBookedFrom10To15();

    $response = $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'month' => dayOfNextMonth(1)->format('Y-m')]))
        ->assertOk()
        ->assertSee('Choose your check-in day')
        ->assertSee('name="start_date" value="'.dayOfNextMonth(9)->toDateString().'"', escape: false);

    foreach ([10, 12, 14] as $bookedDay) {
        $response->assertSee('value="'.dayOfNextMonth($bookedDay)->toDateString().'"  disabled', escape: false)
            ->assertSee(dayOfNextMonth($bookedDay)->format('l j F Y').', booked');
    }
    foreach ([9, 15] as $freeDay) {
        $response->assertDontSee('value="'.dayOfNextMonth($freeDay)->toDateString().'"  disabled', escape: false);
    }
});

test('the pending booking of another user is hidden from the calendar, the own one is not', function () {
    $user = User::factory()->create();
    $apartment = Apartment::factory()->create();
    Booking::factory()->for($apartment)->create([
        'status' => BookingStatus::Pending,
        'start_date' => dayOfNextMonth(5),
        'end_date' => dayOfNextMonth(8),
    ]);
    Booking::factory()->for($apartment)->for($user)->create([
        'status' => BookingStatus::Pending,
        'start_date' => dayOfNextMonth(20),
        'end_date' => dayOfNextMonth(23),
    ]);

    $this->actingAs($user)
        ->get(route('apartments.bookings.create', [$apartment, 'month' => dayOfNextMonth(1)->format('Y-m')]))
        ->assertOk()
        ->assertDontSee('value="'.dayOfNextMonth(6)->toDateString().'"  disabled', escape: false)
        ->assertSee('value="'.dayOfNextMonth(21)->toDateString().'"  disabled', escape: false);
});

test('a check-in that is booked or in the past is dropped', function (Closure $checkIn) {
    $apartment = apartmentBookedFrom10To15();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => $checkIn()->toDateString()]))
        ->assertOk()
        ->assertSee('Choose your check-in day')
        ->assertDontSee('Choose your check-out day');
})->with([
    'booked night' => [fn (): CarbonImmutable => dayOfNextMonth(12)],
    'yesterday' => [fn (): CarbonImmutable => today()->toImmutable()->subDay()],
]);

test('the check-out calendar stops at the arrival of the next booking', function () {
    $apartment = apartmentBookedFrom10To15();

    $response = $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => dayOfNextMonth(3)->toDateString()]))
        ->assertOk()
        ->assertSeeText(['Choose your check-out day', 'Check-in: '.dayOfNextMonth(3)->format('D j M Y')]);

    foreach ([4, 10] as $possibleDay) {
        $response->assertDontSee('value="'.dayOfNextMonth($possibleDay)->toDateString().'"  disabled', escape: false);
    }
    foreach ([2, 3, 11, 16] as $impossibleDay) {
        $response->assertSee('value="'.dayOfNextMonth($impossibleDay)->toDateString().'"  disabled', escape: false);
    }
});

test('the check-out calendar stops at the longest stay', function () {
    config(['bookings.max_nights' => 3]);
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => dayOfNextMonth(3)->toDateString()]))
        ->assertOk()
        ->assertDontSee('value="'.dayOfNextMonth(6)->toDateString().'"  disabled', escape: false)
        ->assertSee('value="'.dayOfNextMonth(7)->toDateString().'"  disabled', escape: false);
});

test('a check-out after the next booking is dropped', function () {
    $apartment = apartmentBookedFrom10To15();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [
            $apartment,
            'start_date' => dayOfNextMonth(3)->toDateString(),
            'end_date' => dayOfNextMonth(17)->toDateString(),
        ]))
        ->assertOk()
        ->assertSee('Choose your dates to see the total.')
        ->assertDontSee('Confirm booking');
});

test('the calendar shows the month of the check-in', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'start_date' => dayOfNextMonth(3)->toDateString()]))
        ->assertOk()
        ->assertSee(dayOfNextMonth(1)->format('F Y'));
});

test('the calendar moves between the current month and 11 months later', function () {
    $apartment = Apartment::factory()->create();
    $currentMonth = today()->toImmutable()->startOfMonth();
    $lastMonth = $currentMonth->addMonths(11);
    $bookingPage = fn (string $month): string => route('apartments.bookings.create', [$apartment, 'month' => $month]);

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', $apartment))
        ->assertOk()
        ->assertSee($currentMonth->format('F Y'))
        ->assertSee('href="'.$bookingPage($currentMonth->addMonth()->format('Y-m')).'"', escape: false)
        ->assertDontSee('href="'.$bookingPage($currentMonth->subMonth()->format('Y-m')).'"', escape: false);

    $this->get($bookingPage($lastMonth->format('Y-m')))
        ->assertOk()
        ->assertSee($lastMonth->format('F Y'))
        ->assertDontSee('href="'.$bookingPage($lastMonth->addMonth()->format('Y-m')).'"', escape: false);
});

test('a month outside the calendar or not a month shows the current month', function (Closure $month) {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.bookings.create', [$apartment, 'month' => $month()]))
        ->assertOk()
        ->assertSee(today()->format('F Y'));
})->with([
    'last month' => [fn () => today()->subMonthNoOverflow()->format('Y-m')],
    'in 12 months' => [fn () => today()->addMonthsNoOverflow(12)->format('Y-m')],
    'not a month' => [fn () => 'abc'],
    'a list' => [fn () => ['2027-01']],
]);
