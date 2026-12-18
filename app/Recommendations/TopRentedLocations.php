<?php

namespace App\Recommendations;

use App\BookingStatus;
use App\Models\Apartment;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds the most rented cities for the home page, with apartment suggestions in each.
 *
 * The booking statuses that count as a rental come from config/recommendations.php (home.booking_statuses).
 * By default only confirmed bookings count: a pending booking is a request the owner has not accepted,
 * and a cancelled one is no rental. A city is compared without case and outer spaces,
 * so "Lausanne" and "lausanne " are one city.
 * The work is done by the database in three queries, whatever the number of bookings.
 */
class TopRentedLocations
{
    /**
     * The city of an address, normalised so spellings that differ only by case or outer spaces are grouped.
     */
    private const string CITY_KEY = 'lower(trim(addresses.city))';

    /**
     * Get the most rented cities, the most rented first; on a tie, by city name.
     * Each city has its most booked apartments (counted bookings, then the oldest id).
     * The limits come from config/recommendations.php (home.locations, home.apartments_per_location).
     * A city appears only with at least one counted booking, so the result can be empty or shorter.
     *
     * @return Collection<int, RentedLocation>
     */
    public function get(): Collection
    {
        $statuses = $this->countedStatuses();
        $cities = $this->rankedCities($statuses);

        if ($cities->isEmpty()) {
            return collect();
        }

        $suggestions = $this->suggestionPositions($cities->pluck('city_key')->all(), $statuses);

        $apartments = Apartment::query()
            ->with(['address', 'coverImage'])
            ->withBookedToday()
            ->findMany($suggestions->pluck('id'))
            ->keyBy('id');

        return $cities->map(fn (object $city): RentedLocation => new RentedLocation(
            city: $city->city,
            bookingsCount: (int) $city->bookings_count,
            apartments: $suggestions
                ->where('city_key', $city->city_key)
                ->sortBy('position')
                ->map(fn (object $suggestion): Apartment => $apartments[$suggestion->id])
                ->values(),
        ));
    }

    /**
     * Get the booking statuses that count as a rental, from the config, as database values.
     * The config holds BookingStatus cases: the closure type throws a TypeError for anything else
     * (a plain string such as "confirmd"), instead of silently matching no booking.
     *
     * @return list<string>
     */
    private function countedStatuses(): array
    {
        return collect(config('recommendations.home.booking_statuses'))
            ->map(fn (BookingStatus $status): string => $status->value)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Count the bookings with these statuses per city and keep the top ones.
     *
     * @param  list<string>  $statuses
     * @return Collection<int, object{city_key: string, city: string, bookings_count: int}>
     */
    private function rankedCities(array $statuses): Collection
    {
        return DB::table('bookings')
            ->join('apartments', 'apartments.id', '=', 'bookings.apartment_id')
            ->join('addresses', 'addresses.id', '=', 'apartments.address_id')
            ->whereIn('bookings.status', $statuses)
            ->selectRaw(self::CITY_KEY.' as city_key')
            ->selectRaw('min(trim(addresses.city)) as city')
            ->selectRaw('count(*) as bookings_count')
            ->groupByRaw(self::CITY_KEY)
            ->orderByDesc('bookings_count')
            ->orderBy('city')
            ->limit(config('recommendations.home.locations'))
            ->get();
    }

    /**
     * Pick the suggested apartments of these cities: number the apartments of each city
     * (row_number per city, the most counted bookings first, then the oldest id) and keep the first ones.
     * The LEFT JOIN keeps apartments without a counted booking, so they can fill a city with few bookings.
     *
     * @param  list<string>  $cityKeys
     * @param  list<string>  $statuses
     * @return Collection<int, object{id: int, city_key: string, position: int}>
     */
    private function suggestionPositions(array $cityKeys, array $statuses): Collection
    {
        $numberedApartments = DB::table('apartments')
            ->join('addresses', 'addresses.id', '=', 'apartments.address_id')
            ->leftJoin('bookings', fn (JoinClause $join) => $join
                ->on('bookings.apartment_id', '=', 'apartments.id')
                ->whereIn('bookings.status', $statuses))
            ->whereIn(DB::raw(self::CITY_KEY), $cityKeys)
            ->groupBy('apartments.id', 'addresses.city')
            ->select('apartments.id')
            ->selectRaw(self::CITY_KEY.' as city_key')
            ->selectRaw('row_number() over (partition by '.self::CITY_KEY.' order by count(bookings.id) desc, apartments.id) as position');

        return DB::query()
            ->fromSub($numberedApartments, 'numbered_apartments')
            ->where('position', '<=', config('recommendations.home.apartments_per_location'))
            ->get();
    }
}
