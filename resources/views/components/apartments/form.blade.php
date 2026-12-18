{{--
    Apartment form, shared by the create page and the edit page (issue #12).
    apartment: null on the create page; on the edit page, the apartment whose data fills the fields
        (its address and images must be loaded). After a validation error, the old input wins.
        Its current photos are shown above the file field, in upload order; each one can be marked
        for deletion (deleted_photos[], the image ids).
    action: the URL the form is sent to (apartments.store or apartments.update).
    method: POST to create, PUT to edit (sent as _method).
    submitLabel: text of the submit button.
    Photos are required only on the create page. Cancel goes back to the list, or to the apartment when editing.
    Texts: lang/en/apartments.php (form); the " *" after a label marks a required field.
--}}
@props([
    'apartment' => null,
    'action',
    'method' => 'POST',
    'submitLabel',
])

@php
    $isCreating = $apartment === null;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-5 rounded-xl border border-stone-300 bg-white p-6"
    novalidate
>
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <x-form.input name="title" :value="$apartment?->title" :label="__('apartments.form.title').' *'" type="text" maxlength="150" :placeholder="__('apartments.form.title_placeholder')" required />

    <div class="flex flex-col gap-2">
        <label for="description" class="text-sm font-semibold">{{ __('apartments.form.description') }} *</label>
        <textarea
            id="description"
            name="description"
            rows="5"
            maxlength="{{ config('apartments.description.max_length') }}"
            required
            @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
            @class([
                'resize-y rounded-md border px-3 py-2.5 focus:outline-2',
                'border-stone-400 focus:border-blue-600 focus:outline-blue-600/30' => ! $errors->has('description'),
                'border-red-700 focus:outline-red-700/30' => $errors->has('description'),
            ])
        >{{ (string) old('description', $apartment?->description) }}</textarea>
        @error('description')
            <p id="description-error" class="text-sm text-red-800">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="city" :value="$apartment?->address->city" :label="__('apartments.form.city').' *'" type="text" maxlength="100" autocomplete="address-level2" required />
        <x-form.input name="postal_code" :value="$apartment?->address->postal_code" :label="__('apartments.form.postal_code').' *'" type="text" maxlength="10" autocomplete="postal-code" required />
    </div>

    <x-form.input name="street" :value="$apartment?->address->street" :label="__('apartments.form.street').' *'" type="text" maxlength="255" autocomplete="street-address" required />

    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="price_per_night" :value="$apartment?->price_per_night" :label="__('apartments.form.price_per_night').' *'" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" required />
        <x-form.input name="rooms" :value="$apartment?->rooms" :label="__('apartments.form.rooms').' *'" type="number" min="1" max="32767" step="1" inputmode="numeric" required />
    </div>

    {{--
        $photoErrors: errors of the list are under "photos", errors of one file under "photos.0", "photos.1"...
        $photoRules: from config/apartments.php, like the validation in StoreApartmentRequest.
        $acceptedPhotoTypes: extensions the file picker shows, e.g. ".jpg,.jpeg,.png,.webp".
    --}}
    @php
        $photoErrors = collect($errors->get('photos'))
            ->merge(collect($errors->get('photos.*'))->flatten())
            ->unique();
        $photoRules = config('apartments.photos');
        $acceptedPhotoTypes = collect($photoRules['mimes'])
            ->map(fn (string $extension): string => '.'.$extension)
            ->implode(',');
    @endphp

    @if (! $isCreating && $apartment->images->isNotEmpty())
        <section aria-labelledby="current-photos-title" class="flex flex-col gap-2">
            <h2 id="current-photos-title" class="text-sm font-semibold">{{ __('apartments.form.current_photos.title', ['count' => $apartment->images->count()]) }}</h2>
            <p id="current-photos-hint" class="text-[13px] text-stone-600">{{ __('apartments.form.current_photos.hint') }}</p>
            {{--
                Each photo is a label around a hidden checkbox deleted_photos[] (no JavaScript).
                The trash icon shows while the photo is hovered or focused (always on touch screens);
                a marked photo gets a red outline, is dimmed and shows "Will be deleted".
            --}}
            @php
                $deletedPhotoIds = collect(old('deleted_photos', []));
            @endphp
            <ul class="grid grid-cols-[repeat(auto-fill,minmax(120px,1fr))] gap-3">
                @foreach ($apartment->images as $image)
                    <li>
                        <label class="group relative block cursor-pointer rounded-lg outline-offset-2 has-checked:outline-3 has-checked:outline-red-700 has-focus-visible:outline-2 has-focus-visible:outline-blue-600">
                            <input
                                type="checkbox"
                                name="deleted_photos[]"
                                value="{{ $image->id }}"
                                aria-label="{{ __('apartments.form.current_photos.delete', ['number' => $loop->iteration]) }}"
                                aria-describedby="current-photos-hint"
                                @checked($deletedPhotoIds->contains($image->id))
                                class="peer sr-only"
                            >
                            <img
                                src="{{ $image->url }}"
                                alt="{{ __('apartments.show.photo_alt', ['number' => $loop->iteration, 'title' => $apartment->title]) }}"
                                loading="lazy"
                                class="h-24 w-full rounded-lg border border-stone-300 bg-stone-200 object-cover peer-checked:opacity-40"
                            >
                            <span
                                aria-hidden="true"
                                class="absolute top-1.5 right-1.5 flex size-8 items-center justify-center rounded-full bg-white/90 text-red-700 shadow-md transition-opacity peer-checked:bg-red-700 peer-checked:text-white pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 pointer-fine:peer-checked:opacity-100 pointer-fine:peer-focus-visible:opacity-100"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                            </span>
                            <span
                                aria-hidden="true"
                                class="absolute inset-x-1.5 bottom-1.5 hidden rounded bg-red-700 px-1.5 py-0.5 text-center text-xs font-semibold text-white peer-checked:block"
                            >{{ __('apartments.form.current_photos.will_be_deleted') }}</span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="flex flex-col gap-2">
        <label for="photos" class="text-sm font-semibold">{{ __('apartments.form.photos') }}{{ $isCreating ? ' *' : '' }}</label>
        <div
            @class([
                'flex flex-col gap-2.5 rounded-lg border border-dashed bg-stone-50 p-5',
                'border-stone-400' => $photoErrors->isEmpty(),
                'border-red-700' => $photoErrors->isNotEmpty(),
            ])
        >
            <input
                id="photos"
                name="photos[]"
                type="file"
                accept="{{ $acceptedPhotoTypes }}"
                multiple
                @if ($isCreating) required @endif
                aria-describedby="photos-hint{{ $photoErrors->isNotEmpty() ? ' photos-error' : '' }}"
                @if ($photoErrors->isNotEmpty()) aria-invalid="true" @endif
                class="min-h-11 text-[15px] file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-stone-400 file:bg-white file:px-3 file:py-2 hover:file:bg-stone-100"
            >
            <span id="photos-hint" class="text-[13px] text-stone-600">
                {{ __('apartments.form.photos_hint', [
                    'width' => $photoRules['min_width'],
                    'height' => $photoRules['min_height'],
                    'size' => $photoRules['max_size_kb'] / 1024,
                    'files' => $photoRules['max_files'],
                ]) }}
            </span>

            {{--
                Filled by resources/js/apartments/photo-list.js; stays hidden without JavaScript.
                A click on a file removes it from the selection; the trash icon shows while the file is
                hovered or focused (always on touch screens).
            --}}
            <div id="photos-list" class="flex flex-col gap-1.5 border-t border-stone-200 pt-3" hidden>
                <span id="photos-list-title" class="text-sm font-semibold">
                    {{ __('apartments.form.added_files.title') }} (<span data-photos-count>0</span>)
                </span>
                <span class="text-[13px] text-stone-600">{{ __('apartments.form.added_files.hint') }}</span>
                <ul aria-labelledby="photos-list-title" class="flex flex-col gap-1.5" data-photos-items></ul>
            </div>

            <template id="photos-item-template">
                <li>
                    <button
                        type="button"
                        data-photo-remove
                        data-remove-label="{{ __('apartments.form.added_files.remove') }}"
                        class="group flex w-full cursor-pointer items-center justify-between gap-3 rounded-md border border-stone-300 bg-white px-3 py-2.5 text-left text-sm hover:border-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-blue-600"
                    >
                        <span class="inline-flex min-w-0 items-center gap-3">
                            <img data-photo-preview alt="" class="h-15 w-20 flex-none rounded bg-stone-200 object-cover">
                            <span data-photo-name class="truncate"></span>
                        </span>
                        <span class="inline-flex flex-none items-center gap-3">
                            <span data-photo-size class="text-[13px] text-stone-600"></span>
                            <span
                                aria-hidden="true"
                                class="flex size-8 items-center justify-center rounded-full bg-red-700 text-white transition-opacity pointer-fine:opacity-0 pointer-fine:group-hover:opacity-100 pointer-fine:group-focus-visible:opacity-100"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
                            </span>
                        </span>
                    </button>
                </li>
            </template>
        </div>
        @if ($photoErrors->isNotEmpty())
            <ul id="photos-error" class="flex flex-col gap-1 text-sm text-red-800">
                @foreach ($photoErrors as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-3 border-t border-stone-300 pt-5">
        <button type="submit" class="min-h-12 cursor-pointer rounded-md bg-blue-600 px-6 font-semibold text-white hover:bg-blue-700">
            {{ $submitLabel }}
        </button>
        <a href="{{ $isCreating ? route('apartments.index') : route('apartments.show', $apartment) }}" class="text-[15px] text-blue-600 underline hover:text-blue-700">{{ __('apartments.form.cancel') }}</a>
    </div>
</form>
