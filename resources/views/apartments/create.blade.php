{{-- Create page of an apartment. Texts: lang/en/apartments.php (create, form). --}}
<x-layouts.app :title="__('apartments.create.title')">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 pt-10 pb-16 sm:px-6">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-3xl font-bold">{{ __('apartments.create.title') }}</h1>
            <p class="text-stone-600">{{ __('apartments.create.text') }}</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-700 bg-red-50 px-4 py-3.5 text-[15px] text-red-800">
                {{ __('apartments.form.errors') }}
            </div>
        @endif

        <x-apartments.form :action="route('apartments.store')" :submit-label="__('apartments.create.submit')" />
    </div>

    @vite('resources/js/apartments/photo-list.js')
</x-layouts.app>
