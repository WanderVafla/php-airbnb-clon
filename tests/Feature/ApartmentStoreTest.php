<?php

use App\Models\Address;
use App\Models\Apartment;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * @return array<string, mixed>
 */
function validApartmentPayload(array $overrides = []): array
{
    return [
        'title' => 'Bright studio near the lake',
        'description' => 'Quiet studio with a lake view.',
        'rooms' => 2,
        'price_per_night' => '85.50',
        'street' => 'Rue du Lac 12',
        'postal_code' => '1000',
        'city' => 'Lausanne',
        'photos' => [
            UploadedFile::fake()->image('living-room.jpg', 800, 600),
            UploadedFile::fake()->image('bedroom.png', 800, 600),
        ],
        ...$overrides,
    ];
}

test('an owner creates an apartment with its address and photos in its own folder', function () {
    Storage::fake(Apartment::photosDisk());
    $owner = User::factory()->create();

    $response = $this->actingAs($owner)->post(route('apartments.store'), validApartmentPayload());

    $apartment = Apartment::sole();
    $response->assertRedirect(route('apartments.show', $apartment))
        ->assertSessionHas('success', 'Apartment created.');

    expect($apartment->owner_id)->toBe($owner->id)
        ->and($apartment->title)->toBe('Bright studio near the lake')
        ->and($apartment->rooms)->toBe(2)
        ->and($apartment->price_per_night)->toBe('85.50');

    $this->assertDatabaseHas('addresses', [
        'id' => $apartment->address_id,
        'street' => 'Rue du Lac 12',
        'postal_code' => '1000',
        'city' => 'Lausanne',
    ]);

    $photoPaths = $apartment->images()->pluck('path');

    expect($photoPaths)->toHaveCount(2)
        ->each->toStartWith("apartments/{$apartment->id}/");

    Storage::disk(Apartment::photosDisk())->assertExists($photoPaths->all());
});

test('a failed save deletes the photos already stored and keeps nothing in the database', function () {
    Storage::fake(Apartment::photosDisk());
    $owner = User::factory()->create();
    Image::created(function (): never {
        throw new RuntimeException('Simulated database failure.');
    });

    $this->actingAs($owner)
        ->post(route('apartments.store'), validApartmentPayload())
        ->assertInternalServerError();

    expect(Storage::disk(Apartment::photosDisk())->allFiles())->toBeEmpty();
    $this->assertDatabaseCount(Apartment::class, 0);
    $this->assertDatabaseCount(Address::class, 0);
    $this->assertDatabaseCount(Image::class, 0);
});

test('the form is refused with an error message when the photos disk is almost full', function () {
    Storage::fake(Apartment::photosDisk());
    config(['apartments.photos.min_free_space_mb' => PHP_INT_MAX]);
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->from(route('apartments.create'))
        ->post(route('apartments.store'), validApartmentPayload())
        ->assertRedirect(route('apartments.create'))
        ->assertSessionHas('error', 'Something went wrong on our side. Please try again later.')
        ->assertSessionHasInput('title', 'Bright studio near the lake');

    expect(Storage::disk(Apartment::photosDisk())->allFiles())->toBeEmpty();
    $this->assertDatabaseCount(Apartment::class, 0);
    $this->assertDatabaseCount(Address::class, 0);
});

test('an apartment cannot be created without a photo', function () {
    Storage::fake(Apartment::photosDisk());
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('apartments.store'), validApartmentPayload(['photos' => []]))
        ->assertSessionHasErrors(['photos' => 'The photos field is required.']);

    $this->assertDatabaseCount(Apartment::class, 0);
});

test('a description longer than the limit is refused', function () {
    $owner = User::factory()->create();
    $tooLong = str_repeat('a', config('apartments.description.max_length') + 1);

    $this->actingAs($owner)
        ->post(route('apartments.store'), validApartmentPayload(['description' => $tooLong]))
        ->assertSessionHasErrors(['description' => 'The description field must not be greater than 2000 characters.']);

    $this->assertDatabaseCount(Apartment::class, 0);
});

test('it rejects photos outside the upload limits', function (Closure $makePhotos, string $errorKey, string $errorMessage) {
    Storage::fake(Apartment::photosDisk());
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('apartments.store'), validApartmentPayload(['photos' => $makePhotos()]))
        ->assertSessionHasErrors([$errorKey => $errorMessage]);

    expect(Storage::disk(Apartment::photosDisk())->allFiles())->toBeEmpty();
    $this->assertDatabaseCount(Apartment::class, 0);
})->with([
    'too many photos' => [
        fn () => array_map(
            fn (int $number): UploadedFile => UploadedFile::fake()->image("room-{$number}.jpg", 800, 600),
            range(1, config('apartments.photos.max_files') + 1),
        ),
        'photos',
        'The photos field must not have more than 10 items.',
    ],
    'photo too big' => [
        fn () => [UploadedFile::fake()->image('big.jpg', 800, 600)->size(config('apartments.photos.max_size_kb') + 1)],
        'photos.0',
        'The photo #1 field must not be greater than 5120 kilobytes.',
    ],
    'photo too small' => [
        fn () => [UploadedFile::fake()->image('small.jpg', config('apartments.photos.min_width') - 1, 600)],
        'photos.0',
        'The photo #1 field has invalid image dimensions.',
    ],
]);

test('the form shows which photo is rejected and why', function () {
    Storage::fake(Apartment::photosDisk());
    $owner = User::factory()->create();
    $payload = validApartmentPayload(['photos' => [
        UploadedFile::fake()->image('living-room.jpg', 800, 600),
        UploadedFile::fake()->create('contract.pdf', 10, 'application/pdf'),
    ]]);

    $this->actingAs($owner)
        ->from(route('apartments.create'))
        ->followingRedirects()
        ->post(route('apartments.store'), $payload)
        ->assertOk()
        ->assertSee('The photo #2 field must be an image.')
        ->assertDontSee('The photo #2 field has invalid image dimensions.');

    $this->assertDatabaseCount(Apartment::class, 0);
});

test('a guest is sent to the login page', function () {
    $this->post(route('apartments.store'), validApartmentPayload())
        ->assertRedirect(route('login'));

    $this->assertDatabaseCount(Apartment::class, 0);
});
