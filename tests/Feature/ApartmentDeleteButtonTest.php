<?php

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the owner and an admin see the delete link, which opens the confirmation dialog', function (Closure $viewer) {
    $apartment = Apartment::factory()->create();

    $this->actingAs($viewer($apartment))
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('href="'.e(route('apartments.show', [$apartment, 'show' => 'delete'])).'"', escape: false)
        ->assertSee('Delete apartment')
        ->assertDontSee('role="dialog"', escape: false);
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('another user does not see the delete link', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertDontSee('Delete apartment');
});

test('a guest does not see the delete link', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertDontSee('Delete apartment');
});
