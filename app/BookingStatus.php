<?php

namespace App;

/**
 * The lifecycle states of a booking, stored in bookings.status.
 */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
}
