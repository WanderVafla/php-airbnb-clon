<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the profile of the signed-in user (issue #14): the account, with the number of their apartments
     * and bookings, and the forms to update the account and the password.
     */
    public function __invoke(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user()->loadCount(['apartments', 'bookings']),
        ]);
    }
}
