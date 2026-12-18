<?php

namespace App\Recommendations;

use App\Models\Apartment;
use Illuminate\Support\Collection;

/**
 * One city of the home page ranking (TopRentedLocations): its name, how many counted bookings
 * its apartments have, and the apartments suggested in it.
 */
readonly class RentedLocation
{
    /**
     * @param  Collection<int, Apartment>  $apartments  the suggestions, the most booked first
     */
    public function __construct(
        public string $city,
        public int $bookingsCount,
        public Collection $apartments,
    ) {
    }
}
