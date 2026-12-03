<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdleSessionTimeout
{
    /**
     * Enforce a strict idle timeout for authenticated web sessions.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $timeoutSeconds = max(60, (int) config('session.lifetime', 15) * 60);
        $rawLastActivity = $request->session()->get('last_user_activity_at');
        $lastActivity = is_numeric($rawLastActivity) ? (int) $rawLastActivity : null;
        $now = now()->getTimestamp();

        if ($lastActivity !== null && ($now - $lastActivity) >= $timeoutSeconds) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $expiredMessage = 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 15 menit. Silakan masuk kembali.';
            $request->session()->flash('session_expired', true);
            $request->session()->flash('status', $expiredMessage);

            if ($request->header('X-Inertia')) {
                return Inertia::location(route('login', ['expired' => 1]));
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $expiredMessage,
                    'expired' => true,
                ], 401);
            }

            return redirect()->route('login', ['expired' => 1]);
        }

        // Background Inertia partial polls must not keep an idle session alive.
        $isBackgroundPartialPoll = $request->isMethod('GET') && $request->headers->has('X-Inertia-Partial-Data');

        if (! $isBackgroundPartialPoll || $lastActivity === null) {
            $request->session()->put('last_user_activity_at', $now);
        }

        return $next($request);
    }
}
