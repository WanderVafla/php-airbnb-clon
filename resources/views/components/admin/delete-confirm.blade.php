{{--
    The delete confirmation dialog of a user (issue #15), shown over the Manage users page with ?delete={id}
    (checked in Admin\UserController::index). Built like the apartment delete dialog, without JS.
    $user: the user to delete, with apartments_count and bookings_count. $page: the page of the list,
    sent back so the admin returns to it.
    The form sends DELETE to Admin\UserController::destroy, which needs the "confirm" checkbox;
    "Cancel" goes back to the list without the query, which closes it.
    Texts: lang/en/admin.php.
--}}
@props(['user', 'page'])

<div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-stone-900/50 p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="delete-user-title" class="w-full max-w-130 rounded-xl border border-stone-300 bg-white p-8 text-stone-900">
        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="flex flex-col gap-5">
            @csrf
            @method('DELETE')
            <input type="hidden" name="page" value="{{ $page }}">
            <div class="flex size-12 items-center justify-center rounded-full bg-red-50">
                <svg aria-hidden="true" class="size-6 text-red-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"></path><path d="M12 17h.01"></path><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path></svg>
            </div>
            <h2 id="delete-user-title" class="text-2xl font-bold wrap-anywhere">
                {{ __('admin.users.delete_dialog.title', ['name' => $user->first_name.' '.$user->last_name]) }}
            </h2>
            <p class="leading-relaxed text-stone-700">
                {{ __('admin.users.delete_dialog.text', ['apartments' => $user->apartments_count, 'bookings' => $user->bookings_count]) }}
            </p>
            <div class="flex flex-col gap-1.5">
                <label class="flex min-h-11 items-start gap-2.5 text-[15px]">
                    <input type="checkbox" name="confirm" value="1" required autofocus class="mt-1">
                    {{ __('admin.users.delete_dialog.confirm') }}
                </label>
                @error('confirm')
                    <p class="text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex flex-wrap justify-end gap-3">
                <a
                    href="{{ route('admin.users.index', ['page' => $page]) }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-stone-900 px-4.5 font-medium text-stone-900 hover:bg-stone-100"
                >{{ __('admin.users.delete_dialog.cancel') }}</a>
                <button type="submit" class="min-h-11 cursor-pointer rounded-md bg-red-700 px-4.5 font-semibold text-white hover:bg-red-800">{{ __('admin.users.delete_dialog.submit') }}</button>
            </div>
        </form>
    </div>
</div>
