{{--
    Edit page of an apartment (issue #12): the create form, filled with the apartment's data.
    Only the owner or an admin can open it (ApartmentPolicy::update, checked in ApartmentController::edit).
    Texts: lang/en/apartments.php (edit, form).
--}}
<x-layouts.app :title="__('apartments.edit.page_title', ['title' => Str::limit($apartment->title, 60)])">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 pt-10 pb-16 sm:px-6">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-3xl font-bold">{{ __('apartments.edit.title') }}</h1>
            <p class="wrap-break-word text-stone-600">{{ __('apartments.edit.text', ['title' => $apartment->title]) }}</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-700 bg-red-50 px-4 py-3.5 text-[15px] text-red-800">
                {{ __('apartments.form.errors') }}
            </div>
        @endif

        <x-apartments.form
            :apartment="$apartment"
            :action="route('apartments.update', $apartment)"
            method="PUT"
            :submit-label="__('apartments.edit.submit')"
        />
    </div>

    @vite('resources/js/apartments/photo-list.js')
</x-layouts.app>
