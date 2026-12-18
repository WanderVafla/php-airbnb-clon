<?php

/*
|--------------------------------------------------------------------------
| Log in and register texts shown to users
|--------------------------------------------------------------------------
|
| Laravel merges this file with its own lang/en/auth.php, so its keys
| ("failed", "password", "throttle") still work.
|
*/

return [

    'fields' => [
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'email' => 'Email',
        'password' => 'Password',
        'password_hint' => 'At least 8 characters.',
        'password_confirmation' => 'Confirm password',
    ],

    'login' => [
        'title' => 'Log in',
        'remember' => 'Remember me',
        'submit' => 'Log in',
        'no_account' => 'No account yet?',
        'register' => 'Register',
    ],

    'register' => [
        'title' => 'Register',
        'heading' => 'Create an account',
        'submit' => 'Register',
        'has_account' => 'Already have an account?',
        'log_in' => 'Log in',
    ],

];
