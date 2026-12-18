{{--
    Manage users (issue #15), admins only (Admin\UserController::index).
    $users: one page of all the users, the signed-in admin too (marked "You"),
    admins first, then by last name and first name (User::orderedForAdminList).
    Actions: "Make admin" on users who are not admins, "Delete" on everyone but the signed-in admin.
    "Make admin" opens ?promote={id}: $userToPromote then shows the confirmation dialog (<x-admin.promote-confirm>).
    "Delete" opens ?delete={id}: $userToDelete then shows the delete confirmation dialog (<x-admin.delete-confirm>).
    Texts: lang/en/admin.php.
--}}
<x-layouts.app :title="__('admin.users.title')">
    <div class="mx-auto flex w-full max-w-300 grow flex-col gap-6 px-4 pt-10 pb-16 sm:px-6">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h1 class="text-3xl font-bold">{{ __('admin.users.title') }}</h1>
            <span class="text-sm text-stone-600">{{ __('admin.users.count', ['count' => $users->total()]) }}</span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-stone-300 bg-white">
            <table class="w-full min-w-190 border-collapse text-[15px]">
                <thead>
                    <tr class="bg-stone-100 text-left text-[13px] text-stone-600">
                        <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('admin.users.columns.name') }}</th>
                        <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('admin.users.columns.email') }}</th>
                        <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('admin.users.columns.role') }}</th>
                        <th scope="col" class="px-4 py-3.5 font-semibold">{{ __('admin.users.columns.joined') }}</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-semibold">{{ __('admin.users.columns.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr class="border-t border-stone-300">
                            <td class="px-4 py-3.5">
                                <span class="font-semibold">{{ $user->first_name }} {{ $user->last_name }}</span>
                                @if ($user->is(auth()->user()))
                                    <span class="ml-2 text-[13px] text-stone-600">{{ __('admin.users.you') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-stone-600">{{ $user->email }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'rounded-full border border-stone-900 px-2.5 py-1 text-[13px]',
                                    'bg-stone-900 text-white' => $user->isAdmin(),
                                    'bg-white text-stone-900' => ! $user->isAdmin(),
                                ])>{{ __('admin.users.roles.'.$user->role->value) }}</span>
                            </td>
                            <td class="px-4 py-3.5 text-stone-600">{{ $user->created_at->format('d.m.Y') }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @unless ($user->isAdmin())
                                        <a
                                            href="{{ request()->fullUrlWithQuery(['promote' => $user->id]) }}"
                                            class="inline-flex min-h-11 items-center rounded-md border border-stone-900 bg-white px-3.5 text-sm font-medium hover:bg-stone-100"
                                        >{{ __('admin.users.make_admin') }}</a>
                                    @endunless
                                    @unless ($user->is(auth()->user()))
                                        <a
                                            href="{{ request()->fullUrlWithQuery(['delete' => $user->id]) }}"
                                            class="inline-flex min-h-11 items-center rounded-md border border-red-700 bg-white px-3.5 text-sm font-medium text-red-700 hover:bg-red-50"
                                        >{{ __('admin.users.delete') }}</a>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <span class="text-sm text-stone-600">{{ __('admin.users.showing', ['first' => $users->firstItem(), 'last' => $users->lastItem(), 'total' => $users->total()]) }}</span>
            {{ $users->links('pagination.numbers') }}
        </div>
    </div>

    @if ($userToPromote)
        <x-admin.promote-confirm :user="$userToPromote" :page="$users->currentPage()" />
    @endif

    @if ($userToDelete)
        <x-admin.delete-confirm :user="$userToDelete" :page="$users->currentPage()" />
    @endif
</x-layouts.app>
