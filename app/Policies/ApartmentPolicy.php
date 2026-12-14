<?php

namespace App\Policies;

use App\Models\Apartment;
use App\Models\User;

/**
 * Who may change an apartment: its owner, or an admin.
 */
class ApartmentPolicy
{
    /**
     * Determine whether the user can edit the apartment: the owner or an admin.
     */
    public function update(User $user, Apartment $apartment): bool
    {
        return $apartment->isOwnedBy($user) || $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the apartment: the owner or an admin.
     */
    public function delete(User $user, Apartment $apartment): bool
    {
        return $apartment->isOwnedBy($user) || $user->isAdmin();
    }
}
