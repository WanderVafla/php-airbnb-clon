{{--
    Apartments list (issue #6). The filters are query parameters validated by IndexApartmentRequest.
    Each apartment is shown as a card (components/apartments/card). Texts: lang/en/apartments.php (index).
--}}
@use('App\ApartmentScope')
@use('App\ApartmentSort')

<x-layouts.app :title="__('apartments.index.title')">
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-7 px-4 pt-10 pb-16 sm:px-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h1 class="text-3xl font-bold">{{ __('apartments.index.title') }}</h1>
            <span class="text-sm text-stone-600">{{ trans_choice('apartments.index.results', $apartments->total(), ['count' => $apartments->total()]) }}</span>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-700 bg-red-50 px-4 py-3.5 text-[15px] text-red-800">
                <p>{{ __('apartments.index.invalid_filters') }}</p>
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
            aria-label="{{ __('apartments.index.filters.label') }}"
            class="flex flex-wrap items-end gap-4 rounded-xl border border-stone-300 bg-white p-5"
        >
            <div class="flex flex-[1_1_220px] flex-col gap-1.5">
                <label for="location" class="text-sm font-semibold">{{ __('apartments.index.filters.location') }}</label>
                <input
                    id="location"
                    name="location"
                    type="text"
                    value="{{ $location }}"
                    maxlength="100"
                    placeholder="{{ __('apartments.index.filters.location_placeholder') }}"
                    class="min-h-11 rounded-md border border-stone-400 px-3 focus:border-blue-600 focus:outline-2 focus:outline-blue-600/30"
                >
            </div>

            <fieldset class="flex flex-[1_1_320px] flex-col gap-1.5">
                <legend class="mb-1.5 text-sm font-semibold">{{ __('apartments.index.filters.scope') }}</legend>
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
                <label for="sort" class="text-sm font-semibold">{{ __('apartments.index.filters.sort') }}</label>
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
                    {{ __('apartments.index.filters.apply') }}
                </button>
                <a href="{{ route('apartments.index') }}" class="text-sm text-blue-600 underline hover:text-blue-700">{{ __('apartments.index.filters.reset') }}</a>
            </div>
        </form>

        @if ($apartments->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-stone-400 bg-white px-6 py-14 text-center">
                <h2 class="text-xl font-bold">{{ __('apartments.index.empty.title') }}</h2>
                <p class="max-w-105 text-stone-600">{{ __('apartments.index.empty.text') }}</p>
                <div class="mt-2 flex flex-wrap justify-center gap-3">
                    <a
                        href="{{ route('apartments.index') }}"
                        class="inline-flex min-h-11 items-center rounded-md border border-stone-900 px-4.5 font-medium hover:bg-stone-100"
                    >{{ __('apartments.index.empty.clear') }}</a>
                    @auth
                        <a
                            href="{{ route('apartments.create') }}"
                            class="inline-flex min-h-11 items-center rounded-md bg-blue-600 px-4.5 font-semibold text-white hover:bg-blue-700"
                        >{{ __('apartments.index.empty.add') }}</a>
                    @endauth
                </div>
            </div>
        @else
            <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-6">
                @foreach ($apartments as $apartment)
                    <x-apartments.card :apartment="$apartment" />
                @endforeach
            </div>

            {{ $apartments->links('pagination.numbers') }}
        @endif
    </div>
</x-layouts.app>
