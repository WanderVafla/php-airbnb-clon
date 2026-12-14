<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown by Booking::cancel() when the booking cannot be cancelled; the message says why.
 */
class BookingNotCancellable extends Exception
{
    /**
     * The booking is already cancelled.
     */
    public static function alreadyCancelled(): self
    {
        return new self(__('bookings.errors.already_cancelled'));
    }

    /**
     * The booking is confirmed: only a pending booking can be cancelled.
     */
    public static function confirmed(): self
    {
        return new self(__('bookings.errors.confirmed'));
    }

    /**
     * The stay is over (the departure day is today or before): there is nothing left to cancel.
     */
    public static function over(): self
    {
        return new self(__('bookings.errors.over'));
    }
}
