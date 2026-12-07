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
     * Execute the console command.
     */
    public function handle(): int
    {
        $disk = Storage::disk(Apartment::photosDisk());
        $orphanDirectories = collect($disk->directories(config('apartments.photos.directory')))
            ->filter(fn (string $directory): bool => $this->isOrphan($disk, $directory));

        $failedDeletions = 0;

        foreach ($orphanDirectories as $directory) {
            if ($this->option('dry-run')) {
                $this->line("Would delete: {$directory}");

                continue;
            }

            if (! $disk->deleteDirectory($directory)) {
                $this->error("Failed to delete: {$directory}");
                $failedDeletions++;

                continue;
            }

            $this->line("Deleted: {$directory}");
        }

        $this->info("{$orphanDirectories->count()} orphan folder(s) found.");

        return $failedDeletions === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Check that the folder is named after an apartment id that does not exist
     * and that none of its files is newer than the grace period
     * (config apartments.photos.prune_grace_minutes). A request that is still
     * creating its apartment has not committed yet, so its folder looks like an orphan.
     */
    private function isOrphan(Filesystem $disk, string $directory): bool
    {
        $apartmentId = basename($directory);

        if (! ctype_digit($apartmentId) || Apartment::whereKey((int) $apartmentId)->exists()) {
            return false;
        }

        $gracePeriodLimit = now()->subMinutes(config('apartments.photos.prune_grace_minutes'))->getTimestamp();

        return collect($disk->allFiles($directory))
            ->every(fn (string $file): bool => $disk->lastModified($file) < $gracePeriodLimit);
    }
}
