{{--
    Shows the flash messages of the session as toasts at the top of the screen, one per FlashType.
    Each toast hides itself after 10 seconds (CSS animation in resources/css/app.css).
    Set one in a controller with: redirect()->...->with(FlashType::Success->value, __('apartments.created'))
--}}
@use('App\FlashType')

@php
    $flashTypes = collect(FlashType::cases())
        ->filter(fn (FlashType $type): bool => session()->has($type->value));
@endphp

@if ($flashTypes->isNotEmpty())
    {{-- pointer-events-none: the empty space around the toasts never blocks clicks on the page. --}}
    <div class="pointer-events-none fixed inset-x-0 top-4 z-50 mx-auto flex w-full max-w-120 flex-col gap-3 px-4">
        @foreach ($flashTypes as $type)
            <x-flash.message :type="$type" :message="session($type->value)" />
        @endforeach
    </div>

    @vite('resources/js/flash/dismiss.js')
@endif
