<?php

namespace App\Models;

use App\ApartmentSort;
use App\BookingStatus;
use Database\Factories\ApartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['owner_id', 'address_id', 'title', 'description', 'rooms', 'price_per_night'])]
class Apartment extends Model
{
    /** @use HasFactory<ApartmentFactory> */
    use HasFactory;

    /**
     * The largest value of apartments.id, a PostgreSQL "integer" (increments()).
     */
    public const int MAX_ID = 2147483647;

    /**
     * Find the apartment of a route parameter such as {apartment}.
     * A value that is not an id the column can hold ("abc", 99999999999) finds nothing,
     * so the route returns 404 instead of a database error.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        $isPossibleId = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_ID],
        ]) !== false;

        if ($field === null && ! $isPossibleId) {
            return null;
        }

        return parent::resolveRouteBinding($value, $field);
    }

    /**
     * Get the storage disk that holds the apartment photos (config/apartments.php).
     */
    public static function photosDisk(): string
    {
        return config('apartments.photos.disk');
    }

    /**
     * Get the folder on the photos disk that holds the photos of this apartment.
     */
    public function photosDirectory(): string
    {
        return config('apartments.photos.directory').'/'.$this->id;
    }

    /**
     * Delete the apartment with its bookings, its images (cascade), its address and its photo folder.
     * It checks nothing: the caller decides who may delete it and whether upcoming bookings block it.
     * The records go in one transaction. The photo folder goes after the outermost transaction is
     * committed (at once when there is none), so a failed delete keeps the photos. If the folder
     * cannot be deleted, apartments:prune-photos removes it later.
     */
    public function deleteWithPhotos(): void
    {
        DB::transaction(function (): void {
            $this->bookings()->delete();
            $this->delete();
            Address::whereKey($this->address_id)->delete();
        });

        DB::afterCommit(fn () => Storage::disk(self::photosDisk())->deleteDirectory($this->photosDirectory()));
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
     * Check whether the user owns the apartment. An owner cannot book their own apartment.
     */
    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->owner()->is($user);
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
     * Get the cover image of the apartment: the first photo uploaded.
     *
     * @return HasOne<Image, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(Image::class)->oldestOfMany();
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
     * Get the bookings that are not cancelled and not over yet, the first arrival first
     * (see Booking::upcoming). They are the booked dates shown to the users.
     *
     * @return HasMany<Booking, $this>
     */
    public function upcomingBookings(): HasMany
    {
        return $this->hasMany(Booking::class)->upcoming();
    }

    /**
     * Get the booking that covers today, if any (see Booking::coveringToday).
     * If several do, the one that ends last is taken.
     *
     * @return HasOne<Booking, $this>
     */
    public function currentBooking(): HasOne
    {
        return $this->hasOne(Booking::class)->ofMany(
            ['end_date' => 'max'],
            fn (Builder $bookingQuery) => $bookingQuery->coveringToday(),
        );
    }

    /**
     * Keep the apartments whose city contains the text, ignoring case.
     * "%" and "_" in the text are matched as plain characters, not as LIKE wildcards.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCity(Builder $query, string $city): void
    {
        $pattern = '%'.addcslashes($city, '%_\\').'%';

        $query->whereHas('address', fn (Builder $addressQuery) => $addressQuery->whereLike('city', $pattern));
    }

    /**
     * Keep the apartments the user owns.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ownedBy(Builder $query, User $user): void
    {
        $query->whereBelongsTo($user, 'owner');
    }

    /**
     * Keep the apartments the user has booked; cancelled bookings do not count.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bookedBy(Builder $query, User $user): void
    {
        $query->whereHas('bookings', fn (Builder $bookingQuery) => $bookingQuery
            ->whereBelongsTo($user)
            ->whereNot('status', BookingStatus::Cancelled));
    }

    /**
     * Add an is_booked_today attribute: true when a booking that is not cancelled covers today.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withBookedToday(Builder $query): void
    {
        $query->withExists(['bookings as is_booked_today' => fn (Builder $bookingQuery) => $bookingQuery->coveringToday()]);
    }

    /**
     * Order the apartments by the chosen sort, then by id so pages stay stable.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sortedBy(Builder $query, ApartmentSort $sort): void
    {
        $query->orderBy($sort->column(), $sort->direction())->orderBy('id');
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
