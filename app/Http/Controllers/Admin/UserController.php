<?php

namespace App\Http\Controllers\Admin;

use App\FlashType;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Show the Manage users page (issue #15): all the users, the signed-in admin too, one page at a time,
     * in the order of User::orderedForAdminList (admins first, then by last name and first name).
     * ?promote={id} opens the "Make admin" confirmation dialog of that user, only when that user
     * exists and is not an admin yet. ?delete={id} opens the delete confirmation dialog, only when that
     * user exists and is not the signed-in admin. Any other value shows the page without a dialog.
     * Only admins reach it: the route is guarded by the `admin` gate (AppServiceProvider),
     * anyone else gets a 403 page and a guest goes to login.
     */
    public function index(Request $request): View
    {
        $users = User::query()
            ->orderedForAdminList()
            ->paginate(config('admin.users.per_page'));

        $userToPromote = $this->userFromQuery($request, 'promote');
        $userToDelete = $this->userFromQuery($request, 'delete');

        return view('admin.users.index', [
            'users' => $users,
            'userToPromote' => $userToPromote?->isAdmin() ? null : $userToPromote,
            'userToDelete' => $userToDelete?->is($request->user())
                ? null
                : $userToDelete?->loadCount(['apartments', 'bookings']),
        ]);
    }

    /**
     * Make the user an admin (issue #15), after the admin confirmed it in the dialog.
     * A user who is already an admin stays as they are, with an error message.
     * The admin comes back to the page of the list they were on (the form's "page").
     */
    public function promote(Request $request, User $user): RedirectResponse
    {
        $redirect = $this->backToList($request);
        $name = $user->first_name.' '.$user->last_name;

        if ($user->isAdmin()) {
            return $redirect->with(FlashType::Error->value, __('admin.users.errors.already_admin', ['name' => $name]));
        }

        $user->role = UserRole::Admin;
        $user->save();

        return $redirect->with(FlashType::Success->value, __('admin.users.promoted', ['name' => $name]));
    }

    /**
     * Delete the user with their bookings and their apartments (User::deleteWithApartments, issue #15),
     * after the admin confirmed it in the dialog. The box of the dialog must be ticked; without it, the admin
     * goes back to the dialog with an error. An admin cannot delete their own account.
     * The admin comes back to the page of the list they were on (the form's "page").
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $request->validate(
            ['confirm' => ['accepted']],
            ['confirm.accepted' => __('admin.users.delete_dialog.confirm_required')],
        );

        if ($user->is($request->user())) {
            return $this->backToList($request)->with(FlashType::Error->value, __('admin.users.errors.delete_self'));
        }

        $name = $user->first_name.' '.$user->last_name;
        $user->deleteWithApartments();

        return $this->backToList($request)->with(FlashType::Success->value, __('admin.users.deleted', ['name' => $name]));
    }

    /**
     * Find the user whose id is in the query key (?promote= or ?delete=), or null when it is not an id
     * or no user has it.
     */
    private function userFromQuery(Request $request, string $key): ?User
    {
        $id = (string) $request->query($key);

        return ctype_digit($id) ? User::query()->find($id) : null;
    }

    /**
     * Redirect to the page of the list the admin was on (the form's "page", at least 1).
     */
    private function backToList(Request $request): RedirectResponse
    {
        return redirect()->route('admin.users.index', ['page' => max(1, $request->integer('page', 1))]);
    }
}
