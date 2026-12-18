{{--
    The site logo in the header, built from the app name by App\View\Components\Logo\Wordmark.
    The drawn letters are hidden from screen readers, which read the full name instead.
    The blue word is an inline flex box: it ignores the line breaks around the keyhole, so no space shows next to it.
--}}
<span {{ $attributes->class('tracking-tight whitespace-nowrap') }}>
    <span aria-hidden="true">@if ($plain){{ $plain }} @endif<span class="inline-flex items-baseline text-blue-600">{{ $beforeKeyhole }}@if ($hasKeyhole)<x-logo.keyhole class="size-[0.62em]" />@endif{{ $afterKeyhole }}</span></span>
    <span class="sr-only">{{ $name }}</span>
</span>
