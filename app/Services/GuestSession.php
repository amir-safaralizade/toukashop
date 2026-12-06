<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Guest users exist only for visitors who started a cart.
 * Browsing alone never writes to the users table.
 */
class GuestSession
{
    public const COOKIE = 'anon_client_id';
    private const COOKIE_MINUTES = 60 * 24 * 365;
    private const ACTIVITY_INTERVAL_MINUTES = 5;

    /** Log in the guest that this browser already owns, if any. Never creates a user. */
    public function resume(Request $request): void
    {
        if (Auth::check()) {
            return;
        }

        $token = $request->cookie(self::COOKIE) ?: session('guest_token');
        if (! is_string($token) || $token === '') {
            return;
        }

        $guest = User::where('guest_token', $token)->where('is_guest', true)->first();
        if (! $guest) {
            return;
        }

        Auth::login($guest);
        if (! $request->cookie(self::COOKIE)) {
            Cookie::queue(cookie(self::COOKIE, $token, self::COOKIE_MINUTES));
        }
    }

    /** Make sure someone is logged in, creating a guest on first use (e.g. first add-to-cart). */
    public function ensure(): User
    {
        if (Auth::check()) {
            return Auth::user();
        }

        $token = Str::uuid()->toString() . '-' . uniqid();
        $guest = User::create([
            'name' => 'مهمان',
            'email' => 'guest_' . $token . '@example.com',
            'password' => Str::random(32),
            'is_guest' => true,
            'guest_token' => $token,
            'last_ip' => get_client_ip(),
            'last_agent' => get_user_agent(),
            'last_activity' => now(),
        ]);

        Auth::login($guest);
        session(['guest_token' => $token]);
        Cookie::queue(cookie(self::COOKIE, $token, self::COOKIE_MINUTES));

        return $guest;
    }

    /** Record activity at most once per interval instead of on every request. */
    public function touch(User $user): void
    {
        $last = $user->last_activity;
        if ($last && $last->gt(now()->subMinutes(self::ACTIVITY_INTERVAL_MINUTES))) {
            return;
        }

        $user->forceFill([
            'last_ip' => get_client_ip(),
            'last_agent' => get_user_agent(),
            'last_activity' => now(),
        ])->saveQuietly();
    }
}
