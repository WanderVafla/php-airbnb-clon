<?php

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Create a user who is not an admin, named Anna Meyer.
 */
function promotableUser(): User
{
    return User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Meyer']);
}

test('"Make admin" opens the confirmation dialog of that user and keeps the page', function () {
    config(['admin.users.per_page' => 1]);
    $admin = User::factory()->admin()->create(['last_name' => 'Abel']);
    $user = promotableUser();

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['page' => 2]))
        ->assertSee('href="'.e(route('admin.users.index', ['page' => 2, 'promote' => $user->id])).'"', escape: false)
        ->assertDontSee('role="dialog"', escape: false);
});

test('the dialog asks to confirm, with a form to promote and a link to cancel', function () {
    $user = promotableUser();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.index', ['promote' => $user->id]))
        ->assertOk()
        ->assertSeeInOrder([
            'role="dialog"',
            'action="'.route('admin.users.promote', $user).'"',
            'name="_method" value="PATCH"',
            'Make Anna Meyer an admin?',
            'href="'.route('admin.users.index', ['page' => 1]).'"',
            'Cancel',
            'Make admin</button>',
        ], escape: false);
});

test('no dialog shows for a user who cannot be promoted', function (Closure $promote) {
    $this->actingAs($admin = User::factory()->admin()->create())
        ->get(route('admin.users.index', ['promote' => $promote($admin)]))
        ->assertOk()
        ->assertDontSee('role="dialog"', escape: false);
})->with([
    'myself' => fn (User $admin) => $admin->id,
    'another admin' => fn () => User::factory()->admin()->create()->id,
    'a user who does not exist' => fn () => 999_999,
    'not a number' => fn () => 'abc',
    'an empty value' => fn () => '',
]);

test('confirming makes the user an admin and says so', function () {
    $user = promotableUser();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('admin.users.index', ['promote' => $user->id]))
        ->followingRedirects()
        ->patch(route('admin.users.promote', $user))
        ->assertOk()
        ->assertSee('Anna Meyer is now an admin.')
        ->assertDontSee('role="dialog"', escape: false);

    expect($user->fresh()->role)->toBe(UserRole::Admin);
});

test('after promoting, the admin comes back to the same page of the list', function () {
    $user = promotableUser();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.users.promote', $user), ['page' => 3])
        ->assertRedirect(route('admin.users.index', ['page' => 3]));
});

test('promoting a user who is already an admin changes nothing and says so', function () {
    $otherAdmin = User::factory()->admin()->create(['first_name' => 'Paul', 'last_name' => 'Baker']);

    $this->actingAs(User::factory()->admin()->create())
        ->followingRedirects()
        ->patch(route('admin.users.promote', $otherAdmin))
        ->assertOk()
        ->assertSee('Paul Baker is already an admin.');

    expect($otherAdmin->fresh()->role)->toBe(UserRole::Admin);
});

test('only an admin can promote', function (Closure $actingAs, string $expected) {
    $user = promotableUser();
    $actingAs($this);

    $response = $this->patch(route('admin.users.promote', $user));

    $expected === 'forbidden'
        ? $response->assertForbidden()
        : $response->assertRedirect(route('login'));

    expect($user->fresh()->role)->toBe(UserRole::User);
})->with([
    'a user who is not an admin' => [fn ($test) => $test->actingAs(User::factory()->create()), 'forbidden'],
    'a guest' => [fn () => null, 'login'],
]);
