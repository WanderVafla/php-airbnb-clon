{{-- Log in page (Fortify). Texts: lang/en/auth.php. --}}
<x-layouts.app :title="__('auth.login.title')">
    <div class="flex grow items-center justify-center px-4 py-16">
        <div class="w-full max-w-sm rounded-xl border border-stone-300 bg-white p-8">
            <h1 class="text-3xl font-bold">{{ __('auth.login.title') }}</h1>

            <form method="POST" action="{{ route('login.store') }}" class="mt-5 flex flex-col gap-5" novalidate>
                @csrf

                @error('email')
                    <div role="alert" class="rounded-md border border-red-700 bg-red-50 px-4 py-2.5 text-sm text-red-800">
                        {{ $message }}
                    </div>
                @enderror

                <div class="flex flex-col gap-2">
                    <label for="email" class="text-sm font-semibold">{{ __('auth.fields.email') }}</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        required
                        autofocus
                        class="rounded-md border border-stone-400 px-3 py-2.5 focus:border-blue-600 focus:outline-2 focus:outline-blue-600/30"
                    >
                </div>

                <div class="flex flex-col gap-2">
                    <label for="password" class="text-sm font-semibold">{{ __('auth.fields.password') }}</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        @class([
                            'rounded-md border px-3 py-2.5 focus:outline-2',
                            'border-stone-400 focus:border-blue-600 focus:outline-blue-600/30' => ! $errors->has('password'),
                            'border-red-700 focus:outline-red-700/30' => $errors->has('password'),
                        ])
                    >
                    @error('password')
                        <p class="text-sm text-red-800">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-3 py-1">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="size-4">
                    <span>{{ __('auth.login.remember') }}</span>
                </label>

                <button type="submit" class="rounded-md bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700">
                    {{ __('auth.login.submit') }}
                </button>

                <p class="text-center text-stone-600">
                    {{ __('auth.login.no_account') }}
                    <a href="{{ route('register') }}" class="text-blue-600 underline hover:text-blue-700">{{ __('auth.login.register') }}</a>
                </p>
            </form>
        </div>
    </div>
</x-layouts.app>
