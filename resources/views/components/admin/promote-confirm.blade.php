{{--
    The "Make admin" confirmation dialog (issue #15), shown over the Manage users page with ?promote={id}
    (checked in Admin\UserController::index). Built like the apartment delete dialog, without JS.
    $user: the user to promote. $page: the page of the list, sent back so the admin returns to it.
    The form sends PATCH to Admin\UserController::promote; "Cancel" goes back to the list without the query.
    Texts: lang/en/admin.php.
--}}
@props(['user', 'page'])

<div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-stone-900/50 p-4">
    <div role="dialog" aria-modal="true" aria-labelledby="promote-user-title" class="w-full max-w-130 rounded-xl border border-stone-300 bg-white p-8 text-stone-900">
        <form method="POST" action="{{ route('admin.users.promote', $user) }}" class="flex flex-col gap-5">
            @csrf
            @method('PATCH')
            <input type="hidden" name="page" value="{{ $page }}">
            <h2 id="promote-user-title" class="text-2xl font-bold wrap-anywhere">
                {{ __('admin.users.promote_dialog.title', ['name' => $user->first_name.' '.$user->last_name]) }}
            </h2>
            <p class="leading-relaxed text-stone-700">{{ __('admin.users.promote_dialog.text') }}</p>
            <div class="flex flex-wrap justify-end gap-3">
                <a
                    href="{{ route('admin.users.index', ['page' => $page]) }}"
                    class="inline-flex min-h-11 items-center rounded-md border border-stone-900 px-4.5 font-medium text-stone-900 hover:bg-stone-100"
                >{{ __('admin.users.promote_dialog.cancel') }}</a>
                <button type="submit" autofocus class="min-h-11 cursor-pointer rounded-md bg-stone-900 px-4.5 font-semibold text-white hover:bg-stone-700">{{ __('admin.users.make_admin') }}</button>
            </div>
        </form>
    </div>
</div>
