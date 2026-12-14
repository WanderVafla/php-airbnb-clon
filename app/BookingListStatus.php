<?php

namespace App;

/**
 * The status of a booking on the My bookings page (Booking::listStatus): the stored status,
 * plus Current and Past, computed from the dates.
 * The cases are in the order of the list (Booking::orderedForList).
 */
enum BookingListStatus
{
    case Current;
    case Confirmed;
    case Pending;
    case Past;
    case NotConfirmed;
    case Cancelled;

    /**
     * Get the text of the status pill.
     */
    public function label(): string
    {
        return match ($this) {
            self::Current => 'Current',
            self::Confirmed => 'Confirmed',
            self::Pending => 'Pending',
            self::Past => 'Past',
            self::NotConfirmed => 'Not confirmed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Whether the row is greyed out: past, not confirmed and cancelled bookings are no longer active.
     */
    public function isGreyed(): bool
    {
        return in_array($this, [self::Past, self::NotConfirmed, self::Cancelled], true);
    }
}
