<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an index on every foreign key column. PostgreSQL does not index a foreign key by itself,
 * so without these the relations (an apartment's bookings and images, a user's apartments and
 * bookings…) and the delete checks of the parent rows read the whole child table.
 */
return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('apartments', function (Blueprint $table) {
            $table->index('owner_id');
            $table->index('address_id');
        });

        Schema::table('images', function (Blueprint $table) {
            $table->index('apartment_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->index('apartment_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['apartment_id']);
            $table->dropIndex(['user_id']);
        });

        Schema::table('images', function (Blueprint $table) {
            $table->dropIndex(['apartment_id']);
        });

        Schema::table('apartments', function (Blueprint $table) {
            $table->dropIndex(['owner_id']);
            $table->dropIndex(['address_id']);
        });
    }
};
