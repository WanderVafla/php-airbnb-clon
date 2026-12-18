{{--
    One flash message toast. $type is an App\FlashType.
    $message is a string, or ['title' => ..., 'text' => ...] to show a bold title before the text.
    The bottom line shrinks until the toast hides. A click removes it (resources/js/flash/dismiss.js).
--}}
@use('App\FlashType')
@props(['type', 'message'])

@php
    $title = is_array($message) ? ($message['title'] ?? null) : null;
    $text = is_array($message) ? ($message['text'] ?? null) : $message;
@endphp

<div
    role="{{ $type === FlashType::Error ? 'alert' : 'status' }}"
    data-flash-toast
    @class([
        'pointer-events-auto relative flex cursor-pointer items-center gap-3 overflow-hidden rounded-lg border px-4 py-3.5 text-[15px] shadow-[0_8px_24px_rgb(0_0_0/0.12)]',
        'animate-flash-toast motion-reduce:animate-flash-toast-fade',
        'border-green-700 bg-green-50 text-green-900' => $type === FlashType::Success,
        'border-red-700 bg-red-50 text-red-900' => $type === FlashType::Error,
        'border-amber-700 bg-amber-50 text-amber-900' => $type === FlashType::Warning,
        'border-blue-600 bg-blue-50 text-blue-800' => $type === FlashType::Info,
    ])
>
    <svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2"
        stroke-linecap="round"
        stroke-linejoin="round"
        @class([
            'size-5.5 flex-none',
            'text-green-700' => $type === FlashType::Success,
            'text-red-700' => $type === FlashType::Error,
            'text-amber-700' => $type === FlashType::Warning,
            'text-blue-600' => $type === FlashType::Info,
        ])
    >
        @switch($type)
            @case(FlashType::Success)
                <circle cx="12" cy="12" r="9"></circle><path d="M8 12.5l2.5 2.5L16 9.5"></path>
                @break
            @case(FlashType::Error)
                <circle cx="12" cy="12" r="9"></circle><path d="M9 9l6 6M15 9l-6 6"></path>
                @break
            @case(FlashType::Warning)
                <path d="M12 3.5L2.5 20h19L12 3.5z"></path><path d="M12 10v4.5M12 17.5v.01"></path>
                @break
            @default
                <circle cx="12" cy="12" r="9"></circle><path d="M12 11v5.5M12 7.5v.01"></path>
        @endswitch
    </svg>

    <span class="grow">
        @if ($title)
            <strong>{{ $title }}</strong>
        @endif
        {{ $text }}
    </span>

    {{-- For keyboard users; shown by the script, because without JavaScript it could not work. --}}
    <button
        type="button"
        data-flash-close
        aria-label="{{ __('layout.flash.close') }}"
        class="-my-2 -mr-2 flex size-9 flex-none cursor-pointer items-center justify-center rounded-md opacity-70 hover:bg-black/5 hover:opacity-100"
        hidden
    >
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-4.5">
            <path d="M6 6l12 12M18 6L6 18"></path>
        </svg>
    </button>

    {{-- Time left before the toast hides. --}}
    <span
        aria-hidden="true"
        @class([
            'absolute inset-x-0 bottom-0 h-1 origin-left animate-flash-toast-timer',
            'bg-green-700' => $type === FlashType::Success,
            'bg-red-700' => $type === FlashType::Error,
            'bg-amber-700' => $type === FlashType::Warning,
            'bg-blue-600' => $type === FlashType::Info,
        ])
    ></span>
</div>
