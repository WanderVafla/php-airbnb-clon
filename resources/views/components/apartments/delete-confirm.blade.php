{{--
    The delete confirmation dialog of an apartment (GitHub #11), shown over the details page.
    $apartment: the apartment to delete. The page shows it with ?show=delete ($isConfirmingDelete in
    ApartmentController::show, owner or admin only). The form sends DELETE to ApartmentController::destroy,
    which needs the "confirm" checkbox; "Keep apartment" goes back to the page without the query, which closes it.
    Texts: lang/en/apartments.php (delete_dialog).
--}}
@props(['apartment'])

<div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-stone-900/50 p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="delete-apartment-title" class="w-full max-w-130 rounded-xl border border-stone-300 bg-white p-8 text-stone-900">
        <form method="POST" action="{{ route('apartments.destroy', $apartment) }}" class="flex flex-col gap-5">
            @csrf
            @method('DELETE')
            <div class="flex size-12 items-center justify-center rounded-full bg-red-50">
                <svg aria-hidden="true" class="size-6 text-red-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"></path><path d="M12 17h.01"></path><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg>
            </div>
            <h2 id="delete-apartment-title" class="text-2xl font-bold wrap-break-word">{{ __('apartments.delete_dialog.title', ['title' => $apartment->title]) }}</h2>
            <p class="leading-relaxed text-stone-700">{{ __('apartments.delete_dialog.text') }}</p>
            <div class="flex flex-col gap-1.5">
                <label class="flex min-h-11 items-start gap-2.5 text-[15px]">
                    <input type="checkbox" name="confirm" value="1" required autofocus class="mt-1">
                    {{ __('apartments.delete_dialog.confirm') }}
                </label>
                @error('confirm')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap justify-end gap-3">
                <a
                    href="{{ route('apartments.show', $apartment) }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-stone-900 px-4.5 font-medium text-stone-900 hover:bg-stone-100"
                >{{ __('apartments.delete_dialog.cancel') }}</a>
                <button type="submit" class="min-h-11 cursor-pointer rounded-md bg-red-700 px-4.5 font-semibold text-white hover:bg-red-800">
                    {{ __('apartments.delete_dialog.submit') }}
                </button>
            </div>
        </form>
    </div>
</div>
