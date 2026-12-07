<?php

use App\Models\Apartment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('it deletes an old folder whose apartment does not exist', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    $disk->put('apartments/999/photo.jpg', 'image');
    $this->travel(2)->hours();

    $this->artisan('apartments:prune-photos')->assertSuccessful();

    $disk->assertMissing('apartments/999');
});

test('it keeps the folder of an apartment that exists', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    $apartment = Apartment::factory()->create();
    $disk->put("apartments/{$apartment->id}/photo.jpg", 'image');
    $this->travel(2)->hours();

    $this->artisan('apartments:prune-photos')->assertSuccessful();

    $disk->assertExists("apartments/{$apartment->id}/photo.jpg");
});

test('it keeps an orphan folder changed during the grace period', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    $disk->put('apartments/999/photo.jpg', 'image');
    $this->travel(30)->minutes();

    $this->artisan('apartments:prune-photos')->assertSuccessful();

    $disk->assertExists('apartments/999/photo.jpg');
});

test('it keeps a folder whose name is not an apartment id', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    $disk->put('apartments/defaults/placeholder.jpg', 'image');
    $this->travel(2)->hours();

    $this->artisan('apartments:prune-photos')->assertSuccessful();

    $disk->assertExists('apartments/defaults/placeholder.jpg');
});

test('the dry run lists the orphan folder without deleting it', function () {
    $disk = Storage::fake(Apartment::photosDisk());
    $disk->put('apartments/999/photo.jpg', 'image');
    $this->travel(2)->hours();

    $this->artisan('apartments:prune-photos', ['--dry-run' => true])
        ->expectsOutput('Would delete: apartments/999')
        ->assertSuccessful();

    $disk->assertExists('apartments/999/photo.jpg');
});
