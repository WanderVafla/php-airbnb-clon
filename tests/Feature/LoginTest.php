<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a user can log in with email and password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
});

test('a wrong password shows an error and keeps the user a guest', function () {
    $user = User::factory()->create();

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a logged-in user can log out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

test('the home page header shows member links and a logout button to a logged-in user', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('My bookings')
        ->assertSee('Profile')
        ->assertSee('action="'.route('logout').'"', escape: false)
        ->assertDontSee('>Admin</a>', escape: false)
        ->assertDontSee('>Log in</a>', escape: false);
});

test('the header shows the admin link only to an admin', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('home'))
        ->assertSee('>Admin</a>', escape: false);
});

test('the home page header shows login and register links to a guest', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('>Log in</a>', escape: false)
        ->assertSee('>Register</a>', escape: false)
        ->assertDontSee('My bookings')
        ->assertDontSee('action="'.route('logout').'"', escape: false);
});
