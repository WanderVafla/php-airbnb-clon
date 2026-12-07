<?php

namespace App\Models;

use Database\Factories\ApartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['owner_id', 'address_id', 'title', 'description', 'rooms', 'price_per_night'])]
class Apartment extends Model
{
    /** @use HasFactory<ApartmentFactory> */
    use HasFactory;

    /**
     * Folder on the public disk that holds one sub-folder of photos per apartment.
     */
    public const string PHOTOS_DIRECTORY = 'apartments';

    /**
     * Get the folder on the public disk that holds the photos of this apartment.
     */
    public function photosDirectory(): string
    {
        return self::PHOTOS_DIRECTORY.'/'.$this->id;
    }

    /**
     * Get the user who owns the apartment.
     *
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get the address of the apartment.
     *
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Get the images of the apartment.
     *
     * @return HasMany<Image, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    /**
     * Get the bookings of the apartment.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rooms' => 'integer',
            'price_per_night' => 'decimal:2',
        ];
    }
}
