<x-layouts.app title="New apartment">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 pt-10 pb-16 sm:px-6">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-3xl font-bold">New apartment</h1>
            <p class="text-stone-600">Offer your place for rent. Fields with * are required.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-700 bg-red-50 px-4 py-3.5 text-[15px] text-red-800">
                Please fix the errors below.
            </div>
        @endif

        <x-apartments.form :action="route('apartments.store')" submit-label="Create apartment" />
    </div>

    @vite('resources/js/apartments/photo-list.js')
</x-layouts.app>
