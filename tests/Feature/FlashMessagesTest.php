<?php

test('the layout shows the flash message of each session key', function (string $type, string $role) {
    $this->withSession([$type => 'Apartment created.'])
        ->get(route('home'))
        ->assertOk()
        ->assertSee('Apartment created.')
        ->assertSee("role=\"{$role}\"", escape: false);
})->with([
    'success' => ['success', 'status'],
    'error' => ['error', 'alert'],
    'warning' => ['warning', 'status'],
    'info' => ['info', 'status'],
]);

test('a flash message shows its title in bold before the text', function () {
    $this->withSession(['error' => ['title' => 'Booking failed.', 'text' => 'These dates are already booked.']])
        ->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['<strong>Booking failed.</strong>', 'These dates are already booked.'], escape: false);
});

test('a flash message escapes HTML', function () {
    $this->withSession(['success' => '<script>alert("xss")</script>'])
        ->get(route('home'))
        ->assertOk()
        ->assertSee('&lt;script&gt;', escape: false)
        ->assertDontSee('<script>alert("xss")</script>', escape: false);
});

test('the layout shows no flash message when the session has none', function () {
    $this->withSession(['status' => 'An unknown key is ignored.'])
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('An unknown key is ignored.')
        ->assertDontSee('role="status"', escape: false);
});
