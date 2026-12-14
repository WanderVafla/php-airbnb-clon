<?php

namespace App\Models;

use App\BookingStatus;
use App\Exceptions\BookingNotCancellable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * total_price is computed by a database trigger (price_per_night * nights),
 * so it is not fillable; call refresh() after saving to read it.
 */
#[Fillable(['user_id', 'apartment_id', 'status', 'start_date', 'end_date'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Get the user who made the booking.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the booked apartment.
     *
     * @return BelongsTo<Apartment, $this>
     */
    public function apartment(): BelongsTo
    {
        return $this->belongsTo(Apartment::class);
    }

    /**
     * The current status of the booking (pending, confirmed or cancelled).
     */
    public function currentStatus(): BookingStatus
    {
        return $this->status;
    }

    /**
     * Whether the user can see this booking in the list of booked dates.
     * The author always sees their own booking; anyone else (or a guest) only sees confirmed ones.
     */
    public function isVisibleTo(?User $user): bool
    {
        return $this->user_id === $user?->id || $this->currentStatus() === BookingStatus::Confirmed;
    }

    /**
     * Cancel the booking: its status becomes "cancelled", the row stays in the database,
     * and the dates are free again (upcoming() and overlapping() ignore cancelled bookings).
     *
     * @throws BookingNotCancellable when the booking is already cancelled or confirmed: only a booking
     *                               the owner has not accepted yet can be cancelled, whatever its dates.
     */
    public function cancel(): void
    {
        match ($this->currentStatus()) {
            BookingStatus::Cancelled => throw BookingNotCancellable::alreadyCancelled(),
            BookingStatus::Confirmed => throw BookingNotCancellable::confirmed(),
            BookingStatus::Pending => null,
        };

        $this->update(['status' => BookingStatus::Cancelled]);
    }

    /**
     * Keep the confirmed bookings that cover today: a booking the owner has not accepted yet does not count.
     * end_date is the departure day, so a booking that ends today no longer counts.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function coveringToday(Builder $query): void
    {
        $query->where('status', BookingStatus::Confirmed)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>', today());
    }

    /**
     * Keep the bookings that are not cancelled and not over yet (end_date after today),
     * the first arrival first. The booking in progress today is included.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->whereNot('status', BookingStatus::Cancelled)
            ->whereDate('end_date', '>', today())
            ->orderBy('start_date');
    }

    /**
     * Keep the bookings the user may see (same rule as isVisibleTo): their own bookings and the
     * confirmed bookings of everyone. The pending bookings of other users stay hidden.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $user): void
    {
        $query->where(fn (Builder $visibleQuery) => $visibleQuery
            ->where('status', BookingStatus::Confirmed)
            ->when($user, fn (Builder $ownQuery) => $ownQuery->orWhere('user_id', $user->id)));
    }

    /**
     * Keep the bookings that are not cancelled and share at least one night with the stay.
     * end_date is the departure day, so a stay may start on the day another one ends.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $startDate, CarbonInterface $endDate): void
    {
        $query->whereNot('status', BookingStatus::Cancelled)
            ->whereDate('start_date', '<', $endDate)
            ->whereDate('end_date', '>', $startDate);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => BookingStatus::class,
            'total_price' => 'decimal:2',
        ];
    }
}
