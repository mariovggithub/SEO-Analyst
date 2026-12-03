<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('authenticated user remains logged in before 15 minutes of inactivity', function () {
    $user = User::factory()->create([
        'username' => 'active_analyst',
    ]);

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->travel(14)->minutes();

    $this->get(route('dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('authenticated user is automatically logged out after 15 minutes of inactivity', function () {
    $user = User::factory()->create([
        'username' => 'idle_analyst',
    ]);

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->travel(15)->minutes();
    $this->travel(1)->second();

    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login', ['expired' => 1]));
    $this->assertGuest();

    $this->get(route('login', ['expired' => 1]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('expired', true),
        );
});

test('background inertia partial polls do not extend the 15 minute idle timeout', function () {
    $user = User::factory()->create([
        'username' => 'polling_analyst',
    ]);

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $version = app(HandleInertiaRequests::class)->version(request()) ?? '';

    $this->travel(10)->minutes();

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
        'X-Inertia-Partial-Component' => 'Audits/Index',
        'X-Inertia-Partial-Data' => 'audits,stats',
    ])->get(route('audits.index'))->assertOk();

    $this->travel(6)->minutes();

    $response = $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) $version,
    ])->get(route('audits.index'));

    $response->assertStatus(409);
    $response->assertHeader('X-Inertia-Location', route('login', ['expired' => 1]));
    $this->assertGuest();
});

test('heartbeat endpoint refreshes user activity within the 15 minute window', function () {
    $user = User::factory()->create([
        'username' => 'heartbeat_analyst',
    ]);

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ]);

    $this->travel(10)->minutes();

    $this->post(route('session.heartbeat'))
        ->assertNoContent();

    $this->travel(10)->minutes();

    $this->get(route('dashboard'))
        ->assertOk();

    $this->assertAuthenticatedAs($user);
});
