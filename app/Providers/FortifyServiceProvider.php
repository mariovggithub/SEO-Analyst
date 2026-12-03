<?php

namespace App\Providers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Pre-computed bcrypt hash used for constant-time verification when a username is absent.
     */
    private const string DUMMY_BCRYPT_HASH = '$2y$12$CwTycUXWue0Thq9StjUM0uJ8f9f1hA4tO5mU7oA5J8Q6K9M3P2R1S';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FortifyLoginRequest::class, LoginRequest::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureAuthentication();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify authentication behavior and session activity tracking.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): ?User {
            $rawUsername = $request->input(Fortify::username());
            $rawPassword = $request->input('password');

            if (! is_string($rawUsername) || ! is_string($rawPassword)) {
                return null;
            }

            $username = Str::lower(trim($rawUsername));

            if (! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
                return null;
            }

            // Parameterized Eloquent lookup avoids raw SQL interpolation.
            $user = User::query()->where('username', $username)->first();

            if (! $user instanceof User) {
                Hash::check($rawPassword, self::DUMMY_BCRYPT_HASH);

                return null;
            }

            if (! Hash::check($rawPassword, $user->password)) {
                return null;
            }

            return $user;
        });

        Event::listen(Login::class, function (): void {
            if (app()->bound('session.store')) {
                session()->put('last_user_activity_at', now()->getTimestamp());
            }
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'status' => $request->session()->get('status'),
            'expired' => $request->boolean('expired') || (bool) $request->session()->pull('session_expired', false),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting against brute force and credential spraying.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $rawUsername = $request->input(Fortify::username());
            $normalizedUsername = is_string($rawUsername) ? Str::lower(trim($rawUsername)) : '';
            $throttleKey = Str::transliterate($normalizedUsername.'|'.$request->ip());

            $tooManyResponse = function (Request $req, array $headers) {
                $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                return response()->json([
                    'message' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$retryAfter} detik.",
                    'retry_after' => $retryAfter,
                ], 429, $headers);
            };

            return [
                Limit::perMinute(5)->by($throttleKey)->response($tooManyResponse),
                Limit::perMinutes(5, 20)->by('ip|'.$request->ip())->response($tooManyResponse),
            ];
        });
    }
}
