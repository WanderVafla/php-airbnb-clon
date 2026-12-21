<?php

namespace App;

/**
 * Which apartments the list shows, sent as the "scope" query parameter.
 * Mine and Booked need a signed-in user.
 */
enum ApartmentScope: string
{
    case All = 'all';
    case Mine = 'mine';
    case Booked = 'booked';

    /**
     * Get the text of the choice in the "Show" filter (lang/en/apartments.php, scope).
     */
    public function label(): string
    {
        return __('apartments.scope.'.$this->value);
    }

    /**
     * Get the choices a visitor can use: guests only see all apartments.
     *
     * @return list<self>
     */
    public static function availableTo(bool $isSignedIn): array
    {
        return $isSignedIn ? self::cases() : [self::All];
    }
}
