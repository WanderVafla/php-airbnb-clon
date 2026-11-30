<?php

use App\BookingStatus;
use App\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createEnumType('user_role', UserRole::cases());
        $this->createEnumType('booking_status', BookingStatus::cases());

        Schema::create('addresses', function (Blueprint $table) {
            $table->increments('id')->generatedAs()->always();
            $table->string('street');
            $table->string('postal_code', 10);
            $table->string('city', 100);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->rawColumn('role', 'user_role')->default(UserRole::User->value);
            $table->timestampTz('created_at')->useCurrent()->change();
            $table->timestampTz('updated_at')->useCurrent()->change();
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->integer('user_id')->nullable()->change();
        });

        $this->convertUsersIdToIdentity();

        Schema::create('apartments', function (Blueprint $table) {
            $table->increments('id')->generatedAs()->always();
            $table->integer('owner_id');
            $table->foreign('owner_id')->references('id')->on('users');
            $table->integer('address_id');
            $table->foreign('address_id')->references('id')->on('addresses');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->smallInteger('rooms');
            $table->decimal('price_per_night', 10, 2);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
        });

        Schema::create('images', function (Blueprint $table) {
            $table->increments('id')->generatedAs()->always();
            $table->integer('apartment_id');
            $table->foreign('apartment_id')->references('id')->on('apartments')->cascadeOnDelete();
            $table->string('path');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->increments('id')->generatedAs()->always();
            $table->integer('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->integer('apartment_id');
            $table->foreign('apartment_id')->references('id')->on('apartments');
            $table->rawColumn('status', 'booking_status')->default(BookingStatus::Pending->value);
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_price', 10, 2);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
        });

        DB::statement('ALTER TABLE apartments ADD CONSTRAINT apartments_rooms_check CHECK (rooms > 0)');
        DB::statement('ALTER TABLE apartments ADD CONSTRAINT apartments_price_check CHECK (price_per_night >= 0)');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_total_price_check CHECK (total_price >= 0)');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_dates_check CHECK (end_date > start_date)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('images');
        Schema::dropIfExists('apartments');

        $this->revertUsersIdToBigserial();

        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name', 'role']);
            $table->timestamp('created_at')->nullable()->change();
            $table->timestamp('updated_at')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->default('');
        });

        Schema::dropIfExists('addresses');

        DB::statement('DROP TYPE IF EXISTS booking_status');
        DB::statement('DROP TYPE IF EXISTS user_role');
    }

    /**
     * Create a native PostgreSQL ENUM type from the values of a PHP backed enum.
     * A leftover type is dropped first, because migrate:fresh drops tables but not types;
     * without CASCADE this fails instead of destroying a type that a column still uses.
     *
     * @param  list<BackedEnum>  $cases
     */
    private function createEnumType(string $typeName, array $cases): void
    {
        $values = implode(', ', array_map(fn (BackedEnum $case): string => "'{$case->value}'", $cases));

        DB::statement("DROP TYPE IF EXISTS {$typeName}");
        DB::statement("CREATE TYPE {$typeName} AS ENUM ({$values})");
    }

    /**
     * Turn Laravel's BIGSERIAL users.id into INT GENERATED ALWAYS AS IDENTITY.
     * The identity continues after the highest existing id.
     */
    private function convertUsersIdToIdentity(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN id DROP DEFAULT');
        DB::statement('DROP SEQUENCE IF EXISTS users_id_seq');
        DB::statement('ALTER TABLE users ALTER COLUMN id TYPE integer');
        DB::statement('ALTER TABLE users ALTER COLUMN id ADD GENERATED ALWAYS AS IDENTITY');
        DB::statement("SELECT setval(pg_get_serial_sequence('users', 'id'), coalesce(max(id), 0) + 1, false) FROM users");
    }

    /**
     * Restore users.id to Laravel's original BIGSERIAL.
     */
    private function revertUsersIdToBigserial(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN id DROP IDENTITY');
        DB::statement('ALTER TABLE users ALTER COLUMN id TYPE bigint');
        DB::statement('CREATE SEQUENCE users_id_seq OWNED BY users.id');
        DB::statement("ALTER TABLE users ALTER COLUMN id SET DEFAULT nextval('users_id_seq')");
        DB::statement("SELECT setval('users_id_seq', coalesce(max(id), 0) + 1, false) FROM users");
    }
};
