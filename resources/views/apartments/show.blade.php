{{--
    Apartment details page (issue #7).
    The status says "Booked until <departure day>" when a booking covers today, otherwise "Available now".
    The first photo is shown large, the others as thumbnails under it.
    The tab title and the breadcrumb are shortened with "…"; the full title is the <h1>.
--}}
<x-layouts.app :title="Str::limit($apartment->title, 60)">
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-6 px-4 pt-8 pb-16 sm:px-6">
        <nav aria-label="Breadcrumb" class="flex flex-wrap gap-2 text-sm text-stone-600">
            <a href="{{ route('apartments.index') }}" class="text-blue-600 hover:text-blue-700">Apartments</a>
            <span aria-hidden="true">/</span>
            <span title="{{ $apartment->title }}" class="max-w-80 min-w-0 truncate">{{ $apartment->title }}</span>
        </nav>

        <div class="flex flex-wrap items-start justify-between gap-4">
            {{-- min-w-0 and wrap-break-word let a long word (title, street) go to a new line instead of overflowing. --}}
            <div class="flex min-w-0 flex-[1_1_480px] flex-col gap-2">
                <h1 class="text-3xl font-bold wrap-break-word">{{ $apartment->title }}</h1>
                <span class="wrap-break-word text-stone-600">{{ $apartment->address->street }}, {{ $apartment->address->postal_code }} {{ $apartment->address->city }}</span>
            </div>
            @if ($apartment->currentBooking)
                <span class="inline-flex flex-none items-center gap-2 rounded-full border border-red-700 bg-red-50 px-3.5 py-2 text-sm font-semibold text-red-800">
                    <span aria-hidden="true" class="size-2 rounded-full bg-red-700"></span>
                    Booked until {{ $apartment->currentBooking->end_date->format('j M Y') }}
                </span>
            @else
                <span class="inline-flex flex-none items-center gap-2 rounded-full border border-green-700 bg-green-50 px-3.5 py-2 text-sm font-semibold text-green-800">
                    <span aria-hidden="true" class="size-2 rounded-full bg-green-700"></span>
                    Available now
                </span>
            @endif
        </div>

        @if ($apartment->images->isNotEmpty())
            <div class="flex flex-col gap-3">
                <img
                    src="{{ $apartment->images->first()->url }}"
                    alt="Main photo of {{ $apartment->title }}"
                    class="h-105 w-full rounded-xl border border-stone-300 bg-stone-200 object-cover"
                >
                @if ($apartment->images->count() > 1)
                    <ul class="grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] gap-3">
                        @foreach ($apartment->images->skip(1) as $image)
                            <li>
                                <img
                                    src="{{ $image->url }}"
                                    alt="Photo {{ $loop->iteration + 1 }} of {{ $apartment->title }}"
                                    loading="lazy"
                                    class="h-24 w-full rounded-lg border border-stone-300 bg-stone-200 object-cover"
                                >
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @else
            <div class="flex h-105 items-center justify-center rounded-xl border border-stone-300 bg-stone-200 text-stone-600">
                No photo
            </div>
        @endif

        <div class="flex flex-wrap items-start gap-8">
            <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-6">
                <dl class="grid grid-cols-[repeat(auto-fill,minmax(160px,1fr))] gap-4">
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">Price</dt>
                        <dd class="mt-1 text-lg font-semibold">{{ $apartment->price_per_night }} / night</dd>
                    </div>
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">Rooms</dt>
                        <dd class="mt-1 text-lg font-semibold">{{ $apartment->rooms }}</dd>
                    </div>
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">Location</dt>
                        <dd class="mt-1 truncate text-lg font-semibold">{{ $apartment->address->city }}</dd>
                    </div>
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">Owner</dt>
                        <dd class="mt-1 truncate text-lg font-semibold">{{ $apartment->owner->first_name }}</dd>
                    </div>
                </dl>

                <section aria-labelledby="description-title" class="flex flex-col gap-2">
                    <h2 id="description-title" class="text-xl font-bold">About this place</h2>
                    @if ($apartment->description)
                        <p class="leading-relaxed whitespace-pre-line wrap-break-word text-stone-700">{{ $apartment->description }}</p>
                    @else
                        <p class="text-stone-600">The owner has not written a description yet.</p>
                    @endif
                </section>
            </div>

            <aside aria-label="Book this apartment" class="flex flex-[1_1_340px] flex-col gap-4 rounded-xl border border-stone-300 bg-white p-6">
                <div class="text-xl"><strong>{{ $apartment->price_per_night }}</strong> / night</div>
                {{-- No action yet: the booking is issue #8. --}}
                <form class="flex flex-col gap-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1.5">
                            <label for="start_date" class="text-sm font-semibold">Check-in</label>
                            <input id="start_date" type="date" class="min-h-11 rounded-md border border-stone-400 px-2.5">
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="end_date" class="text-sm font-semibold">Check-out</label>
                            <input id="end_date" type="date" class="min-h-11 rounded-md border border-stone-400 px-2.5">
                        </div>
                    </div>
                    <button type="button" class="min-h-12 cursor-pointer rounded-md bg-blue-600 font-semibold text-white hover:bg-blue-700">
                        Book
                    </button>
                    <span class="text-[13px] text-stone-600">You won't be charged yet. Log in required.</span>
                </form>
            </aside>
        </div>
    </div>
</x-layouts.app>
