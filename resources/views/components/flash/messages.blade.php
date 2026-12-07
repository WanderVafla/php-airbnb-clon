{{--
    Shows the flash messages of the session as toasts at the top of the screen, one per key.
    Each toast hides itself after 10 seconds (CSS animation in resources/css/app.css).
    Set one in a controller with: redirect()->...->with('success', 'Apartment created.')
--}}
@php
    $flashMessages = collect(['success', 'error', 'warning', 'info'])
        ->filter(fn (string $type): bool => session()->has($type))
        ->mapWithKeys(fn (string $type): array => [$type => session($type)]);
@endphp

@if ($flashMessages->isNotEmpty())
    {{-- pointer-events-none: the empty space around the toasts never blocks clicks on the page. --}}
    <div class="pointer-events-none fixed inset-x-0 top-4 z-50 mx-auto flex w-full max-w-120 flex-col gap-3 px-4">
        @foreach ($flashMessages as $type => $message)
            <x-flash.message :type="$type" :message="$message" />
        @endforeach
    </div>

    @vite('resources/js/flash/dismiss.js')
@endif
