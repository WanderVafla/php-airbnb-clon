<?php

use App\Models\Apartment;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a signed-in user opens the profile page from the menu', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSee('href="'.route('profile.edit').'"', escape: false);

    $this->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeInOrder(['Profile', 'Account information', 'Change password']);
});

test('a guest is sent to the login page', function () {
    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));
});

test('the profile shows the account of the signed-in user, without the role', function () {
    $user = User::factory()->create([
        'first_name' => 'Anna',
        'last_name' => 'Muller',
        'email' => 'anna@example.com',
        'created_at' => '2026-03-05 14:30:00',
    ]);
    User::factory()->create(['first_name' => 'Someone', 'email' => 'someone@example.com']);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSeeInOrder(['>AM<', 'Anna Muller', 'anna@example.com', 'Member since', '05.03.2026'], escape: false)
        ->assertDontSee(['Role', 'Someone', 'someone@example.com']);
});

test('the avatar shows the initials of the first and last name', function (string $firstName, string $lastName, string $initials) {
    $user = User::factory()->create(['first_name' => $firstName, 'last_name' => $lastName]);

    expect($user->initials())->toBe($initials);
})->with([
    'plain names' => ['Anna', 'Muller', 'AM'],
    'lower case' => ['anna', 'muller', 'AM'],
    'accented letters' => ['élodie', 'Ørsted', 'ÉØ'],
    'compound names' => ['Jean-Luc', 'van Damme', 'JV'],
]);

test('the profile counts only the apartments and bookings of the user, with links to them', function () {
    $user = User::factory()->create();
    Apartment::factory()->count(2)->for($user, 'owner')->create();
    Booking::factory()->count(3)->for($user)->create();
    Apartment::factory()->create();
    Booking::factory()->count(4)->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertSeeInOrder(['My apartments', '>2</a>', 'My bookings', '>3</a>'], escape: false)
        ->assertSee([
            'href="'.route('apartments.index', ['scope' => 'mine']).'"',
            'href="'.route('bookings.index').'"',
        ], escape: false);
});

test('the account form is filled with the first name, last name and email of the user', function () {
    $user = User::factory()->create([
        'first_name' => 'Anna',
        'last_name' => 'Muller',
        'email' => 'anna@example.com',
    ]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertSeeInOrder([
            'name="first_name"', 'value="Anna"',
            'name="last_name"', 'value="Muller"',
            'name="email"', 'value="anna@example.com"',
        ], escape: false)
        ->assertDontSee('name="username"', escape: false);
});
