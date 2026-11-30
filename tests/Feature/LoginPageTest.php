<?php

test('the login page shows the login form', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Log in')
        ->assertSee('name="email"', escape: false)
        ->assertSee('name="password"', escape: false)
        ->assertSee('name="remember"', escape: false)
        ->assertDontSee('role="alert"', escape: false);
});

test('the login form shows a failed login message', function () {
    $this->withViewErrors(['email' => 'These credentials do not match our records.'])
        ->view('auth.login')
        ->assertSee('role="alert"', escape: false)
        ->assertSee('These credentials do not match our records.');
});

test('the login form shows password validation errors under the field', function () {
    $this->withViewErrors(['password' => 'The password field is required.'])
        ->view('auth.login')
        ->assertSee('The password field is required.')
        ->assertDontSee('role="alert"', escape: false);
});
