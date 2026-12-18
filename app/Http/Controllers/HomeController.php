<?php

namespace App\Http\Controllers;

use App\Recommendations\TopRentedLocations;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the home page: the search form and the most rented cities with apartment suggestions (issue #13).
     */
    public function __invoke(TopRentedLocations $topRentedLocations): View
    {
        return view('home', [
            'locations' => $topRentedLocations->get(),
        ]);
    }
}
