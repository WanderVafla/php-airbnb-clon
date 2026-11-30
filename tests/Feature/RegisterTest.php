<?php

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('the register page shows the registration form', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Create an account')
        ->assertSee('name="first_name"', escape: false)
        ->assertSee('name="last_name"', escape: false)
        ->assertSee('name="email"', escape: false)
        ->assertSee('name="password"', escape: false)
        ->assertSee('name="password_confirmation"', escape: false);
});

test('a guest can register and is logged in', function () {
    $this->post(route('register.store'), [
        'first_name' => 'Anna',
        'last_name' => 'Muller',
        'email' => 'anna@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ])->assertRedirect('/');

    $user = User::firstWhere('email', 'anna@example.com');

    expect($user)->not->toBeNull()
        ->and($user->first_name)->toBe('Anna')
        ->and($user->last_name)->toBe('Muller')
        ->and($user->role)->toBe(UserRole::User)
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

test('registration rejects an email that is already taken', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->from(route('register'))
        ->post(route('register.store'), [
            'first_name' => 'Anna',
            'last_name' => 'Muller',
            'email' => 'taken@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('registration requires a confirmed password of at least 8 characters', function (string $password, string $confirmation) {
    $this->post(route('register.store'), [
        'first_name' => 'Anna',
        'last_name' => 'Muller',
        'email' => 'anna@example.com',
        'password' => $password,
        'password_confirmation' => $confirmation,
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
})->with([
    'too short' => ['short', 'short'],
    'not confirmed' => ['secret-password', 'other-password'],
]);

test('the register form marks a field with an error', function () {
    $this->withViewErrors(['email' => 'The email has already been taken.'])
        ->view('auth.register')
        ->assertSee('The email has already been taken.')
        ->assertSee('aria-invalid="true"', escape: false);
});
