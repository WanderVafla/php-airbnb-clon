<?php

namespace App;

/**
 * The sort orders of the apartments list, sent as the "sort" query parameter.
 */
enum ApartmentSort: string
{
    case PriceAsc = 'price_asc';
    case PriceDesc = 'price_desc';
    case RoomsAsc = 'rooms_asc';
    case RoomsDesc = 'rooms_desc';

    /**
     * Get the apartments column to sort on.
     */
    public function column(): string
    {
        return match ($this) {
            self::PriceAsc, self::PriceDesc => 'price_per_night',
            self::RoomsAsc, self::RoomsDesc => 'rooms',
        };
    }

    /**
     * Get the SQL direction of the sort: "asc" or "desc".
     */
    public function direction(): string
    {
        return match ($this) {
            self::PriceAsc, self::RoomsAsc => 'asc',
            self::PriceDesc, self::RoomsDesc => 'desc',
        };
    }

    /**
     * Get the text shown in the "Sort by" list.
     */
    public function label(): string
    {
        return match ($this) {
            self::PriceAsc => 'Price: low to high',
            self::PriceDesc => 'Price: high to low',
            self::RoomsAsc => 'Rooms: fewest first',
            self::RoomsDesc => 'Rooms: most first',
        };
    }
}
