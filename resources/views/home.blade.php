{{--
    Home page (issue #13): the search form, then the most rented cities with apartment suggestions.
    $locations comes from App\Recommendations\TopRentedLocations; its settings are in config/recommendations.php.
    With no confirmed booking yet, an empty state links to the apartments list.
    The apartments of each city are in a carousel; resources/js/home/carousel.js adds its arrows.
    Texts: lang/en/home.php.
--}}
<x-layouts.app>
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-12 px-4 pt-10 pb-16 sm:px-6">
        <section
            aria-labelledby="hero-title"
            class="flex flex-col items-center gap-5 rounded-xl border border-dashed border-stone-400 bg-stone-200 px-8 py-14 text-center"
        >
            <h1 id="hero-title" class="text-4xl leading-tight font-bold sm:text-[40px]">{{ __('home.hero.title') }}</h1>
            <p class="text-[17px] text-stone-600">{{ __('home.hero.text') }}</p>

            <form method="GET" action="{{ route('apartments.index') }}" class="flex w-full max-w-140 flex-wrap justify-center gap-3">
                <label for="hero-location" class="sr-only">{{ __('home.hero.location') }}</label>
                <input
                    id="hero-location"
                    name="location"
                    type="text"
                    maxlength="100"
                    placeholder="{{ __('home.hero.location_placeholder') }}"
                    class="min-h-12 min-w-0 flex-[1_1_280px] rounded-md border border-stone-400 bg-white px-4 focus:border-blue-600 focus:outline-2 focus:outline-blue-600/30"
                >
                <button type="submit" class="min-h-12 cursor-pointer rounded-md bg-blue-600 px-6 font-semibold text-white hover:bg-blue-700">
                    {{ __('home.hero.search') }}
                </button>
            </form>
        </section>

        <section aria-labelledby="top-title" class="flex flex-col gap-8">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="top-title" class="text-[28px] font-bold">{{ __('home.top.title') }}</h2>
                <span class="text-sm text-stone-600">{{ __('home.top.ranked_by') }}</span>
            </div>

            @if ($locations->isEmpty())
                <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-stone-400 bg-white px-6 py-12 text-center">
                    <h3 class="text-xl font-bold">{{ __('home.top.empty.title') }}</h3>
                    <p class="max-w-105 text-stone-600">{{ __('home.top.empty.text') }}</p>
                    <a href="{{ route('apartments.index') }}" class="mt-2 font-semibold text-blue-600 hover:text-blue-700">{{ __('home.top.empty.browse') }}</a>
                </div>
            @else
                @foreach ($locations as $location)
                    <section
                        data-carousel
                        aria-labelledby="location-{{ $loop->iteration }}"
                        class="flex flex-col gap-4 border-b border-stone-300 pb-8"
                    >
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="inline-flex size-9 flex-none items-center justify-center rounded-full bg-stone-900 font-bold text-white">
                                {{ $loop->iteration }}
                            </span>
                            <h3 id="location-{{ $loop->iteration }}" class="text-[22px] font-bold wrap-anywhere">{{ $location->city }}</h3>
                            <span class="text-sm text-stone-600">{{ trans_choice('home.top.bookings_count', $location->bookingsCount, ['count' => $location->bookingsCount]) }}</span>
                            <div class="ml-auto flex items-center gap-3">
                                <a
                                    href="{{ route('apartments.index', ['location' => $location->city]) }}"
                                    class="text-[15px] text-blue-600 hover:text-blue-700"
                                >{{ __('home.top.see_all', ['city' => $location->city]) }}</a>
                                {{-- The arrows need resources/js/home/carousel.js, so they stay hidden without it. --}}
                                <button
                                    type="button"
                                    data-carousel-previous
                                    hidden
                                    aria-controls="carousel-{{ $loop->iteration }}"
                                    aria-label="{{ __('home.top.previous', ['city' => $location->city]) }}"
                                    class="flex size-11 flex-none cursor-pointer items-center justify-center rounded-full border border-stone-400 bg-white text-stone-900 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-blue-600 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-white"
                                >
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"></path></svg>
                                </button>
                                <button
                                    type="button"
                                    data-carousel-next
                                    hidden
                                    aria-controls="carousel-{{ $loop->iteration }}"
                                    aria-label="{{ __('home.top.next', ['city' => $location->city]) }}"
                                    class="flex size-11 flex-none cursor-pointer items-center justify-center rounded-full border border-stone-400 bg-white text-stone-900 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-blue-600 disabled:cursor-default disabled:opacity-40 disabled:hover:bg-white"
                                >
                                    <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"></path></svg>
                                </button>
                            </div>
                        </div>

                        {{--
                            Carousel: a row that scrolls sideways and stops on each card (CSS scroll-snap),
                            so it works with a swipe, the trackpad or the keyboard even without JavaScript.
                        --}}
                        <ul
                            id="carousel-{{ $loop->iteration }}"
                            data-carousel-track
                            tabindex="0"
                            aria-label="{{ __('home.top.apartments_in', ['city' => $location->city]) }}"
                            class="-mx-1 flex snap-x snap-mandatory scroll-px-1 gap-6 overflow-x-auto overscroll-x-contain px-1 pt-1 pb-4 focus-visible:outline-2 focus-visible:outline-blue-600 motion-safe:scroll-smooth"
                        >
                            @foreach ($location->apartments as $apartment)
                                <li class="flex w-[min(280px,85%)] flex-none snap-start *:w-full">
                                    <x-apartments.card :apartment="$apartment" />
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            @endif
        </section>
    </div>

    @vite('resources/js/home/carousel.js')
</x-layouts.app>
