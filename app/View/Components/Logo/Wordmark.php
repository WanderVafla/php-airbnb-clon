<?php

namespace App\View\Components\Logo;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * The site logo: the app name in lowercase, its last word in blue, with the first "o" of that word drawn as a keyhole.
 * "Airbnb Clone" gives plain "airbnb", then "cl", the keyhole, "ne".
 */
class Wordmark extends Component
{
    /** The words before the last one, shown in the text colour. */
    public string $plain = '';

    /** The letters of the last word before the keyhole (the whole word when it has no "o"). */
    public string $beforeKeyhole = '';

    /** The letters of the last word after the keyhole. */
    public string $afterKeyhole = '';

    /** False when the last word has no "o": the word is then shown without a keyhole. */
    public bool $hasKeyhole = false;

    /** The full name for screen readers, which skip the drawn letters. */
    public string $name;

    public function __construct(?string $name = null)
    {
        $this->name = Str::squish($name ?? config('app.name'));

        $words = explode(' ', Str::lower($this->name));
        $lastWord = array_pop($words);
        $this->plain = implode(' ', $words);

        $keyholePosition = strpos($lastWord, 'o');

        if ($keyholePosition === false) {
            $this->beforeKeyhole = $lastWord;

            return;
        }

        $this->hasKeyhole = true;
        $this->beforeKeyhole = substr($lastWord, 0, $keyholePosition);
        $this->afterKeyhole = substr($lastWord, $keyholePosition + 1);
    }

    public function render(): View
    {
        return view('components.logo.wordmark');
    }
}
