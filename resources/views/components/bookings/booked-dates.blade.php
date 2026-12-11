{{--
    The booked dates of an apartment: one line per booking, arrival → departure.
    $bookings: Apartment::upcomingBookings (not cancelled, not over yet). Only the dates are shown, never who booked.
--}}
@props(['bookings'])

<section aria-labelledby="booked-dates-title" {{ $attributes->class('flex flex-col gap-2') }}>
    <h2 id="booked-dates-title" class="text-base font-bold">Booked dates</h2>
    @if ($bookings->isEmpty())
        <p class="text-sm text-stone-600">No upcoming bookings.</p>
    @else
        <ul class="flex flex-col gap-1.5 text-sm font-medium text-red-700">
            @foreach ($bookings as $booking)
                <li>{{ $booking->start_date->format('j M Y') }} → {{ $booking->end_date->format('j M Y') }}</li>
            @endforeach
        </ul>
        <p class="text-[13px] text-stone-600">The second date is the departure day: you can arrive on that day.</p>
    @endif
</section>
