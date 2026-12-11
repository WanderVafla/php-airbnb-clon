<?php

namespace App\Http\Controllers;

use App\Bookings\AvailabilityCalendar;
use App\FlashType;
use App\Models\Apartment;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * How many months the booking calendar can show, the current month included.
     */
    private const int CALENDAR_MONTHS = 12;

    /**
     * Show the booking calendar of the apartment (issue #8), one month at a time.
     *
     * The page has 3 steps, all with GET forms back to this page:
     * 1. no check-in: the days are radios "start_date"; past and booked nights are disabled;
     * 2. check-in chosen: the days are radios "end_date"; only the days up to the next
     *    booking (or the max stay) are enabled;
     * 3. both chosen: the number of nights and the total.
     * The dates come from ?start_date=…&end_date=…&month=Y-m, or from the old input after a
     * refused booking. A date the calendar would not offer (booked, past, not a date) is dropped.
     * The owner cannot book their own apartment: they go back to the apartment page with an error.
     */
    public function create(Request $request, Apartment $apartment): View|RedirectResponse
    {
        if ($apartment->isOwnedBy($request->user())) {
            return redirect()
                ->route('apartments.show', $apartment)
                ->with(FlashType::Error->value, __('bookings.errors.own_apartment'));
        }

        $apartment->load(['address', 'owner', 'coverImage', 'upcomingBookings']);

        $calendar = new AvailabilityCalendar(
            $apartment->upcomingBookings,
            today()->toImmutable(),
            config('bookings.max_nights'),
        );

        $startDate = $this->parseDate($request->old('start_date', $request->query('start_date')));
        if ($startDate !== null && ! $calendar->canCheckIn($startDate)) {
            $startDate = null;
        }

        $endDate = $startDate === null ? null : $this->parseDate($request->old('end_date', $request->query('end_date')));
        if ($endDate !== null && ! $calendar->canCheckOut($startDate, $endDate)) {
            $endDate = null;
        }

        $nights = $endDate === null ? null : (int) $startDate->diffInDays($endDate);

        $firstMonth = today()->toImmutable()->startOfMonth();
        $lastMonth = $firstMonth->addMonths(self::CALENDAR_MONTHS - 1);
        $month = $this->parseMonth($request->query('month'), $firstMonth, $lastMonth)
            ?? ($startDate !== null && $startDate->lessThanOrEqualTo($lastMonth->endOfMonth()) ? $startDate->startOfMonth() : $firstMonth);

        $monthUrl = fn (CarbonImmutable $otherMonth): string => route('apartments.bookings.create', array_filter([
            'apartment' => $apartment,
            'start_date' => $startDate?->toDateString(),
            'end_date' => $endDate?->toDateString(),
            'month' => $otherMonth->format('Y-m'),
        ]));

        return view('bookings.create', [
            'apartment' => $apartment,
            'calendar' => $calendar,
            'month' => $month,
            'previousMonthUrl' => $month->greaterThan($firstMonth) ? $monthUrl($month->subMonth()) : null,
            'nextMonthUrl' => $month->lessThan($lastMonth) ? $monthUrl($month->addMonth()) : null,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'nights' => $nights,
            'total' => $nights === null
                ? null
                : (string) BigDecimal::of($apartment->price_per_night)->multipliedBy($nights)->toScale(2),
        ]);
    }

    /**
     * Read a "Y-m-d" date from the query string or the old input.
     * Anything else (a list, "abc", "2027-02-31") gives null instead of an error.
     */
    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (InvalidFormatException) {
            return null;
        }

        return $date->toDateString() === $value ? $date : null;
    }

    /**
     * Read a "Y-m" month from the query string, between $firstMonth and $lastMonth.
     * Anything else gives null, so the page shows its default month.
     */
    private function parseMonth(mixed $value, CarbonImmutable $firstMonth, CarbonImmutable $lastMonth): ?CarbonImmutable
    {
        $month = is_string($value) ? $this->parseDate($value.'-01') : null;

        if ($month === null || $month->lessThan($firstMonth) || $month->greaterThan($lastMonth)) {
            return null;
        }

        return $month;
    }
}
