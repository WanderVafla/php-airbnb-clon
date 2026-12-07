<?php

use App\Console\Commands\PruneApartmentPhotos;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('db:rows {table} {--limit=20}', function (string $table): int {
    if (! Schema::hasTable($table)) {
        $this->error("Table [{$table}] does not exist.");

        return self::FAILURE;
    }

    $query = DB::table($table)->limit((int) $this->option('limit'));

    if (Schema::hasColumn($table, 'id')) {
        $query->orderByDesc('id');
    }

    $rows = $query->get();

    if ($rows->isEmpty()) {
        $this->info("Table [{$table}] is empty.");

        return self::SUCCESS;
    }

    $this->table(
        array_keys((array) $rows->first()),
        $rows->map(fn (object $row): array => array_map(
            fn (mixed $value): string => Str::limit((string) $value, 40),
            (array) $row,
        )),
    );

    return self::SUCCESS;
})->purpose('Show the latest rows of a database table');

Schedule::command(PruneApartmentPhotos::class)->monthly();
