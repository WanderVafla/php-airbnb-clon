<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['first_name', 'last_name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    /**
     * Get the apartments owned by the user.
     *
     * @return HasMany<Apartment, $this>
     */
    public function apartments(): HasMany
    {
        return $this->hasMany(Apartment::class, 'owner_id');
    }

    /**
     * Get the bookings made by the user.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Delete the user with their bookings and their apartments: each apartment goes with
     * Apartment::deleteWithPhotos (its bookings, images, address and photo folder).
     * It all runs in one transaction; the photo folders go only after it is committed,
     * so a failed delete keeps everything. It checks nothing: the caller decides who may delete.
     */
    public function deleteWithApartments(): void
    {
        DB::transaction(function (): void {
            $this->bookings()->delete();
            $this->apartments->each->deleteWithPhotos();
            $this->delete();
        });
    }

    /**
     * Whether the user is an administrator (users.role).
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Sort the users in the order of the Manage users page (issue #15): admins first, then users,
     * each by last name, then first name, without caring about letter case ("de Vries" before "Dupont").
     * The id keeps the order stable between pages when two users have the same name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderedForAdminList(Builder $query): void
    {
        $query->orderByRaw('role = ? desc', [UserRole::Admin->value])
            ->orderByRaw('lower(last_name)')
            ->orderByRaw('lower(first_name)')
            ->orderBy('id');
    }

    /**
     * Get the first letter of the first name and of the last name, in capitals (Anna Muller: "AM"),
     * for the avatar. Works with accented letters (élodie Ørsted: "ÉØ").
     */
    public function initials(): string
    {
        return Str::upper(Str::substr($this->first_name, 0, 1).Str::substr($this->last_name, 0, 1));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }
}
