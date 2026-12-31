<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Country;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records where and when a signed-in user was last seen, for the admin Users
 * list. Runs after the response is sent, at most once per THROTTLE_SECONDS per
 * user, and skips the model so updated_at and the activity log stay untouched.
 */
class TrackUserPresence
{
    public const THROTTLE_SECONDS = 900;

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $user = $request->user();

            // While an admin impersonates someone, the location is the admin's.
            if (! $user instanceof User || ($request->hasSession() && $request->session()->has('impersonating_from'))) {
                return;
            }

            if (! Cache::add("user_presence:{$user->id}", 1, self::THROTTLE_SECONDS)) {
                return;
            }

            // Keep the last known country if this address can't be placed.
            DB::table('users')->where('id', $user->id)->whereNull('deleted_at')->update(array_filter([
                'last_seen_at' => now(),
                'country_code' => Country::fromIp($request->ip()),
            ]));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
