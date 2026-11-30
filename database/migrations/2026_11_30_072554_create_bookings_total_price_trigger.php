<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Makes PostgreSQL compute bookings.total_price as
 * apartments.price_per_night * (end_date - start_date), in the same
 * transaction as the INSERT or UPDATE that touches the booking.
 */
return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION bookings_set_total_price() RETURNS trigger AS $$
            BEGIN
                SELECT price_per_night * (NEW.end_date - NEW.start_date)
                INTO NEW.total_price
                FROM apartments
                WHERE id = NEW.apartment_id;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER bookings_set_total_price
            BEFORE INSERT OR UPDATE OF apartment_id, start_date, end_date, total_price ON bookings
            FOR EACH ROW EXECUTE FUNCTION bookings_set_total_price();
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS bookings_set_total_price ON bookings;
            DROP FUNCTION IF EXISTS bookings_set_total_price();
            SQL);
    }
};
