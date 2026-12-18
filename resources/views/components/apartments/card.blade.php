{{--
    One apartment card, used by the apartments list and the home page.
    It shows the first photo, the title, description, city, rooms and price, and opens the apartment page.
    The apartment needs address, coverImage and is_booked_today (Apartment::withBookedToday):
    the badge says "Booked" when a confirmed booking covers today, otherwise "Available".
--}}
@props(['apartment'])

{{-- The title link covers the whole card (after:inset-0), so a click anywhere opens the apartment. --}}
<article class="relative flex flex-col overflow-hidden rounded-xl border border-stone-300 bg-white hover:border-stone-500 hover:shadow-md has-focus-visible:outline-2 has-focus-visible:outline-blue-600">
    @if ($apartment->coverImage)
        <img
            src="{{ $apartment->coverImage->url }}"
            alt=""
            loading="lazy"
            class="h-45 w-full border-b border-stone-300 bg-stone-200 object-cover"
        >
    @else
        <div class="flex h-45 items-center justify-center border-b border-stone-300 bg-stone-200 text-sm text-stone-600">No photo</div>
    @endif
    <div class="flex grow flex-col gap-1.5 p-4">
        <strong title="{{ $apartment->title }}" class="truncate text-[17px]">
            <a
                href="{{ route('apartments.show', $apartment) }}"
                class="after:absolute after:inset-0 focus-visible:outline-none"
            >{{ $apartment->title }}</a>
        </strong>
        @if ($apartment->description)
            <p class="line-clamp-2 text-sm wrap-break-word text-stone-700">{{ $apartment->description }}</p>
        @endif
        <span class="truncate text-sm text-stone-600">{{ $apartment->address->city }}</span>

        {{-- mt-auto keeps the rooms and price at the bottom, so they line up across the cards of a row. --}}
        <span class="mt-auto pt-2 text-sm text-stone-600">{{ $apartment->rooms }} {{ Str::plural('room', $apartment->rooms) }}</span>
        <div class="flex items-center justify-between gap-2">
            <span class="text-[15px]"><strong>{{ $apartment->price_per_night }}</strong> / night</span>
            @if ($apartment->is_booked_today)
                <span class="flex-none rounded-full border border-red-700 bg-red-50 px-2 py-1 text-xs text-red-800">Booked</span>
            @else
                <span class="flex-none rounded-full border border-green-700 bg-green-50 px-2 py-1 text-xs text-green-800">Available</span>
            @endif
        </div>
    </div>
</article>
