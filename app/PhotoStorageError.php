<?php

namespace App;

/**
 * Developer messages (logs and exceptions) for problems while storing apartment photos.
 * Not shown to users: their texts are in lang/en/apartments.php.
 */
enum PhotoStorageError: string
{
    /** The photos disk has less free space than apartments.photos.min_free_space_mb. */
    case NotEnoughDiskSpace = 'Not enough free disk space to store apartment photos.';

    /** A photo could not be written to the disk; %d is the apartment id. */
    case PhotoNotStored = 'Failed to store a photo of apartment %d.';

    /**
     * Get the message, with its placeholders filled, e.g. PhotoNotStored->message($apartment->id).
     */
    public function message(int|string ...$values): string
    {
        return sprintf($this->value, ...$values);
    }
}
