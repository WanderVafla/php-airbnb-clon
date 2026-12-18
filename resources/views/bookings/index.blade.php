{{--
    My bookings (issue #10): the bookings of the signed-in user, with their apartment, dates and status.
    $bookings: one page of the user's bookings (BookingController::index): current, future confirmed,
    future pending, past, not confirmed (over but never accepted), then cancelled.
    The status is Booking::listStatus(); past, not confirmed and cancelled rows are greyed out.
    A pending booking that is not over (Booking::isCancellable) has a "Cancel booking" button
    (BookingController::cancel), which brings the user back to this page.
    Texts: lang/en/bookings.php (index).
--}}
<x-layouts.app :title="__('bookings.index.title')">
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-6 px-4 pt-10 pb-16 sm:px-6">
        <h1 class="text-3xl font-bold">{{ __('bookings.index.title') }}</h1>

        @if ($bookings->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-stone-400 bg-white px-6 py-14 text-center">
                <h2 class="text-xl font-bold">{{ __('bookings.index.empty.title') }}</h2>
                <p class="max-w-105 text-stone-600">{{ __('bookings.index.empty.text') }}</p>
                <a
                    href="{{ route('apartments.index') }}"
                    class="mt-2 inline-flex min-h-11 items-center rounded-md bg-blue-600 px-4.5 font-semibold text-white hover:bg-blue-700"
                >{{ __('bookings.index.empty.browse') }}</a>
            </div>
        @else
            <div class="overflow-x-auto rounded-xl border border-stone-300 bg-white">
                <table class="w-full min-w-180 border-collapse text-[15px]">
                    <thead>
                        <tr class="bg-stone-100 text-left text-[13px] text-stone-600">
                            <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('bookings.index.columns.apartment') }}</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('bookings.index.columns.dates') }}</th>
                            <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('bookings.index.columns.status') }}</th>
                            <th scope="col" class="px-4 py-3.5 text-right font-semibold">{{ __('bookings.index.columns.action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            @php($listStatus = $booking->listStatus())
                            <tr @class([
                                'border-t border-stone-300',
                                'bg-stone-100 text-stone-600' => $listStatus->isGreyed(),
                                'bg-white text-stone-900' => ! $listStatus->isGreyed(),
                            ])>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if ($booking->apartment->coverImage)
                                            <img
                                                src="{{ $booking->apartment->coverImage->url }}"
                                                alt=""
                                                loading="lazy"
                                                class="h-12 w-16 flex-none rounded-md bg-stone-200 object-cover"
                                            >
                                        @else
                                            <div class="h-12 w-16 flex-none rounded-md bg-stone-200"></div>
                                        @endif
                                        {{-- Long titles and cities are cut with "…" so the table keeps its width; the full text is in the tooltip. --}}
                                        <div class="flex w-0 max-w-80 min-w-40 grow flex-col gap-0.5">
                                            <a
                                                href="{{ route('apartments.show', $booking->apartment) }}"
                                                title="{{ $booking->apartment->title }}"
                                                class="truncate font-semibold underline"
                                            >{{ $booking->apartment->title }}</a>
                                            <span title="{{ $booking->apartment->address->city }}" class="truncate text-[13px]">{{ $booking->apartment->address->city }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">{{ $booking->start_date->format('j M Y') }} → {{ $booking->end_date->format('j M Y') }}</td>
                                <td class="px-4 py-3.5">
                                    <span @class([
                                        'inline-block w-30 rounded-full border px-2.5 py-1 text-center text-[13px] whitespace-nowrap',
                                        'border-stone-400' => $listStatus->isGreyed(),
                                        'border-stone-900' => ! $listStatus->isGreyed(),
                                    ])>{{ $listStatus->label() }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    @if ($booking->isCancellable())
                                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="min-h-11 cursor-pointer rounded-md border border-red-700 bg-white px-4 font-medium text-red-700 hover:bg-red-50">
                                                {{ __('bookings.cancel') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[13px]">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-sm text-stone-600">{{ __('bookings.index.showing', ['first' => $bookings->firstItem(), 'last' => $bookings->lastItem(), 'total' => $bookings->total()]) }}</span>
                {{ $bookings->links('pagination.numbers') }}
            </div>
        @endif
    </div>
</x-layouts.app>
