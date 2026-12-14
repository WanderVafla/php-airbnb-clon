<?php

use App\Models\Address;
use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('the owner and an admin see the edit form filled with the apartment data', function (Closure $viewer) {
    $apartment = Apartment::factory()
        ->for(Address::factory()->state([
            'street' => 'Rue du Lac 12',
            'postal_code' => '1000',
            'city' => 'Lausanne',
        ]))
        ->create([
            'title' => 'Lake view flat',
            'description' => 'Quiet flat with a lake view.',
            'rooms' => 3,
            'price_per_night' => '85.50',
        ]);

    $this->actingAs($viewer($apartment))
        ->get(route('apartments.edit', $apartment))
        ->assertOk()
        ->assertSeeInOrder([
            'action="'.route('apartments.update', $apartment).'"',
            'name="_method" value="PUT"',
            'value="Lake view flat"',
            'Quiet flat with a lake view.',
            'value="Lausanne"',
            'value="1000"',
            'value="Rue du Lac 12"',
            'value="85.50"',
            'value="3"',
            'Save changes',
        ], escape: false);
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('the edit form shows the current photos in upload order', function () {
    Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create(['title' => 'Lake view flat']);
    $firstImage = Image::factory()->for($apartment)->create();
    $secondImage = Image::factory()->for($apartment)->create();

    $this->actingAs($apartment->owner)
        ->get(route('apartments.edit', $apartment))
        ->assertOk()
        ->assertSeeInOrder([
            'Current photos (2)',
            'src="'.$firstImage->url.'"', 'alt="Photo 1 of Lake view flat"',
            'src="'.$secondImage->url.'"', 'alt="Photo 2 of Lake view flat"',
            'name="photos[]"',
        ], escape: false);
});

test('each current photo can be marked for deletion, and stays marked after a validation error', function () {
    Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create();
    $markedImage = Image::factory()->for($apartment)->create();
    $keptImage = Image::factory()->for($apartment)->create();

    $response = $this->actingAs($apartment->owner)
        ->withSession(['_old_input' => ['deleted_photos' => [(string) $markedImage->id]]])
        ->get(route('apartments.edit', $apartment))
        ->assertOk()
        ->assertSeeInOrder([
            'name="deleted_photos[]"', 'value="'.$markedImage->id.'"', 'aria-label="Delete photo 1"',
            'name="deleted_photos[]"', 'value="'.$keptImage->id.'"', 'aria-label="Delete photo 2"',
        ], escape: false);

    preg_match_all('/<input[^>]*name="deleted_photos\[\]"[^>]*value="(\d+)"[^>]*\schecked[\s>]/', $response->getContent(), $checkedBoxes);
    expect($checkedBoxes[1])->toBe([(string) $markedImage->id]);
});

test('without photos, the edit form shows no current photos', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs($apartment->owner)
        ->get(route('apartments.edit', $apartment))
        ->assertOk()
        ->assertDontSee('Current photos');
});

test('another user cannot open the edit form', function () {
    $apartment = Apartment::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('apartments.edit', $apartment))
        ->assertForbidden();
});

test('a guest is sent to the login page', function () {
    $apartment = Apartment::factory()->create();

    $this->get(route('apartments.edit', $apartment))
        ->assertRedirect(route('login'));
});
