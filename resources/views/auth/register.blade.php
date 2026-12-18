{{-- Register page (Fortify). Texts: lang/en/auth.php. --}}
<x-layouts.app :title="__('auth.register.title')">
    <div class="flex grow items-center justify-center px-4 py-16">
        <div class="w-full max-w-sm rounded-xl border border-stone-300 bg-white p-8">
            <h1 class="text-3xl font-bold">{{ __('auth.register.heading') }}</h1>

            <form method="POST" action="{{ route('register.store') }}" class="mt-5 flex flex-col gap-5" novalidate>
                @csrf

                <x-form.input name="first_name" :label="__('auth.fields.first_name')" autocomplete="given-name" required autofocus />
                <x-form.input name="last_name" :label="__('auth.fields.last_name')" autocomplete="family-name" required />
                <x-form.input name="email" :label="__('auth.fields.email')" type="email" autocomplete="email" required />
                <x-form.input
                    name="password"
                    :label="__('auth.fields.password')"
                    type="password"
                    :hint="__('auth.fields.password_hint')"
                    autocomplete="new-password"
                    required
                />
                <x-form.input
                    name="password_confirmation"
                    :label="__('auth.fields.password_confirmation')"
                    type="password"
                    autocomplete="new-password"
                    required
                />

                <button type="submit" class="rounded-md bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700">
                    {{ __('auth.register.submit') }}
                </button>

                <p class="text-center text-stone-600">
                    {{ __('auth.register.has_account') }}
                    <a href="{{ route('login') }}" class="text-blue-600 underline hover:text-blue-700">{{ __('auth.register.log_in') }}</a>
                </p>
            </form>
        </div>
    </div>
</x-layouts.app>
