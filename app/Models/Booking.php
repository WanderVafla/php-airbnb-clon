<?php

namespace App\Models;

use App\BookingListStatus;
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
     * The status shown on the My bookings page, checked in this order:
     * - Cancelled: the booking is cancelled;
     * - Past or Not confirmed: the stay is over (isOver); Not confirmed when the owner never accepted it;
     * - Current: the stay has started (start_date today or before) and is not over;
     * - otherwise the stay has not started: Pending or Confirmed, the answer of the owner.
     */
    public function listStatus(): BookingListStatus
    {
        return match (true) {
            $this->currentStatus() === BookingStatus::Cancelled => BookingListStatus::Cancelled,
            $this->isOver() => $this->currentStatus() === BookingStatus::Pending
                ? BookingListStatus::NotConfirmed
                : BookingListStatus::Past,
            $this->start_date->lessThanOrEqualTo(today()) => BookingListStatus::Current,
            $this->currentStatus() === BookingStatus::Confirmed => BookingListStatus::Confirmed,
            default => BookingListStatus::Pending,
        };
    }

    /**
     * Whether cancel() accepts the booking: a booking the owner has not accepted yet (pending)
     * whose stay is not over.
     */
    public function isCancellable(): bool
    {
        return $this->currentStatus() === BookingStatus::Pending && ! $this->isOver();
    }

    /**
     * Whether the stay is over: the departure day (end_date) is today or before.
     */
    public function isOver(): bool
    {
        return $this->end_date->lessThanOrEqualTo(today());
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
     * @throws BookingNotCancellable when the booking is already cancelled, is confirmed, or its stay is over:
     *                               only a pending booking that is not over can be cancelled (isCancellable).
     */
    public function cancel(): void
    {
        match ($this->currentStatus()) {
            BookingStatus::Cancelled => throw BookingNotCancellable::alreadyCancelled(),
            BookingStatus::Confirmed => throw BookingNotCancellable::confirmed(),
            BookingStatus::Pending => null,
        };
        if ($this->isOver()) {
            throw BookingNotCancellable::over();
        }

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
     * Sort the bookings in the order of the My bookings page, the groups of listStatus():
     * current, then future confirmed, then future pending, then past, then not confirmed, then cancelled.
     * Inside a group: the current and future stays by arrival (the next one first),
     * the past and cancelled ones by arrival from the latest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedForList(Builder $query): void
    {
        $today = today()->toDateString();
        $cancelled = BookingStatus::Cancelled->value;

        $query->orderByRaw(
            'case when status = ? then 6 when end_date <= ? then (case when status = ? then 5 else 4 end)
                when start_date <= ? then 1 when status = ? then 2 else 3 end',
            [$cancelled, $today, BookingStatus::Pending->value, $today, BookingStatus::Confirmed->value],
        )
            ->orderByRaw('case when status = ? or end_date <= ? then null else start_date end asc nulls last', [$cancelled, $today])
            ->orderByDesc('start_date');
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
