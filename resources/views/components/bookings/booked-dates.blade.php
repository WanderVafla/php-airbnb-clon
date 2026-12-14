{{--
    The booked dates of an apartment: one line per booking, arrival → departure.
    $bookings: Apartment::upcomingBookings (not cancelled, not over yet). Only the dates are shown, never who booked:
    the signed-in user sees their own pending bookings in yellow and their confirmed ones in green;
    every other booking is red (so only the author of a booking sees its status).
    A pending booking of the signed-in user has a "Cancel booking" button (BookingController::cancel).
--}}
@props(['bookings'])

<section aria-labelledby="booked-dates-title" {{ $attributes->class('flex flex-col gap-2') }}>
    <h2 id="booked-dates-title" class="text-base font-bold">Booked dates</h2>
    @if ($bookings->isEmpty())
        <p class="text-sm text-stone-600">No upcoming bookings.</p>
    @else
        <ul class="flex flex-col gap-1.5 text-sm font-medium">
            @foreach ($bookings as $booking)
                @php($isMine = $booking->user_id === auth()->id())
                @php($isPending = $booking->currentStatus() === App\BookingStatus::Pending)
                <li @class([
                    'text-yellow-700' => $isMine && $isPending,
                    'text-green-700' => $isMine && ! $isPending,
                    'text-red-700' => ! $isMine,
                    'flex flex-col justify-between gap-2',
                ])>
                    <span @class(['flex justify-between'])>
                        {{ $booking->start_date->format('j M Y') }} → {{ $booking->end_date->format('j M Y') }}
                        @if ($isMine)
                            <span class="font-normal">Your</span>
                        @endif
                    </span>
                    @if ($isMine && $isPending)
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="min-h-9 w-full cursor-pointer rounded-md border border-stone-900 bg-white px-3 text-sm font-medium text-stone-900 hover:bg-stone-100">
                                Cancel booking
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="text-[13px] text-stone-600">The second date is the departure day: you can arrive on that day.</p>
    @endif
</section>
