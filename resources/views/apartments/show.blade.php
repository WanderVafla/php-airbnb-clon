{{--
    Apartment details page (issue #7).
    The status says "Booked until <departure day>" when a confirmed booking covers today, otherwise "Available now".
    The first photo is shown large; with several photos, the thumbnails and arrows change it.
    The tab title and the breadcrumb are shortened with "…"; the full title is the <h1>.
    The "Edit apartment" link only shows to the owner and to an admin (ApartmentPolicy::update).
    The "Delete apartment" link only shows to the owner and to an admin (ApartmentPolicy::delete).
    It opens ?show=delete, which shows the confirmation dialog ($isConfirmingDelete, checked in ApartmentController::show).
    Texts: lang/en/apartments.php (show).
--}}
<x-layouts.app :title="Str::limit($apartment->title, 60)">
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-6 px-4 pt-8 pb-16 sm:px-6">
        <nav aria-label="{{ __('apartments.show.breadcrumb') }}" class="flex flex-wrap gap-2 text-sm text-stone-600">
            <a href="{{ route('apartments.index') }}" class="text-blue-600 hover:text-blue-700">{{ __('apartments.index.title') }}</a>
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
                    {{ __('apartments.show.booked_until', ['date' => $apartment->currentBooking->end_date->format('j M Y')]) }}
                </span>
            @else
                <span class="inline-flex flex-none items-center gap-2 rounded-full border border-green-700 bg-green-50 px-3.5 py-2 text-sm font-semibold text-green-800">
                    <span aria-hidden="true" class="size-2 rounded-full bg-green-700"></span>
                    {{ __('apartments.show.available_now') }}
                </span>
            @endif
        </div>

        @if ($apartment->images->isNotEmpty())
            {{--
                Photo gallery, made dynamic by resources/js/apartments/photo-gallery.js.
                Without JavaScript the arrows and the counter stay hidden, and each thumbnail opens its photo.
            --}}
            <div data-photo-gallery class="flex flex-col gap-3">
                {{-- With a mouse, the arrows only show while the photo is hovered or an arrow has the keyboard focus; on touch screens they always show. --}}
                <div class="group relative">
                    <img
                        data-gallery-main
                        src="{{ $apartment->images->first()->url }}"
                        alt="{{ __('apartments.show.photo_alt', ['number' => 1, 'title' => $apartment->title]) }}"
                        class="h-105 w-full rounded-xl border border-stone-300 bg-stone-200 object-cover"
                    >
                    @if ($apartment->images->count() > 1)
                        <button
                            type="button"
                            data-gallery-previous
                            hidden
                            aria-label="{{ __('apartments.show.previous_photo') }}"
                            class="absolute top-1/2 left-3 flex size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-white/90 text-stone-900 shadow-md transition-opacity hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-600 pointer-fine:opacity-0 pointer-fine:group-focus-within:opacity-100 pointer-fine:group-hover:opacity-100"
                        >
                            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"></path></svg>
                        </button>
                        <button
                            type="button"
                            data-gallery-next
                            hidden
                            aria-label="{{ __('apartments.show.next_photo') }}"
                            class="absolute top-1/2 right-3 flex size-11 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-white/90 text-stone-900 shadow-md transition-opacity hover:bg-white focus-visible:outline-2 focus-visible:outline-blue-600 pointer-fine:opacity-0 pointer-fine:group-focus-within:opacity-100 pointer-fine:group-hover:opacity-100"
                        >
                            <svg aria-hidden="true" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18l6-6-6-6"></path></svg>
                        </button>
                        <span
                            data-gallery-counter
                            hidden
                            aria-live="polite"
                            class="absolute right-3 bottom-3 rounded-full bg-stone-900/75 px-2.5 py-1 text-xs font-medium text-white"
                        >1 / {{ $apartment->images->count() }}</span>
                    @endif
                </div>
                @if ($apartment->images->count() > 1)
                    <ul class="grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] gap-3">
                        @foreach ($apartment->images as $image)
                            <li>
                                <a
                                    href="{{ $image->url }}"
                                    data-gallery-thumbnail
                                    @if ($loop->first) aria-current="true" @endif
                                    class="block rounded-lg opacity-70 outline-offset-2 hover:opacity-100 focus-visible:outline-2 focus-visible:outline-blue-600 aria-[current=true]:opacity-100 aria-[current=true]:outline-3 aria-[current=true]:outline-blue-600"
                                >
                                    <img
                                        src="{{ $image->url }}"
                                        alt="{{ __('apartments.show.photo_alt', ['number' => $loop->iteration, 'title' => $apartment->title]) }}"
                                        loading="lazy"
                                        class="h-24 w-full rounded-lg border border-stone-300 bg-stone-200 object-cover"
                                    >
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @else
            <div class="flex h-105 items-center justify-center rounded-xl border border-stone-300 bg-stone-200 text-stone-600">
                {{ __('apartments.card.no_photo') }}
            </div>
        @endif

        <div class="flex flex-wrap items-start gap-8">
            <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-6">
                <dl class="grid grid-cols-[repeat(auto-fill,minmax(160px,1fr))] gap-4">
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">{{ __('apartments.show.price') }}</dt>
                        <dd class="mt-1 text-lg font-semibold">{{ $apartment->price_per_night }} {{ __('apartments.card.per_night') }}</dd>
                    </div>
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">{{ __('apartments.show.rooms') }}</dt>
                        <dd class="mt-1 text-lg font-semibold">{{ $apartment->rooms }}</dd>
                    </div>
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">{{ __('apartments.show.location') }}</dt>
                        <dd class="mt-1 truncate text-lg font-semibold">{{ $apartment->address->city }}</dd>
                    </div>
                    <div class="rounded-lg border border-stone-300 bg-white p-4">
                        <dt class="text-[13px] text-stone-600">{{ __('apartments.show.owner') }}</dt>
                        <dd class="mt-1 truncate text-lg font-semibold">{{ $apartment->owner->first_name }}</dd>
                    </div>
                </dl>

                <section aria-labelledby="description-title" class="flex flex-col gap-2">
                    <h2 id="description-title" class="text-xl font-bold">{{ __('apartments.show.about') }}</h2>
                    @if ($apartment->description)
                        <p class="leading-relaxed whitespace-pre-line wrap-break-word text-stone-700">{{ $apartment->description }}</p>
                    @else
                        <p class="text-stone-600">{{ __('apartments.show.no_description') }}</p>
                    @endif
                </section>
            </div>

            <aside aria-label="{{ __('apartments.show.booking.label') }}" class="flex flex-[1_1_340px] flex-col gap-4 rounded-xl border border-stone-300 bg-white p-6">
                <div class="text-xl"><strong>{{ $apartment->price_per_night }}</strong> {{ __('apartments.card.per_night') }}</div>
                @if ($apartment->isOwnedBy(auth()->user()))
                    <p class="rounded-md border border-stone-300 bg-stone-50 px-4 py-3 text-sm text-stone-700">
                        {{ __('apartments.show.booking.own_apartment') }}
                    </p>
                @else
                    {{-- Opens the booking page, where the dates are chosen on the calendar; a guest is asked to log in first, then comes back to it. --}}
                    <div class="flex flex-col gap-3">
                        <a href="{{ route('apartments.bookings.create', $apartment) }}" class="flex min-h-12 items-center justify-center rounded-md bg-blue-600 font-semibold text-white hover:bg-blue-700">
                            {{ __('apartments.show.booking.book') }}
                        </a>
                        <span class="text-[13px] text-stone-600">{{ __('apartments.show.booking.hint') }}</span>
                    </div>
                @endif

                @can('update', $apartment)
                    <a
                        href="{{ route('apartments.edit', $apartment) }}"
                        class="flex min-h-11 items-center justify-center rounded-md border border-stone-300 bg-white px-4 font-medium text-stone-900 hover:bg-stone-50"
                    >{{ __('apartments.show.edit') }}</a>
                @endcan

                @can('delete', $apartment)
                    <a
                        href="{{ route('apartments.show', [$apartment, 'show' => 'delete']) }}"
                        class="flex min-h-11 items-center justify-center rounded-md border border-red-700 bg-white px-4 font-medium text-red-700 hover:bg-red-50"
                    >{{ __('apartments.show.delete') }}</a>
                @endcan

                <x-bookings.booked-dates :bookings="$apartment->upcomingBookings" class="border-t border-stone-300 pt-4" />
            </aside>
        </div>
    </div>

    @if ($isConfirmingDelete)
        <x-apartments.delete-confirm :apartment="$apartment" />
    @endif

    @vite('resources/js/apartments/photo-gallery.js')
</x-layouts.app>
