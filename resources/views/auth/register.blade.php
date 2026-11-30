<x-layouts.app title="Register">
    <div class="flex grow items-center justify-center px-4 py-16">
        <div class="w-full max-w-sm rounded-xl border border-stone-300 bg-white p-8">
            <h1 class="text-3xl font-bold">Create an account</h1>

            <form method="POST" action="{{ route('register.store') }}" class="mt-5 flex flex-col gap-5" novalidate>
                @csrf

                <x-form.input name="first_name" label="First name" autocomplete="given-name" required autofocus />
                <x-form.input name="last_name" label="Last name" autocomplete="family-name" required />
                <x-form.input name="email" label="Email" type="email" autocomplete="email" required />
                <x-form.input
                    name="password"
                    label="Password"
                    type="password"
                    hint="At least 8 characters."
                    autocomplete="new-password"
                    required
                />
                <x-form.input
                    name="password_confirmation"
                    label="Confirm password"
                    type="password"
                    autocomplete="new-password"
                    required
                />

                <button type="submit" class="rounded-md bg-blue-600 py-3 font-semibold text-white hover:bg-blue-700">
                    Register
                </button>

                <p class="text-center text-stone-600">
                    Already have an account?
                    <a href="{{ route('login') }}" class="text-blue-600 underline hover:text-blue-700">Log in</a>
                </p>
            </form>
        </div>
    </div>
</x-layouts.app>
