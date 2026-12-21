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
     * Get the text of the status pill (lang/en/bookings.php, list_status).
     */
    public function label(): string
    {
        return __(match ($this) {
            self::Current => 'bookings.list_status.current',
            self::Confirmed => 'bookings.list_status.confirmed',
            self::Pending => 'bookings.list_status.pending',
            self::Past => 'bookings.list_status.past',
            self::NotConfirmed => 'bookings.list_status.not_confirmed',
            self::Cancelled => 'bookings.list_status.cancelled',
        });
    }

    /**
     * Whether the row is greyed out: past, not confirmed and cancelled bookings are no longer active.
     */
    public function isGreyed(): bool
    {
        return in_array($this, [self::Past, self::NotConfirmed, self::Cancelled], true);
    }
}
