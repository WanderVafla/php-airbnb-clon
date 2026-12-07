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

        <form
            method="POST"
            action="{{ route('apartments.store') }}"
            enctype="multipart/form-data"
            class="flex flex-col gap-5 rounded-xl border border-stone-300 bg-white p-6"
            novalidate
        >
            @csrf

            <x-form.input name="title" label="Title *" type="text" maxlength="150" placeholder="e.g. Bright studio near the lake" required />

            <div class="flex flex-col gap-2">
                <label for="description" class="text-sm font-semibold">Description *</label>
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
                >{{ (string) old('description') }}</textarea>
                @error('description')
                    <p id="description-error" class="text-sm text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="city" label="City *" type="text" maxlength="100" autocomplete="address-level2" required />
                <x-form.input name="postal_code" label="Postal code *" type="text" maxlength="10" autocomplete="postal-code" required />
            </div>

            <x-form.input name="street" label="Street *" type="text" maxlength="255" autocomplete="street-address" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="price_per_night" label="Price per night *" type="number" min="0" max="99999999.99" step="0.01" inputmode="decimal" required />
                <x-form.input name="rooms" label="Number of rooms *" type="number" min="1" max="32767" step="1" inputmode="numeric" required />
            </div>

            {{--
                $photoErrors: errors of the list are under "photos", errors of one file under "photos.0", "photos.1"...
                $photoRules: from config/apartments.php, like the validation in ApartmentController::store.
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

            <div class="flex flex-col gap-2">
                <label for="photos" class="text-sm font-semibold">Photos *</label>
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
                        required
                        aria-describedby="photos-hint{{ $photoErrors->isNotEmpty() ? ' photos-error' : '' }}"
                        @if ($photoErrors->isNotEmpty()) aria-invalid="true" @endif
                        class="min-h-11 text-[15px] file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-stone-400 file:bg-white file:px-3 file:py-2 hover:file:bg-stone-100"
                    >
                    <span id="photos-hint" class="text-[13px] text-stone-600">
                        You can select several files at once (Ctrl or Shift + click).
                        JPG, PNG or WebP, at least {{ $photoRules['min_width'] }}×{{ $photoRules['min_height'] }} px,
                        max {{ $photoRules['max_size_kb'] / 1024 }} MB each, up to {{ $photoRules['max_files'] }} files.
                    </span>

                    {{-- Filled by resources/js/apartments/photo-list.js; stays hidden without JavaScript. --}}
                    <div id="photos-list" class="flex flex-col gap-1.5 border-t border-stone-200 pt-3" hidden>
                        <span id="photos-list-title" class="text-sm font-semibold">
                            Added files (<span data-photos-count>0</span>)
                        </span>
                        <ul aria-labelledby="photos-list-title" class="flex flex-col gap-1.5" data-photos-items></ul>
                    </div>

                    <template id="photos-item-template">
                        <li class="flex items-center justify-between gap-3 rounded-md border border-stone-300 bg-white px-3 py-2.5 text-sm">
                            <span class="inline-flex min-w-0 items-center gap-3">
                                <img data-photo-preview alt="" class="h-15 w-20 flex-none rounded bg-stone-200 object-cover">
                                <span data-photo-name class="truncate"></span>
                            </span>
                            <span data-photo-size class="flex-none text-[13px] text-stone-600"></span>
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
                    Create apartment
                </button>
                <a href="{{ route('apartments.index') }}" class="text-[15px] text-blue-600 underline hover:text-blue-700">Cancel</a>
            </div>
        </form>
    </div>

    @vite('resources/js/apartments/photo-list.js')
</x-layouts.app>
