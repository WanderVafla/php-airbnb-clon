{{--
    Profile (issue #14): the account of the signed-in user, a form to update the first name, last name
    and email, and a form to change the password.
    $user: the signed-in user, with apartments_count and bookings_count (ProfileController).
    Both forms are saved by Fortify (PUT user-profile-information.update and user-password.update, with our
    actions in app/Actions/Fortify); their errors come in the named bags "updateProfileInformation" and "updatePassword".
    The account form needs the current password: resources/js/profile/confirm-changes.js asks for it in a dialog
    that lists the changes (old → new, from the data-original values); without JavaScript it is a field of the form.
--}}
<x-layouts.app title="Profile">
    <div class="mx-auto flex w-full max-w-180 grow flex-col gap-6 px-4 pt-10 pb-16 sm:px-6">
        <h1 class="text-3xl font-bold">Profile</h1>

        <section aria-labelledby="current-title" class="flex flex-col gap-4.5 rounded-xl border border-stone-300 bg-white p-6">
            <div class="flex flex-wrap items-center gap-4">
                <div
                    aria-hidden="true"
                    class="flex size-14 flex-none items-center justify-center rounded-full bg-stone-200 text-xl font-bold text-stone-600"
                >{{ $user->initials() }}</div>
                <div class="flex min-w-0 flex-col gap-0.5 wrap-anywhere">
                    <h2 id="current-title" class="text-xl font-bold">{{ $user->first_name }} {{ $user->last_name }}</h2>
                    <span class="text-sm text-stone-600">{{ $user->email }}</span>
                </div>
            </div>

            <dl class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3">
                <div class="rounded-lg bg-stone-100 px-3.5 py-3">
                    <dt class="text-[13px] text-stone-600">Member since</dt>
                    <dd class="mt-1 font-semibold">{{ $user->created_at->format('d.m.Y') }}</dd>
                </div>
                <div class="rounded-lg bg-stone-100 px-3.5 py-3">
                    <dt class="text-[13px] text-stone-600">My apartments</dt>
                    <dd class="mt-1 font-semibold">
                        <a href="{{ route('apartments.index', ['scope' => 'mine']) }}" class="text-blue-600 underline hover:text-blue-800">{{ $user->apartments_count }}</a>
                    </dd>
                </div>
                <div class="rounded-lg bg-stone-100 px-3.5 py-3">
                    <dt class="text-[13px] text-stone-600">My bookings</dt>
                    <dd class="mt-1 font-semibold">
                        <a href="{{ route('bookings.index') }}" class="text-blue-600 underline hover:text-blue-800">{{ $user->bookings_count }}</a>
                    </dd>
                </div>
            </dl>
        </section>

        <form
            method="POST"
            action="{{ route('user-profile-information.update') }}"
            aria-labelledby="info-title"
            class="flex flex-col gap-4.5 rounded-xl border border-stone-300 bg-white p-6"
            data-confirm-changes
            novalidate
        >
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-1">
                <h2 id="info-title" class="text-xl font-bold">Account information</h2>
                <span class="text-sm text-stone-600">Update your name and email.</span>
            </div>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
                <x-form.input
                    name="first_name"
                    label="First name"
                    :value="$user->first_name"
                    bag="updateProfileInformation"
                    :data-original="$user->first_name"
                    data-label="First name"
                    autocomplete="given-name"
                    required
                />
                <x-form.input
                    name="last_name"
                    label="Last name"
                    :value="$user->last_name"
                    bag="updateProfileInformation"
                    :data-original="$user->last_name"
                    data-label="Last name"
                    autocomplete="family-name"
                    required
                />
            </div>
            <x-form.input
                name="email"
                label="Email"
                type="email"
                :value="$user->email"
                bag="updateProfileInformation"
                :data-original="$user->email"
                data-label="Email"
                autocomplete="email"
                required
            />

            {{-- Without JavaScript this field stays here; the script moves it into the dialog below. --}}
            <div data-confirm-password>
                <x-form.input
                    name="current_password"
                    label="Current password"
                    type="password"
                    hint="Needed to save your changes."
                    bag="updateProfileInformation"
                    autocomplete="current-password"
                    required
                />
            </div>

            <div>
                <button type="submit" class="min-h-11 cursor-pointer rounded-md bg-blue-600 px-5 font-semibold text-white hover:bg-blue-700">Save</button>
            </div>

            {{-- Opened by resources/js/profile/confirm-changes.js before the form is sent. --}}
            <dialog
                data-confirm-dialog
                aria-labelledby="confirm-title"
                class="m-auto w-[calc(100%-2rem)] max-w-130 rounded-xl border border-stone-300 bg-white text-stone-900 backdrop:bg-stone-900/50"
            >
                <div class="flex flex-col gap-5 p-6 sm:p-8">
                    <h2 id="confirm-title" class="text-2xl font-bold">Confirm your changes</h2>

                    <p data-confirm-unchanged class="text-stone-700" hidden>You haven't changed anything.</p>

                    <dl data-confirm-list class="flex flex-col gap-3 wrap-anywhere"></dl>

                    <template data-confirm-row>
                        <div class="rounded-lg bg-stone-100 px-3.5 py-3">
                            <dt data-confirm-label class="text-[13px] text-stone-600"></dt>
                            <dd class="mt-1 flex flex-wrap items-center gap-x-2">
                                <span data-confirm-old class="text-stone-600 line-through"></span>
                                <span aria-hidden="true">→</span>
                                <span class="sr-only">becomes</span>
                                <span data-confirm-new class="font-semibold"></span>
                            </dd>
                        </div>
                    </template>

                    <div data-confirm-password-slot></div>

                    <div class="flex flex-wrap justify-end gap-3">
                        <button
                            type="button"
                            data-confirm-cancel
                            class="min-h-11 cursor-pointer rounded-md border border-stone-900 px-4.5 font-medium hover:bg-stone-100"
                        >Cancel</button>
                        <button
                            type="submit"
                            data-confirm-submit
                            class="min-h-11 cursor-pointer rounded-md bg-blue-600 px-4.5 font-semibold text-white hover:bg-blue-700"
                        >Save changes</button>
                    </div>
                </div>
            </dialog>
        </form>

        <form
            method="POST"
            action="{{ route('user-password.update') }}"
            aria-labelledby="password-title"
            class="flex flex-col gap-4.5 rounded-xl border border-stone-300 bg-white p-6"
            novalidate
        >
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-1">
                <h2 id="password-title" class="text-xl font-bold">Change password</h2>
                <span class="text-sm text-stone-600">Use at least 8 characters.</span>
            </div>

            <x-form.input
                name="current_password"
                id="password_current_password"
                label="Current password"
                type="password"
                bag="updatePassword"
                autocomplete="current-password"
                required
            />

            <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
                <x-form.input name="password" label="New password" type="password" bag="updatePassword" autocomplete="new-password" required />
                <x-form.input name="password_confirmation" label="Confirm new password" type="password" bag="updatePassword" autocomplete="new-password" required />
            </div>

            <div>
                <button type="submit" class="min-h-11 cursor-pointer rounded-md bg-blue-600 px-5 font-semibold text-white hover:bg-blue-700">Update password</button>
            </div>
        </form>
    </div>

    @vite('resources/js/profile/confirm-changes.js')
</x-layouts.app>
