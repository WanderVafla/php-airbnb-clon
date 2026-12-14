<?php

namespace App\Http\Controllers;

use App\BookingStatus;
use App\Bookings\AvailabilityCalendar;
use App\Exceptions\BookingNotCancellable;
use App\FlashType;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Apartment;
use App\Models\Booking;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * How many months the booking calendar can show, the current month included.
     */
    private const int CALENDAR_MONTHS = 12;

    /**
     * List the bookings of the signed-in user (issue #10), one page at a time, in the order of
     * Booking::orderedForList: current, future confirmed, future pending, past, not confirmed, cancelled.
     * The status shown on each row is Booking::listStatus().
     */
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with(['apartment.address', 'apartment.coverImage'])
            ->orderedForList()
            ->paginate(config('bookings.list.per_page'));

        return view('bookings.index', ['bookings' => $bookings]);
    }

    /**
     * Show the booking calendar of the apartment (issue #8), one month at a time.
     *
     * The page has 3 steps, all with GET forms back to this page:
     * 1. no check-in: the days are radios "start_date"; past and booked nights are disabled
     *    (booked = confirmed, or pending by this user; other users' pending bookings stay hidden);
     * 2. check-in chosen: the days are radios "end_date"; only the days up to the next
     *    booking (or the max stay) are enabled;
     * 3. both chosen: the total and the POST form that creates the booking.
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
            $apartment->upcomingBookings->filter->isVisibleTo($request->user()),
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
     * Create a booking of the apartment for the chosen dates (issue #8).
     *
     * Rules:
     * - the dates, the stay length and the total price are checked by StoreBookingRequest;
     * - the owner cannot book their own apartment: back to the apartment page with an error;
     * - the dates cannot share a night with a confirmed booking, or with a pending booking of the
     *   same user: back to the booking form with the dates of that booking. The pending bookings
     *   of other users are hidden from this user, so they do not block: the owner accepts one request.
     * The apartment row is locked while checking and inserting, so two people sending
     * the same dates at the same time cannot both get the booking.
     * The new booking is "pending"; total_price is computed by a database trigger.
     */
    public function store(StoreBookingRequest $request, Apartment $apartment): RedirectResponse
    {
        if ($apartment->isOwnedBy($request->user())) {
            return redirect()
                ->route('apartments.show', $apartment)
                ->with(FlashType::Error->value, __('bookings.errors.own_apartment'));
        }

        $startDate = $request->startDate();
        $endDate = $request->endDate();

        $conflictingBooking = DB::transaction(function () use ($request, $apartment, $startDate, $endDate): ?Booking {
            Apartment::query()->whereKey($apartment->id)->lockForUpdate()->first();

            $conflictingBooking = $apartment->bookings()
                ->overlapping($startDate, $endDate)
                ->visibleTo($request->user())
                ->orderBy('start_date')
                ->first();

            if ($conflictingBooking === null) {
                $apartment->bookings()->create([
                    'user_id' => $request->user()->id,
                    'status' => BookingStatus::Pending,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]);
            }

            return $conflictingBooking;
        });

        if ($conflictingBooking !== null) {
            return back()
                ->withInput()
                ->withErrors(['start_date' => __('bookings.errors.unavailable', [
                    'start' => $conflictingBooking->start_date->format('j M Y'),
                    'end' => $conflictingBooking->end_date->format('j M Y'),
                ])]);
        }

        return redirect()
            ->route('apartments.show', $apartment)
            ->with(FlashType::Success->value, __('bookings.created', [
                'start' => $startDate->format('j M Y'),
                'end' => $endDate->format('j M Y'),
            ]));
    }

    /**
     * Cancel a booking of the signed-in user (issue #9).
     *
     * Rules:
     * - only the user who made the booking can cancel it: anyone else gets a 403;
     * - Booking::cancel() refuses a booking that is cancelled, confirmed (accepted by the owner) or over:
     *   back with the reason as an error;
     * - otherwise the status becomes "cancelled" and the dates are free again.
     * "Back" is the page the form was sent from (My bookings or the apartment page);
     * without one, the apartment page.
     */
    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->user()->is($request->user()), 403);

        $previousPage = redirect()->back(fallback: route('apartments.show', $booking->apartment_id));

        try {
            $booking->cancel();
        } catch (BookingNotCancellable $exception) {
            return $previousPage->with(FlashType::Error->value, $exception->getMessage());
        }

        return $previousPage->with(FlashType::Success->value, __('bookings.cancelled', [
            'start' => $booking->start_date->format('j M Y'),
            'end' => $booking->end_date->format('j M Y'),
        ]));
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
