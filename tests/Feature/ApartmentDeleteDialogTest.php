<?php

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the owner and an admin see the confirmation dialog with ?show=delete', function (Closure $viewer) {
    $apartment = Apartment::factory()->create(['title' => 'Lake view flat']);

    $this->actingAs($viewer($apartment))
        ->get(route('apartments.show', [$apartment, 'show' => 'delete']))
        ->assertOk()
        ->assertSeeInOrder([
            'role="dialog"',
            'action="'.route('apartments.destroy', $apartment).'"',
            'name="_method" value="DELETE"',
            'Delete “Lake view flat”?',
            'name="confirm"',
            'href="'.route('apartments.show', $apartment).'"',
            'Keep apartment',
        ], escape: false);
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('another user cannot open the confirmation dialog', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.show', [$apartment, 'show' => 'delete']))
        ->assertForbidden();
});

test('a guest cannot open the confirmation dialog', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', [$apartment, 'show' => 'delete']))
        ->assertForbidden();
});
