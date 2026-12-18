{{--
    The template of every error page (resources/views/errors): the big grey code, a heading, one line of text
    and the buttons. The first button is the main one (blue), the others are secondary.
    menu: false hides the menu and the flash messages of the layout, for a page that must work
    without the session or the database (500).

    @param  int  $code
    @param  string  $title
    @param  string  $heading
    @param  string  $text
    @param  list<array{url: string, label: string}>  $links
    @param  bool  $menu
--}}
@props(['code', 'title', 'heading', 'text', 'links', 'menu' => true])

<x-layouts.app :title="$title" :menu="$menu">
    <div class="mx-auto flex w-full max-w-160 grow flex-col items-center justify-center gap-4 px-4 py-20 text-center sm:px-6">
        <span class="text-8xl leading-none font-bold text-stone-400">{{ $code }}</span>
        <h1 class="text-[28px] font-bold">{{ $heading }}</h1>
        <p class="leading-relaxed text-stone-600">{{ $text }}</p>
        <div class="mt-2 flex flex-wrap justify-center gap-3">
            @foreach ($links as $link)
                <a
                    href="{{ $link['url'] }}"
                    @class([
                        'inline-flex min-h-11 items-center rounded-md px-4.5',
                        'bg-blue-600 font-semibold text-white hover:bg-blue-700' => $loop->first,
                        'border border-stone-900 bg-white hover:bg-stone-100' => ! $loop->first,
                    ])
                >{{ $link['label'] }}</a>
            @endforeach
        </div>
    </div>
</x-layouts.app>
