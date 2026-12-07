<?php

use App\Models\Apartment;
use Illuminate\Contracts\Filesystem\Filesystem;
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

test('it reports a folder it cannot delete and fails', function () {
    $disk = Mockery::mock(Filesystem::class);
    $disk->shouldReceive('directories')->with('apartments')->andReturn(['apartments/999']);
    $disk->shouldReceive('allFiles')->with('apartments/999')->andReturn([]);
    $disk->shouldReceive('deleteDirectory')->with('apartments/999')->once()->andReturn(false);
    Storage::shouldReceive('disk')->with(Apartment::photosDisk())->andReturn($disk);

    $this->artisan('apartments:prune-photos')
        ->expectsOutput('Failed to delete: apartments/999')
        ->doesntExpectOutput('Deleted: apartments/999')
        ->assertFailed();
});
