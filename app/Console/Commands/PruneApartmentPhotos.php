<?php

namespace App\Console\Commands;

use App\Models\Apartment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

#[Signature('apartments:prune-photos {--dry-run : List the orphan folders without deleting them}')]
#[Description('Delete photo folders of apartments that do not exist in the database')]
class PruneApartmentPhotos extends Command
{
    /**
     * Minutes a folder must stay untouched before it can be deleted.
     * A request that is still creating its apartment has not committed yet,
     * so its folder looks like an orphan to this command.
     */
    private const int GRACE_PERIOD_MINUTES = 60;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $disk = Storage::disk('public');
        $orphanDirectories = collect($disk->directories(Apartment::PHOTOS_DIRECTORY))
            ->filter(fn (string $directory): bool => $this->isOrphan($disk, $directory));

        foreach ($orphanDirectories as $directory) {
            if ($this->option('dry-run')) {
                $this->line("Would delete: {$directory}");

                continue;
            }

            $disk->deleteDirectory($directory);
            $this->line("Deleted: {$directory}");
        }

        $this->info("{$orphanDirectories->count()} orphan folder(s) found.");

        return self::SUCCESS;
    }

    /**
     * Check that the folder is named after an apartment id that does not exist
     * and that none of its files is newer than the grace period.
     */
    private function isOrphan(Filesystem $disk, string $directory): bool
    {
        $apartmentId = basename($directory);

        if (! ctype_digit($apartmentId) || Apartment::whereKey((int) $apartmentId)->exists()) {
            return false;
        }

        $gracePeriodLimit = now()->subMinutes(self::GRACE_PERIOD_MINUTES)->getTimestamp();

        return collect($disk->allFiles($directory))
            ->every(fn (string $file): bool => $disk->lastModified($file) < $gracePeriodLimit);
    }
}
