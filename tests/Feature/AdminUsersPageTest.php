<?php

use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an admin opens the Manage users page from the menu', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('home'))
        ->assertSee('href="'.route('admin.users.index').'"', escape: false);

    $this->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Manage users');
});

test('each row shows the name, email, role and joined date of a user from the database', function () {
    $admin = User::factory()->admin()->create([
        'first_name' => 'Zoe', 'last_name' => 'Zimmer', 'email' => 'zoe@example.com', 'created_at' => '2026-01-20',
    ]);
    User::factory()->create([
        'first_name' => 'Anna', 'last_name' => 'Meyer', 'email' => 'anna@example.com', 'created_at' => '2026-03-05',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSeeInOrder(['Zoe Zimmer', 'zoe@example.com', '>Admin<', '20.01.2026'], escape: false)
        ->assertSeeInOrder(['Anna Meyer', 'anna@example.com', '>User<', '05.03.2026'], escape: false)
        ->assertSee('2 users')
        ->assertDontSee(['[name', '[email', '[date]', 'No users to show'], escape: false);
});

test('only the row of the signed-in admin is marked "You"', function () {
    $admin = User::factory()->admin()->create(['first_name' => 'Zoe', 'last_name' => 'Zimmer']);
    User::factory()->admin()->create(['first_name' => 'Paul', 'last_name' => 'Baker']);
    User::factory()->create(['first_name' => 'Anna', 'last_name' => 'Adler']);

    $content = $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertSeeInOrder(['Paul Baker', 'Zoe Zimmer', '>You<', 'Anna Adler'], escape: false)
        ->getContent();

    expect(substr_count($content, '>You<'))->toBe(1);
});

test('admins come first, then users, each by last name then first name', function (array $people, array $expectedOrder) {
    $users = collect($people)->map(fn (array $person) => User::factory()->create([
        'first_name' => $person[0],
        'last_name' => $person[1],
        'role' => $person[2],
    ]));

    $this->actingAs($users->first(fn (User $user) => $user->isAdmin()))
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSeeInOrder($expectedOrder);
})->with([
    'a user who sorts before the admin still comes after' => [
        [['Zoe', 'Zimmer', UserRole::Admin], ['Anna', 'Adler', UserRole::User]],
        ['Zoe Zimmer', 'Anna Adler'],
    ],
    'several admins are sorted by last name' => [
        [['Eva', 'Schmid', UserRole::Admin], ['Tom', 'Abel', UserRole::User], ['Paul', 'Baker', UserRole::Admin]],
        ['Paul Baker', 'Eva Schmid', 'Tom Abel'],
    ],
    'the same last name: the first name decides' => [
        [['Max', 'Weber', UserRole::Admin], ['Lena', 'Meyer', UserRole::User], ['Anna', 'Meyer', UserRole::User]],
        ['Max Weber', 'Anna Meyer', 'Lena Meyer'],
    ],
    'lower-case names sort with the others, not after them' => [
        [['Max', 'Weber', UserRole::Admin], ['Zoe', 'Zimmer', UserRole::User], ['Jan', 'de Vries', UserRole::User], ['Paul', 'Dupont', UserRole::User]],
        ['Max Weber', 'Jan de Vries', 'Paul Dupont', 'Zoe Zimmer'],
    ],
]);

/**
 * Get the HTML of the table row that shows the email.
 */
function adminRowOf(string $content, string $email): string
{
    preg_match('#<tr[^>]*>(?:(?!</tr>).)*'.preg_quote($email, '#').'.*?</tr>#s', $content, $match);

    return $match[0] ?? '';
}

test('the Actions column shows "Make admin" for users only and "Delete" for everyone but me', function (string $who, bool $makeAdmin, bool $delete) {
    $me = User::factory()->admin()->create(['email' => 'me@example.com']);
    User::factory()->admin()->create(['email' => 'other-admin@example.com']);
    User::factory()->create(['email' => 'user@example.com']);

    $content = $this->actingAs($me)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('>Actions</th>', escape: false)
        ->getContent();

    $row = adminRowOf($content, $who);

    expect($row)->not->toBeEmpty()
        ->and(str_contains($row, '>Make admin</a>'))->toBe($makeAdmin)
        ->and(str_contains($row, '>Delete</a>'))->toBe($delete);
})->with([
    'me' => ['me@example.com', false, false],
    'another admin' => ['other-admin@example.com', false, true],
    'a user' => ['user@example.com', true, true],
]);

test('the list is split into pages with the page numbers under the table', function () {
    config(['admin.users.per_page' => 2]);
    $admin = User::factory()->admin()->create(['first_name' => 'Ada', 'last_name' => 'Admin']);
    User::factory()->create(['first_name' => 'Ben', 'last_name' => 'Abel']);
    User::factory()->create(['first_name' => 'Cleo', 'last_name' => 'Brown']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee(['3 users', 'Showing 1–2 of 3', 'Ada Admin', 'Ben Abel', 'href="'.route('admin.users.index', ['page' => 2]).'"'], escape: false)
        ->assertDontSee('Cleo Brown');

    $this->get(route('admin.users.index', ['page' => 2]))
        ->assertOk()
        ->assertSee(['Showing 3–3 of 3', 'Cleo Brown'])
        ->assertDontSee('Ben Abel');
});

test('the Admin link is marked as the current page on the admin page', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.index'))
        ->assertSee('aria-current="page"', escape: false);
});

test('a user who is not an admin has no Admin link in the menu', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('href="'.route('admin.users.index').'"', escape: false);
});

test('a user who is not an admin gets a 403 page with a link back home', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden()
        ->assertSee(['403', "You don't have access to this page"])
        ->assertSee('href="'.route('home').'"', escape: false)
        ->assertDontSee('Manage users');
});

test('a guest is sent to the login page', function () {
    $this->get(route('admin.users.index'))
        ->assertRedirect(route('login'));
});
