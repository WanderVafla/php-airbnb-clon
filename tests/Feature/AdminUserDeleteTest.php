<?php

use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Create a user who is not an admin, named Anna Meyer.
 */
function deletableUser(): User
{
    return User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Meyer']);
}

test('"Delete" opens the confirmation dialog of that user and keeps the page', function () {
    config(['admin.users.per_page' => 1]);
    $admin = User::factory()->admin()->create(['last_name' => 'Abel']);
    $user = deletableUser();

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['page' => 2]))
        ->assertSee('href="'.e(route('admin.users.index', ['page' => 2, 'delete' => $user->id])).'"', escape: false)
        ->assertDontSee('role="dialog"', escape: false);
});

test('the dialog says what goes, needs the box ticked, and has a link to cancel', function () {
    $user = deletableUser();
    Apartment::factory()->count(2)->for($user, 'owner')->create();
    Booking::factory()->for($user)->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.index', ['delete' => $user->id]))
        ->assertOk()
        ->assertSeeInOrder([
            'role="dialog"',
            'action="'.route('admin.users.destroy', $user).'"',
            'name="_method" value="DELETE"',
            'name="page" value="1"',
            'Delete Anna Meyer?',
            'This also deletes their 2 apartments, with every booking in them, and their 1 bookings.',
            'name="confirm"',
            'href="'.route('admin.users.index', ['page' => 1]).'"',
            'Cancel',
            'Delete user</button>',
        ], escape: false);
});

test('no dialog shows for a user who cannot be deleted here', function (Closure $delete) {
    $this->actingAs($admin = User::factory()->admin()->create())
        ->get(route('admin.users.index', ['delete' => $delete($admin)]))
        ->assertOk()
        ->assertDontSee('role="dialog"', escape: false);
})->with([
    'myself' => fn (User $admin) => $admin->id,
    'a user who does not exist' => fn () => 999_999,
    'not a number' => fn () => 'abc',
    'an empty value' => fn () => '',
]);

test('confirming deletes the user with their apartments and says so', function (Closure $makeUser) {
    $user = $makeUser();
    $apartment = Apartment::factory()->for($user, 'owner')->create();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.users.index', ['delete' => $user->id]))
        ->followingRedirects()
        ->delete(route('admin.users.destroy', $user), ['confirm' => '1'])
        ->assertOk()
        ->assertSee('Anna Meyer is deleted.')
        ->assertDontSee('role="dialog"', escape: false);

    $this->assertModelMissing($user);
    $this->assertModelMissing($apartment);
})->with([
    'a user' => fn () => deletableUser(),
    'another admin' => fn () => User::factory()->admin()->create(['first_name' => 'Anna', 'last_name' => 'Meyer']),
]);

test('after deleting, the admin comes back to the same page of the list', function () {
    $user = deletableUser();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.users.destroy', $user), ['confirm' => '1', 'page' => 3])
        ->assertRedirect(route('admin.users.index', ['page' => 3]));
});

test('without the box ticked, the admin goes back to the dialog with an error and nothing is deleted', function (array $input) {
    $user = deletableUser();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.users.index', ['delete' => $user->id]))
        ->followingRedirects()
        ->delete(route('admin.users.destroy', $user), $input)
        ->assertOk()
        ->assertSee(['role="dialog"', 'Tick the box to confirm.'], escape: false);

    $this->assertModelExists($user);
})->with([
    'no box' => [[]],
    'an empty box' => [['confirm' => '']],
    'a refused value' => [['confirm' => '0']],
]);

test('an admin cannot delete their own account, even with a direct request', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->followingRedirects()
        ->delete(route('admin.users.destroy', $admin), ['confirm' => '1'])
        ->assertOk()
        ->assertSee("You can't delete your own account.");

    $this->assertModelExists($admin);
});

test('only an admin can delete a user', function (Closure $actingAs, string $expected) {
    $user = deletableUser();
    $actingAs($this);

    $response = $this->delete(route('admin.users.destroy', $user), ['confirm' => '1']);

    $expected === 'forbidden'
        ? $response->assertForbidden()
        : $response->assertRedirect(route('login'));

    $this->assertModelExists($user);
})->with([
    'a user who is not an admin' => [fn ($test) => $test->actingAs(User::factory()->create()), 'forbidden'],
    'a guest' => [fn () => null, 'login'],
]);
