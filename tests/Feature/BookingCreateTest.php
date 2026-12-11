<?php

use App\Models\Apartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the owner does not see the Book button of their apartment', function () {
    $owner = User::factory()->create();
    $apartment = Apartment::factory()->for($owner, 'owner')->create();

    $this->actingAs($owner)
        ->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('This is your apartment, so you cannot book it.')
        ->assertDontSee('Check-in');
});
