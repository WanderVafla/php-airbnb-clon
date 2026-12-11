<?php

namespace App\Bookings;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Tells which days of an apartment can be chosen on the booking calendar.
 *
 * A booking blocks the nights from its start_date to the day before its end_date:
 * end_date is the departure day, so another guest can arrive on that day.
 * The server still checks every booking (StoreBookingRequest, BookingController::store);
 * this class only decides which days the calendar offers.
 */
class AvailabilityCalendar
{
    /**
     * @param  Collection<int, Booking>  $bookings  the bookings that block nights (Apartment::upcomingBookings)
     */
    public function __construct(
        private Collection $bookings,
        private CarbonImmutable $today,
        private int $maxNights,
    ) {
    }

    /**
     * Check whether a booking already covers the night that starts on this day.
     */
    public function isNightBooked(CarbonImmutable $day): bool
    {
        return $this->bookings->contains(
            fn (Booking $booking): bool => $day->greaterThanOrEqualTo($booking->start_date)
                && $day->lessThan($booking->end_date),
        );
    }

    /**
     * Check whether the guest can arrive on this day: today or later, and the night is free.
     */
    public function canCheckIn(CarbonImmutable $day): bool
    {
        return $day->greaterThanOrEqualTo($this->today) && ! $this->isNightBooked($day);
    }

    /**
     * Get the last day the guest can leave when arriving on $checkIn:
     * the arrival day of the next booking, or $checkIn + max nights, whichever comes first.
     */
    public function latestCheckOut(CarbonImmutable $checkIn): CarbonImmutable
    {
        $latest = $checkIn->addDays($this->maxNights);

        $nextArrival = $this->bookings
            ->map(fn (Booking $booking): CarbonImmutable => $booking->start_date->toImmutable())
            ->filter(fn (CarbonImmutable $arrival): bool => $arrival->greaterThan($checkIn))
            ->min();

        return $nextArrival !== null && $nextArrival->lessThan($latest) ? $nextArrival : $latest;
    }

    /**
     * Check whether the guest who arrives on $checkIn can leave on this day.
     */
    public function canCheckOut(CarbonImmutable $checkIn, CarbonImmutable $day): bool
    {
        return $day->greaterThan($checkIn) && $day->lessThanOrEqualTo($this->latestCheckOut($checkIn));
    }

    /**
     * Get the weeks of the month, Monday first. A day of another month is null.
     *
     * @return array<int, array<int, ?CarbonImmutable>>
     */
    public function weeks(CarbonImmutable $month): array
    {
        $firstDay = $month->startOfMonth();
        $cells = array_fill(0, $firstDay->dayOfWeekIso - 1, null);

        for ($day = $firstDay; $day->month === $firstDay->month; $day = $day->addDay()) {
            $cells[] = $day;
        }

        $cells = array_pad($cells, (int) ceil(count($cells) / 7) * 7, null);

        return array_chunk($cells, 7);
    }
}
