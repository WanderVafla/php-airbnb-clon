{{--
    One month of the booking calendar: a radio per day, inside the GET form of bookings/create.blade.php.
    Without $startDate the radios are "start_date" (choose the arrival); with it they are "end_date" (choose the departure).
    $calendar (App\Bookings\AvailabilityCalendar) decides which days are disabled; the server checks the booking again anyway.
    No JavaScript: the selected day is styled with has-checked, and the form is sent with its button.
    Texts: lang/en/bookings.php (calendar).
--}}
@props(['calendar', 'month', 'startDate' => null, 'endDate' => null, 'previousMonthUrl' => null, 'nextMonthUrl' => null])

@php
    $isChoosingCheckOut = $startDate !== null;
    $fieldName = $isChoosingCheckOut ? 'end_date' : 'start_date';
@endphp

<fieldset class="flex min-w-0 flex-col gap-3">
    <legend class="mb-3 font-semibold">
        {{ $isChoosingCheckOut ? __('bookings.calendar.choose_check_out') : __('bookings.calendar.choose_check_in') }}
    </legend>

    <div class="flex items-center justify-between gap-3 text-sm">
        @if ($previousMonthUrl)
            <a href="{{ $previousMonthUrl }}" class="text-blue-600 hover:text-blue-700">← {{ $month->subMonth()->format('F') }}</a>
        @else
            <span aria-hidden="true"></span>
        @endif
        <strong class="text-base">{{ $month->format('F Y') }}</strong>
        @if ($nextMonthUrl)
            <a href="{{ $nextMonthUrl }}" class="text-blue-600 hover:text-blue-700">{{ $month->addMonth()->format('F') }} →</a>
        @else
            <span aria-hidden="true"></span>
        @endif
    </div>

    <div class="grid grid-cols-7 gap-1.5">
        @foreach (__('bookings.calendar.weekdays') as $weekday)
            <span aria-hidden="true" class="text-center text-xs font-semibold text-stone-600">{{ $weekday }}</span>
        @endforeach

        @foreach ($calendar->weeks($month) as $week)
            @foreach ($week as $day)
                @if ($day === null)
                    <span aria-hidden="true"></span>
                    @continue
                @endif

                @php
                    $isBooked = $calendar->isNightBooked($day);
                    $isCheckIn = $isChoosingCheckOut && $day->equalTo($startDate);
                    $isInStay = $endDate !== null && $day->greaterThan($startDate) && $day->lessThan($endDate);
                    $isAvailable = $isChoosingCheckOut ? $calendar->canCheckOut($startDate, $day) : $calendar->canCheckIn($day);
                    $isChecked = ($isChoosingCheckOut ? $endDate : $startDate)?->equalTo($day) ?? false;
                @endphp

                <label
                    aria-label="{{ collect([$day->format('l j F Y'), $isCheckIn ? __('bookings.calendar.day_check_in') : null, $isBooked ? __('bookings.calendar.day_booked') : null])->filter()->implode(', ') }}"
                    @class([
                        'relative flex min-h-11 items-center justify-center rounded-lg border text-[15px] has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-blue-600',
                        'border-blue-600 bg-blue-600 font-bold text-white' => $isCheckIn,
                        'cursor-pointer border-blue-200 bg-blue-50 text-blue-800 hover:border-blue-600' => ! $isCheckIn && $isInStay,
                        'cursor-pointer border-stone-300 bg-white hover:border-blue-600' => ! $isCheckIn && ! $isInStay && $isAvailable,
                        'cursor-not-allowed border-red-200 bg-red-50 text-red-700 line-through' => ! $isCheckIn && ! $isAvailable && $isBooked,
                        'cursor-not-allowed border-stone-200 bg-stone-100 text-stone-400' => ! $isCheckIn && ! $isAvailable && ! $isBooked,
                        'has-checked:border-blue-600 has-checked:bg-blue-600 has-checked:font-bold has-checked:text-white',
                    ])
                >
                    <input type="radio" name="{{ $fieldName }}" value="{{ $day->toDateString() }}" @checked($isChecked) @disabled(! $isAvailable) class="sr-only">
                    {{ $day->day }}
                </label>
            @endforeach
        @endforeach
    </div>
</fieldset>

<div class="flex flex-wrap gap-4 text-[13px] text-stone-600">
    <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-3.5 rounded border border-stone-300 bg-white"></span>{{ __('bookings.calendar.legend.free') }}</span>
    <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-3.5 rounded bg-blue-600"></span>{{ __('bookings.calendar.legend.selected') }}</span>
    <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-3.5 rounded border border-red-200 bg-red-50"></span>{{ __('bookings.calendar.legend.booked') }}</span>
    <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-3.5 rounded border border-stone-200 bg-stone-100"></span>{{ __('bookings.calendar.legend.not_available') }}</span>
</div>
