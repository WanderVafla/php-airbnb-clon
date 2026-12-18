<?php

namespace App\Recommendations;

use App\BookingStatus;
use App\Models\Apartment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Finds the most rented cities for the home page, with apartment suggestions in each.
 *
 * The booking statuses that count as a rental come from config/recommendations.php (home.booking_statuses).
 * By default only confirmed bookings count: a pending booking is a request the owner has not accepted,
 * and a cancelled one is no rental. The period comes from the same config (home.booking_period_days):
 * only bookings that start in it count; by default every booking counts, whatever its date.
 * A city is compared without case and outer spaces,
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
        $countedSince = $this->countedSince();
        $cities = $this->rankedCities($statuses, $countedSince);

        if ($cities->isEmpty()) {
            return collect();
        }

        $suggestions = $this->suggestionPositions($cities->pluck('city_key')->all(), $statuses, $countedSince);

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
     * Get the first arrival day that counts, from the config (home.booking_period_days):
     * today minus that number of days, or null when every booking counts.
     * A value that is neither null nor a whole number of at least 1 (0, -5, "30", "thirty") is logged
     * as an error and every booking counts, so the home page keeps working until the config is fixed.
     */
    private function countedSince(): ?CarbonImmutable
    {
        $days = config('recommendations.home.booking_period_days');

        if ($days === null) {
            return null;
        }

        if (! is_int($days) || $days < 1) {
            Log::error(
                'recommendations.home.booking_period_days must be null or a whole number of at least 1; every booking is counted instead.',
                ['value' => $days],
            );

            return null;
        }

        return today()->toImmutable()->subDays($days);
    }

    /**
     * Count the bookings with these statuses, starting on or after $countedSince, per city and keep the top ones.
     *
     * @param  list<string>  $statuses
     * @param  CarbonImmutable|null  $countedSince  the first arrival day that counts; null: every booking
     * @return Collection<int, object{city_key: string, city: string, bookings_count: int}>
     */
    private function rankedCities(array $statuses, ?CarbonImmutable $countedSince): Collection
    {
        return DB::table('bookings')
            ->join('apartments', 'apartments.id', '=', 'bookings.apartment_id')
            ->join('addresses', 'addresses.id', '=', 'apartments.address_id')
            ->whereIn('bookings.status', $statuses)
            ->when($countedSince, fn (Builder $query) => $query->whereDate('bookings.start_date', '>=', $countedSince))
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
     * A counted booking has one of the statuses and starts on or after $countedSince (any date when null).
     * The LEFT JOIN keeps apartments without a counted booking, so they can fill a city with few bookings.
     *
     * @param  list<string>  $cityKeys
     * @param  list<string>  $statuses
     * @param  CarbonImmutable|null  $countedSince  the first arrival day that counts; null: every booking
     * @return Collection<int, object{id: int, city_key: string, position: int}>
     */
    private function suggestionPositions(array $cityKeys, array $statuses, ?CarbonImmutable $countedSince): Collection
    {
        $numberedApartments = DB::table('apartments')
            ->join('addresses', 'addresses.id', '=', 'apartments.address_id')
            ->leftJoin('bookings', fn (JoinClause $join) => $join
                ->on('bookings.apartment_id', '=', 'apartments.id')
                ->whereIn('bookings.status', $statuses)
                ->when($countedSince, fn (JoinClause $join) => $join->whereDate('bookings.start_date', '>=', $countedSince)))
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
