<?php

use App\Models\Apartment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Placeholder for issue #7: update these tests when the real details page is built.

test('a guest sees the placeholder page of an apartment', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.show', $apartment))
        ->assertOk()
        ->assertSee('Demo');
});

test('an unknown apartment returns 404', function () {
    $this->get(route('apartments.show', 999))
        ->assertNotFound();
});
