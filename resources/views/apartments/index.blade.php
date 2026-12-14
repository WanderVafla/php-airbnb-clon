{{--
    Apartments list (issue #6). The filters are query parameters validated by IndexApartmentRequest.
    Each card shows the first photo and opens the apartment page.
    The badge says "Booked" when a confirmed booking covers today, otherwise "Available".
--}}
@use('App\ApartmentScope')
@use('App\ApartmentSort')

<x-layouts.app title="Apartments">
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-7 px-4 pt-10 pb-16 sm:px-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h1 class="text-3xl font-bold">Apartments</h1>
            <span class="text-sm text-stone-600">{{ $apartments->total() }} results</span>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-700 bg-red-50 px-4 py-3.5 text-[15px] text-red-800">
                <p>The filters were not valid, so they have been cleared.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="GET"
            action="{{ route('apartments.index') }}"
            aria-label="Filter and sort apartments"
            class="flex flex-wrap items-end gap-4 rounded-xl border border-stone-300 bg-white p-5"
        >
            <div class="flex flex-[1_1_220px] flex-col gap-1.5">
                <label for="location" class="text-sm font-semibold">Location</label>
                <input
                    id="location"
                    name="location"
                    type="text"
                    value="{{ $location }}"
                    maxlength="100"
                    placeholder="Any city"
                    class="min-h-11 rounded-md border border-stone-400 px-3 focus:border-blue-600 focus:outline-2 focus:outline-blue-600/30"
                >
            </div>

            <fieldset class="flex flex-[1_1_320px] flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-semibold">Show</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (ApartmentScope::availableTo(auth()->check()) as $scopeOption)
                        <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border border-stone-400 px-3.5 text-sm has-checked:border-stone-900 has-checked:bg-stone-900 has-checked:text-white">
                            <input type="radio" name="scope" value="{{ $scopeOption->value }}" @checked($scopeOption === $scope)>
                            {{ $scopeOption->label() }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="flex flex-[1_1_200px] flex-col gap-1.5">
                <label for="sort" class="text-sm font-semibold">Sort by</label>
                <select
                    id="sort"
                    name="sort"
                    class="min-h-11 rounded-md border border-stone-400 bg-white px-3 focus:border-blue-600 focus:outline-2 focus:outline-blue-600/30"
                >
                    @foreach (ApartmentSort::cases() as $sortOption)
                        <option value="{{ $sortOption->value }}" @selected($sortOption === $sort)>{{ $sortOption->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="min-h-11 cursor-pointer rounded-md bg-blue-600 px-5 font-semibold text-white hover:bg-blue-700">
                    Apply
                </button>
                <a href="{{ route('apartments.index') }}" class="text-sm text-blue-600 underline hover:text-blue-700">Reset</a>
            </div>
        </form>

        @if ($apartments->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-stone-400 bg-white px-6 py-14 text-center">
                <h2 class="text-xl font-bold">No apartments match your filters</h2>
                <p class="max-w-105 text-stone-600">Try another location or clear the filters.</p>
                <div class="mt-2 flex flex-wrap justify-center gap-3">
                    <a
                        href="{{ route('apartments.index') }}"
                        class="inline-flex min-h-11 items-center rounded-md border border-stone-900 px-4.5 font-medium hover:bg-stone-100"
                    >Clear filters</a>
                    @auth
                        <a
                            href="{{ route('apartments.create') }}"
                            class="inline-flex min-h-11 items-center rounded-md bg-blue-600 px-4.5 font-semibold text-white hover:bg-blue-700"
                        >Add an apartment</a>
                    @endauth
                </div>
            </div>
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-6">
                @foreach ($apartments as $apartment)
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
                @endforeach
            </div>

            {{ $apartments->links('pagination.numbers') }}
        @endif
    </div>
</x-layouts.app>
