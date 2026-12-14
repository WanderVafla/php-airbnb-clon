<?php

use App\FlashType;
use App\Models\Address;
use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake(Apartment::photosDisk());
});

/**
 * The fields of the edit form, with new values.
 *
 * @return array<string, mixed>
 */
function apartmentChanges(array $overrides = []): array
{
    return [
        'title' => 'Renovated studio',
        'description' => 'Now with a new kitchen.',
        'rooms' => 3,
        'price_per_night' => '120.00',
        'street' => 'Avenue de la Gare 5',
        'postal_code' => '1003',
        'city' => 'Lausanne',
        ...$overrides,
    ];
}

/**
 * Create an image of the apartment with its file on the photos disk.
 */
function storedApartmentPhoto(Apartment $apartment): Image
{
    $image = Image::factory()->for($apartment)->create([
        'path' => $apartment->photosDirectory().'/'.fake()->uuid().'.jpg',
    ]);
    Storage::disk(Apartment::photosDisk())->put($image->path, 'photo');

    return $image;
}

test('the owner and an admin save the new fields and address', function (Closure $viewer) {
    $apartment = Apartment::factory()->create();
    $owner = $apartment->owner;
    storedApartmentPhoto($apartment);

    $this->actingAs($viewer($apartment))
        ->put(route('apartments.update', $apartment), apartmentChanges())
        ->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHas(FlashType::Success->value, __('apartments.updated'));

    $apartment->refresh();
    expect($apartment)
        ->title->toBe('Renovated studio')
        ->description->toBe('Now with a new kitchen.')
        ->rooms->toBe(3)
        ->price_per_night->toBe('120.00')
        ->owner_id->toBe($owner->id);
    expect($apartment->address)
        ->street->toBe('Avenue de la Gare 5')
        ->postal_code->toBe('1003')
        ->city->toBe('Lausanne');
    $this->assertDatabaseCount(Address::class, 1);
})->with([
    'the owner' => fn (Apartment $apartment): User => $apartment->owner,
    'an admin' => fn (): User => User::factory()->admin()->create(),
]);

test('new photos are added to the current ones, in the apartment folder', function () {
    $apartment = Apartment::factory()->create();
    $currentImage = storedApartmentPhoto($apartment);

    $this->actingAs($apartment->owner)
        ->put(route('apartments.update', $apartment), apartmentChanges([
            'photos' => [UploadedFile::fake()->image('terrace.jpg', 800, 600)],
        ]))
        ->assertRedirect(route('apartments.show', $apartment));

    $this->assertModelExists($currentImage);
    $newImage = $apartment->images()->whereKeyNot($currentImage->id)->sole();
    expect($newImage->path)->toStartWith($apartment->photosDirectory().'/');
    Storage::disk(Apartment::photosDisk())->assertExists($newImage->path);
});

test('the photos marked for deletion are deleted with their files, the others stay', function () {
    $apartment = Apartment::factory()->create();
    $deletedImage = storedApartmentPhoto($apartment);
    $keptImage = storedApartmentPhoto($apartment);

    $this->actingAs($apartment->owner)
        ->put(route('apartments.update', $apartment), apartmentChanges(['deleted_photos' => [$deletedImage->id]]))
        ->assertRedirect(route('apartments.show', $apartment));

    $this->assertModelMissing($deletedImage);
    Storage::disk(Apartment::photosDisk())->assertMissing($deletedImage->path);
    $this->assertModelExists($keptImage);
    Storage::disk(Apartment::photosDisk())->assertExists($keptImage->path);
});

test('a photo of another apartment cannot be deleted', function () {
    $apartment = Apartment::factory()->create();
    storedApartmentPhoto($apartment);
    $otherImage = storedApartmentPhoto(Apartment::factory()->create());

    $this->actingAs($apartment->owner)
        ->put(route('apartments.update', $apartment), apartmentChanges(['deleted_photos' => [$otherImage->id]]))
        ->assertSessionHasErrors('deleted_photos.0');

    $this->assertModelExists($otherImage);
    Storage::disk(Apartment::photosDisk())->assertExists($otherImage->path);
});

test('the apartment must keep at least one photo', function () {
    $apartment = Apartment::factory()->create(['title' => 'Old title']);
    $image = storedApartmentPhoto($apartment);

    $this->actingAs($apartment->owner)
        ->put(route('apartments.update', $apartment), apartmentChanges(['deleted_photos' => [$image->id]]))
        ->assertSessionHasErrors(['photos' => __('apartments.validation.photos_min')]);

    $this->assertModelExists($image);
    expect($apartment->refresh()->title)->toBe('Old title');
});

test('the apartment cannot have more photos than the maximum', function () {
    config(['apartments.photos.max_files' => 2]);
    $apartment = Apartment::factory()->create();
    storedApartmentPhoto($apartment);
    storedApartmentPhoto($apartment);

    $this->actingAs($apartment->owner)
        ->put(route('apartments.update', $apartment), apartmentChanges([
            'photos' => [UploadedFile::fake()->image('terrace.jpg', 800, 600)],
        ]))
        ->assertSessionHasErrors(['photos' => __('apartments.validation.photos_max', ['max' => 2])]);

    expect($apartment->images()->count())->toBe(2);
});

test('a failed save deletes the new photos and keeps the apartment as it was', function () {
    $apartment = Apartment::factory()->create(['title' => 'Old title']);
    $deletedImage = storedApartmentPhoto($apartment);
    storedApartmentPhoto($apartment);
    Image::created(function (): never {
        throw new RuntimeException('Simulated database failure.');
    });

    $this->actingAs($apartment->owner)
        ->put(route('apartments.update', $apartment), apartmentChanges([
            'deleted_photos' => [$deletedImage->id],
            'photos' => [UploadedFile::fake()->image('terrace.jpg', 800, 600)],
        ]))
        ->assertInternalServerError();

    expect($apartment->refresh()->title)->toBe('Old title');
    $this->assertModelExists($deletedImage);
    Storage::disk(Apartment::photosDisk())->assertExists($deletedImage->path);
    expect(Storage::disk(Apartment::photosDisk())->allFiles())->toHaveCount(2);
});

test('an invalid field sends the user back to the edit form with the error', function () {
    $apartment = Apartment::factory()->create(['title' => 'Old title']);
    storedApartmentPhoto($apartment);

    $this->actingAs($apartment->owner)
        ->from(route('apartments.edit', $apartment))
        ->put(route('apartments.update', $apartment), apartmentChanges(['title' => '']))
        ->assertRedirect(route('apartments.edit', $apartment))
        ->assertSessionHasErrors('title');

    expect($apartment->refresh()->title)->toBe('Old title');
});

test('another user cannot save the apartment, even with invalid data', function (array $changes) {
    $apartment = Apartment::factory()->create(['title' => 'Old title']);
    storedApartmentPhoto($apartment);

    $this->actingAs(User::factory()->create())
        ->put(route('apartments.update', $apartment), apartmentChanges($changes))
        ->assertForbidden();

    expect($apartment->refresh()->title)->toBe('Old title');
})->with([
    'valid data' => [[]],
    'invalid data' => [['title' => '']],
]);

test('a guest is sent to the login page', function () {
    $apartment = Apartment::factory()->create(['title' => 'Old title']);

    $this->put(route('apartments.update', $apartment), apartmentChanges())
        ->assertRedirect(route('login'));

    expect($apartment->refresh()->title)->toBe('Old title');
});
