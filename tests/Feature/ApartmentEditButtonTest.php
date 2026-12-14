<?php

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the owner and an admin see the edit link', function (Closure $viewer) {
    $apartment = Apartment::factory()->create();

    $this->actingAs($viewer($apartment))
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('href="'.route('apartments.edit', $apartment).'"', escape: false)
        ->assertSee('Edit apartment');
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('another user does not see the edit link', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertDontSee('Edit apartment');
});

test('a guest does not see the edit link', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertDontSee('Edit apartment');
});
