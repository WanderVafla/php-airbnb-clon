<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('every foreign key column has an index', function (string $table, string $column) {
    expect(Schema::hasIndex($table, [$column]))->toBeTrue("{$table}.{$column} has no index");
})->with([
    'the owner of an apartment' => ['apartments', 'owner_id'],
    'the address of an apartment' => ['apartments', 'address_id'],
    'the apartment of an image' => ['images', 'apartment_id'],
    'the apartment of a booking' => ['bookings', 'apartment_id'],
    'the user of a booking' => ['bookings', 'user_id'],
]);
