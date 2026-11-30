@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · '.config('app.name') : config('app.name') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-stone-100 font-sans text-stone-900 antialiased">
        <header class="border-b border-stone-300 bg-white">
            <div class="flex items-center justify-between px-10 py-4">
                <a href="{{ route('home') }}" class="text-xl font-bold">{{ config('app.name') }}</a>

                <nav class="flex items-center gap-5 text-[15px]">
                    <a href="{{ url('/apartments') }}" class="hover:underline">Apartments</a>
                    @auth
                        <a href="{{ url('/bookings') }}" class="hover:underline">My bookings</a>
                        <a href="{{ url('/apartments/create') }}" class="hover:underline">+ New apartment</a>
                        <a href="{{ url('/profile') }}" class="hover:underline">Profile</a>
                        @if (auth()->user()->role === \App\UserRole::Admin)
                            <a href="{{ url('/admin/users') }}" class="hover:underline">Admin</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="cursor-pointer rounded-md border border-stone-900 px-4 py-2 hover:bg-stone-100"
                            >Log out</button>
                        </form>
                    @else
                        <a
                            href="{{ route('login') }}"
                            @class(['hover:underline', 'font-medium underline underline-offset-4' => request()->routeIs('login')])
                        >Log in</a>
                        <a
                            href="{{ route('register') }}"
                            class="rounded-md bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700"
                        >Register</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex grow flex-col">
            {{ $slot }}
        </main>

        <footer class="border-t border-stone-300 bg-white px-10 py-6 text-sm text-stone-600">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </footer>
    </body>
</html>
