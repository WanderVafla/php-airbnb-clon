<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/*
 * The error tests follow the redirect and check the page, not assertSessionHasErrors(): with JSON sessions
 * (config/session.php), that assertion restarts the session and the next request loses the error bag.
 * The page check also proves the bag: each field only reads the bag of its form (updateProfileInformation
 * or updatePassword), and the two current password fields have different ids.
 */

/**
 * Create the user who edits their profile: Anna Muller, with the password "old-password".
 */
function profileOwner(): User
{
    return User::factory()->create([
        'first_name' => 'Anna',
        'last_name' => 'Muller',
        'email' => 'anna@example.com',
        'password' => 'old-password',
    ]);
}

/**
 * Get valid input for the account form, with these fields changed.
 *
 * @param  array<string, string|null>  $changes
 * @return array<string, string|null>
 */
function accountInput(array $changes = []): array
{
    return [
        'first_name' => 'Annie',
        'last_name' => 'Meier',
        'email' => 'annie@example.com',
        'current_password' => 'old-password',
        ...$changes,
    ];
}

/**
 * Get valid input for the password form, with these fields changed.
 *
 * @param  array<string, string|null>  $changes
 * @return array<string, string|null>
 */
function passwordInput(array $changes = []): array
{
    return [
        'current_password' => 'old-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
        ...$changes,
    ];
}

test('the account form saves the first name, last name and email with the current password', function () {
    $user = profileOwner();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('user-profile-information.update'), accountInput(['email' => 'Annie@Example.COM']))
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    expect($user->fresh())
        ->first_name->toBe('Annie')
        ->last_name->toBe('Meier')
        ->email->toBe('annie@example.com');

    $this->get(route('profile.edit'))
        ->assertSee('Your profile is updated.')
        ->assertSee('role="status"', escape: false);
});

test('the account form refuses wrong input and shows the error under the field', function (array $changes, string $field, string $message) {
    $user = profileOwner();
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->followingRedirects()
        ->put(route('user-profile-information.update'), accountInput($changes));

    expect($user->fresh())
        ->first_name->toBe('Anna')
        ->last_name->toBe('Muller')
        ->email->toBe('anna@example.com');

    $response->assertOk()
        ->assertSee('id="'.$field.'-error"', escape: false)
        ->assertSee($message)
        ->assertDontSee('value="old-password"', escape: false);
})->with([
    'empty first name' => [['first_name' => ''], 'first_name', 'The first name field is required.'],
    'last name too long' => [['last_name' => str_repeat('a', 101)], 'last_name', 'The last name field must not be greater than 100 characters.'],
    'not an email' => [['email' => 'not-an-email'], 'email', 'The email field must be a valid email address.'],
    'email of another user' => [['email' => 'taken@example.com'], 'email', 'The email has already been taken.'],
    'missing email' => [['email' => null], 'email', 'The email field is required.'],
    'wrong current password' => [['current_password' => 'wrong-password'], 'current_password', 'The provided password does not match your current password.'],
    'empty current password' => [['current_password' => ''], 'current_password', 'The current password field is required.'],
]);

test('the account form keeps the typed names after an error', function () {
    $this->actingAs(profileOwner())
        ->from(route('profile.edit'))
        ->put(route('user-profile-information.update'), accountInput(['current_password' => 'wrong-password']));

    $this->get(route('profile.edit'))
        ->assertSee(['value="Annie"', 'value="Meier"', 'value="annie@example.com"'], escape: false);
});

test('the password form saves the new password with the current password', function () {
    $user = profileOwner();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('user-password.update'), passwordInput())
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasNoErrors();

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();

    $this->get(route('profile.edit'))
        ->assertSee('Your password is changed.');
});

test('the password form refuses wrong input and keeps the old password', function (array $changes, string $field, string $inputId, string $message) {
    $user = profileOwner();

    $response = $this->actingAs($user)
        ->from(route('profile.edit'))
        ->followingRedirects()
        ->put(route('user-password.update'), passwordInput($changes));

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();

    $response->assertOk()
        ->assertSee('id="'.$inputId.'-error"', escape: false)
        ->assertSee($message);
})->with([
    'wrong current password' => [['current_password' => 'wrong-password'], 'current_password', 'password_current_password', 'The provided password does not match your current password.'],
    'empty current password' => [['current_password' => ''], 'current_password', 'password_current_password', 'The current password field is required.'],
    'new password of 7 characters' => [['password' => 'short12', 'password_confirmation' => 'short12'], 'password', 'password', 'The password field must be at least 8 characters.'],
    'confirmation that differs' => [['password_confirmation' => 'other-password'], 'password', 'password', 'The password field confirmation does not match.'],
    'empty new password' => [['password' => '', 'password_confirmation' => ''], 'password', 'password', 'The password field is required.'],
]);

test('a guest cannot update a profile or a password', function (string $routeName) {
    $this->put(route($routeName), [])
        ->assertRedirect(route('login'));
})->with([
    'account' => ['user-profile-information.update'],
    'password' => ['user-password.update'],
]);

test('the profile forms send PUT to the Fortify routes, each with its own current password field', function () {
    $this->actingAs(profileOwner())
        ->get(route('profile.edit'))
        ->assertSeeInOrder([
            'action="'.route('user-profile-information.update').'"',
            'name="_method" value="PUT"',
            'data-original="Anna"',
            'data-original="Muller"',
            'data-original="anna@example.com"',
            'id="current_password"',
            'action="'.route('user-password.update').'"',
            'name="_method" value="PUT"',
            'id="password_current_password"',
        ], escape: false);
});
