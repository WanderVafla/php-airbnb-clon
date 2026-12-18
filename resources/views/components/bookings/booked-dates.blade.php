{{--
    The booked dates of an apartment: one line per booking, arrival → departure.
    $bookings: Apartment::upcomingBookings (not cancelled, not over yet). Only the dates are shown, never who booked:
    the signed-in user sees their own pending bookings in yellow and their confirmed ones in green;
    every other booking is red (so only the author of a booking sees its status).
    A pending booking of the signed-in user has a "Cancel booking" button (BookingController::cancel).
    The pending bookings of other users are not listed: they only see confirmed dates (Booking::isVisibleTo).
    Texts: lang/en/bookings.php (booked_dates).
--}}
@props(['bookings'])

@php($visibleBookings = $bookings->filter->isVisibleTo(auth()->user()))

<section aria-labelledby="booked-dates-title" {{ $attributes->class('flex flex-col gap-2') }}>
    <h2 id="booked-dates-title" class="text-base font-bold">{{ __('bookings.booked_dates.title') }}</h2>
    @if ($visibleBookings->isEmpty())
        <p class="text-sm text-stone-600">{{ __('bookings.booked_dates.empty') }}</p>
    @else
        <ul class="flex flex-col gap-1.5 text-sm font-medium">
            @foreach ($visibleBookings as $booking)
                @php($isMine = $booking->user_id === auth()->id())
                @php($isPending = $booking->status === App\BookingStatus::Pending)
                <li @class([
                    'text-yellow-700' => $isMine && $isPending,
                    'text-green-700' => $isMine && ! $isPending,
                    'text-red-700' => ! $isMine,
                    'flex flex-col justify-between gap-2',
                ])>
                    <span @class(['flex justify-between'])>
                        {{ $booking->start_date->format('j M Y') }} → {{ $booking->end_date->format('j M Y') }}
                        @if ($isMine)
                            <span class="font-normal">{{ __('bookings.booked_dates.yours') }}</span>
                        @endif
                    </span>
                    @if ($isMine && $isPending)
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="min-h-9 w-full cursor-pointer rounded-md border border-stone-900 bg-white px-3 text-sm font-medium text-stone-900 hover:bg-stone-100">
                                {{ __('bookings.cancel') }}
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="text-[13px] text-stone-600">{{ __('bookings.booked_dates.hint') }}</p>
    @endif
</section>
