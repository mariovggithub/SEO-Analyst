<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

uses(RefreshDatabase::class);

test('login screen can be rendered with security headers', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/Login')
        ->where('expired', false),
    );
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

test('public registration route is closed', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Attacker',
        'username' => 'attacker',
        'email' => 'attacker@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertNotFound();
});

test('users can authenticate using username and password', function () {
    $user = User::factory()->create([
        'username' => 'seo_lead',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'seo_lead',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
    expect(session('last_user_activity_at'))->not->toBeNull();
});

test('username authentication is case-insensitive and trimmed', function () {
    $user = User::factory()->create([
        'username' => 'analyst_one',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => '  ANALYST_ONE  ',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('remember me parameter is ignored to enforce idle timeout', function () {
    $user = User::factory()->create([
        'username' => 'strict_user',
        'remember_token' => null,
    ]);

    $this->post(route('login.store'), [
        'username' => 'strict_user',
        'password' => 'password',
        'remember' => '1',
    ]);

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->remember_token)->toBeNull();
});

test('users receive a uniform error message for invalid password or unknown username', function () {
    $user = User::factory()->create([
        'username' => 'valid_user',
    ]);

    $wrongPassword = $this->from(route('login'))->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $wrongPassword->assertSessionHasErrors('username');
    $wrongPasswordMessage = session('errors')->first('username');
    $this->assertGuest();

    $unknownUser = $this->from(route('login'))->post(route('login.store'), [
        'username' => 'nonexistent_user',
        'password' => 'wrong-password',
    ]);

    $unknownUser->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toBe($wrongPasswordMessage);
    $this->assertGuest();
});

test('sql injection and xss payloads in username are rejected by validation', function (mixed $payload) {
    User::factory()->create([
        'username' => 'admin',
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'username' => $payload,
        'password' => 'password',
    ]);

    $response->assertSessionHasErrors('username');
    $this->assertGuest();
    expect(User::query()->where('username', 'admin')->exists())->toBeTrue();
})->with([
    'sqli boolean tautology' => ["' OR '1'='1"],
    'sqli comment' => ["admin' --"],
    'sqli stacked query' => ['admin"; DROP TABLE users; --'],
    'xss script tag' => ['<script>alert(1)</script>'],
    'xss event handler' => ['" onmouseover="alert(1)'],
    'nosql/array injection' => [['$ne' => '']],
]);

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create([
        'username' => 'twofa_user',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $response->assertSessionHas('login.id', $user->id);
    $this->assertGuest();
});

test('users are rate limited per username and ip', function () {
    $user = User::factory()->create([
        'username' => 'brute_target',
    ]);

    RateLimiter::increment(md5('login'.implode('|', [$user->username, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
    $response->assertJsonStructure(['message', 'retry_after']);
});

test('ip-wide credential spraying across distinct usernames is rate limited', function () {
    for ($i = 1; $i <= 20; $i++) {
        $this->post(route('login.store'), [
            'username' => "spray_user_{$i}",
            'password' => 'wrong-password',
        ]);
    }

    $blocked = $this->post(route('login.store'), [
        'username' => 'spray_user_21',
        'password' => 'wrong-password',
    ]);

    $blocked->assertTooManyRequests();
});

test('users can logout and session is invalidated', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));
    $this->assertGuest();
});
