{{--
    Booking page (issue #8): the apartment summary, a month calendar to choose the dates, and the booked dates.
    Steps (see BookingController::create): choose the check-in, then the check-out, then confirm.
    $startDate / $endDate: the chosen days (CarbonImmutable), or null; only days the calendar offers are kept.
    $nights / $total: set when both days are chosen.
    Texts: lang/en/bookings.php (create).
--}}
<x-layouts.app :title="__('bookings.create.title')">
    <div class="mx-auto flex w-full max-w-250 grow flex-col gap-6 px-4 pt-8 pb-16 sm:px-6">
        <a href="{{ route('apartments.show', $apartment) }}" class="text-sm text-blue-600 hover:text-blue-700">← {{ __('bookings.create.back') }}</a>
        <h1 class="text-3xl font-bold">{{ __('bookings.create.title') }}</h1>

        @if ($errors->any())
            <div role="alert" class="flex flex-col gap-1 rounded-lg border border-red-700 bg-red-50 p-4 text-red-800">
                <strong>{{ __('bookings.create.not_created') }}</strong>
                <ul class="flex flex-col gap-0.5 text-sm">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-wrap items-start gap-6">
            <section aria-label="{{ __('bookings.create.summary') }}" class="flex min-w-0 flex-[1_1_320px] flex-col overflow-hidden rounded-xl border border-stone-300 bg-white">
                @if ($apartment->coverImage)
                    <img
                        src="{{ $apartment->coverImage->url }}"
                        alt=""
                        class="h-50 w-full border-b border-stone-300 bg-stone-200 object-cover"
                    >
                @else
                    <div class="flex h-50 items-center justify-center border-b border-stone-300 bg-stone-200 text-sm text-stone-600">{{ __('apartments.card.no_photo') }}</div>
                @endif
                <div class="flex flex-col gap-1.5 p-5">
                    <strong class="text-lg wrap-break-word">{{ $apartment->title }}</strong>
                    <span class="text-sm wrap-break-word text-stone-600">
                        {{ $apartment->address->city }} · {{ trans_choice('apartments.card.rooms', $apartment->rooms, ['count' => $apartment->rooms]) }} · {{ __('bookings.create.owner', ['name' => $apartment->owner->first_name]) }}
                    </span>
                    <span class="text-[15px]"><strong>{{ $apartment->price_per_night }}</strong> {{ __('apartments.card.per_night') }}</span>
                </div>
            </section>

            <div aria-label="{{ __('bookings.create.form') }}" class="flex min-w-0 flex-[999_1_420px] flex-col gap-5 rounded-xl border border-stone-300 bg-white p-6">
                @if ($startDate)
                    <p class="text-[15px]">
                        {{ __('bookings.create.check_in') }} <strong>{{ $startDate->format('D j M Y') }}</strong> ·
                        <a href="{{ route('apartments.bookings.create', [$apartment, 'month' => $month->format('Y-m')]) }}" class="text-blue-600 underline hover:text-blue-700">{{ __('bookings.create.change') }}</a>
                    </p>
                @endif

                <form method="GET" action="{{ route('apartments.bookings.create', $apartment) }}" class="flex flex-col gap-4">
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    @if ($startDate)
                        <input type="hidden" name="start_date" value="{{ $startDate->toDateString() }}">
                    @endif

                    <x-bookings.calendar
                        :calendar="$calendar"
                        :month="$month"
                        :start-date="$startDate"
                        :end-date="$endDate"
                        :previous-month-url="$previousMonthUrl"
                        :next-month-url="$nextMonthUrl"
                    />

                    <div>
                        <button type="submit" @class([
                            'min-h-11 cursor-pointer rounded-md px-5 font-semibold',
                            'bg-blue-600 text-white hover:bg-blue-700' => $nights === null,
                            'border border-stone-900 bg-white font-medium hover:bg-stone-100' => $nights !== null,
                        ])>
                            @if (! $startDate)
                                {{ __('bookings.create.choose_check_out') }}
                            @elseif ($nights === null)
                                {{ __('bookings.create.see_total') }}
                            @else
                                {{ __('bookings.create.update_total') }}
                            @endif
                        </button>
                    </div>
                </form>

                @if ($nights !== null)
                    <dl class="flex flex-col gap-2.5 border-t border-stone-300 pt-4">
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-600">{{ $startDate->format('D j M Y') }} → {{ $endDate->format('D j M Y') }}</dt>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-stone-600">{{ $apartment->price_per_night }} × {{ trans_choice('bookings.create.nights', $nights, ['count' => $nights]) }}</dt>
                            <dd>{{ $total }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-stone-300 pt-2.5 text-lg font-bold">
                            <dt>{{ __('bookings.create.total') }}</dt>
                            <dd>{{ $total }}</dd>
                        </div>
                    </dl>

                    {{-- A separate POST form, so the CSRF token never goes into the URL of the GET form above. --}}
                    <form method="POST" action="{{ route('apartments.bookings.store', $apartment) }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input type="hidden" name="start_date" value="{{ $startDate->toDateString() }}">
                        <input type="hidden" name="end_date" value="{{ $endDate->toDateString() }}">
                        <button type="submit" class="min-h-12 cursor-pointer rounded-md bg-blue-600 px-6 font-semibold text-white hover:bg-blue-700">
                            {{ __('bookings.create.confirm') }}
                        </button>
                        <a href="{{ route('apartments.show', $apartment) }}" class="text-[15px] text-blue-600 underline hover:text-blue-700">{{ __('bookings.create.cancel') }}</a>
                    </form>
                @else
                    <p class="border-t border-stone-300 pt-4 text-sm text-stone-600">{{ __('bookings.create.choose_dates') }}</p>
                @endif

                <x-bookings.booked-dates :bookings="$apartment->upcomingBookings" class="border-t border-stone-300 pt-4" />
            </div>
        </div>
    </div>
</x-layouts.app>
