{{--
    The page layout: header with the menu, main content and footer.
    menu: false leaves out the menu and the flash messages, which need the session and the signed-in user
    (used by the 500 page, see components/errors/page).
    Texts: lang/en/layout.php.
--}}
@props(['title' => null, 'menu' => true])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="overscroll-none">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · '.config('app.name') : config('app.name') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">

        @fonts

        @vite('resources/css/app.css')
    </head>
    <body class="flex min-h-screen flex-col bg-stone-100 font-sans text-stone-900 antialiased">
        <header class="border-b border-stone-300 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-y-3 px-4 py-4 sm:px-10">
                <a href="{{ route('home') }}" class="text-xl font-bold"><x-logo.wordmark /></a>

                @if ($menu)
                    {{-- CSS-only mobile menu: the checkbox state shows the nav through peer-checked. --}}
                    <input id="nav-toggle" type="checkbox" class="peer sr-only" aria-controls="main-nav">
                    <label
                        for="nav-toggle"
                        class="cursor-pointer rounded-md border border-stone-400 px-3 py-1.5 text-[15px] select-none peer-focus-visible:outline-2 peer-focus-visible:outline-blue-600 md:hidden"
                    >{{ __('layout.menu.toggle') }}</label>

                    <nav
                        id="main-nav"
                        class="hidden w-full flex-col items-start gap-4 border-t border-stone-200 pt-4 text-[15px] peer-checked:flex md:flex md:w-auto md:flex-row md:items-center md:gap-5 md:border-0 md:pt-0"
                    >
                        <a href="{{ route('apartments.index') }}" class="hover:underline">{{ __('layout.menu.apartments') }}</a>
                        @auth
                            <a href="{{ route('bookings.index') }}" class="hover:underline">{{ __('layout.menu.my_bookings') }}</a>
                            <a href="{{ route('apartments.create') }}" class="hover:underline">{{ __('layout.menu.new_apartment') }}</a>
                            @can('admin')
                                <a
                                    href="{{ route('admin.users.index') }}"
                                    @class(['hover:underline', 'font-semibold underline underline-offset-4' => request()->routeIs('admin.*')])
                                    @if (request()->routeIs('admin.*')) aria-current="page" @endif
                                >{{ __('layout.menu.admin') }}</a>
                            @endcan
                            <a
                                href="{{ route('profile.edit') }}"
                                @class(['hover:underline', 'font-medium underline underline-offset-4' => request()->routeIs('profile.edit')])
                                @if (request()->routeIs('profile.edit')) aria-current="page" @endif
                            >{{ __('layout.menu.profile') }}</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="cursor-pointer rounded-md border border-stone-900 px-4 py-2 hover:bg-stone-100"
                                >{{ __('layout.menu.log_out') }}</button>
                            </form>
                        @else
                            <a
                                href="{{ route('login') }}"
                                @class(['hover:underline', 'font-medium underline underline-offset-4' => request()->routeIs('login')])
                            >{{ __('layout.menu.log_in') }}</a>
                            <a
                                href="{{ route('register') }}"
                                class="rounded-md bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700"
                            >{{ __('layout.menu.register') }}</a>
                        @endauth
                    </nav>
                @endif
            </div>
        </header>

        <main class="flex grow flex-col">
            @if ($menu)
                <x-flash.messages />
            @endif

            {{ $slot }}
        </main>

        <footer class="flex items-center gap-2.5 border-t border-stone-300 bg-white px-4 py-6 text-sm text-stone-600 sm:px-10">
            <x-logo.keyhole class="size-5" />
            <span>&copy; {{ date('Y') }} {{ config('app.name') }}</span>
        </footer>
    </body>
</html>
