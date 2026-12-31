<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Country;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Fills country and last seen for users from before TrackUserPresence, using
 * their latest known IP: session, then login log, then request log.
 */
class BackfillUserCountry extends Command
{
    protected $signature = 'users:backfill-country
        {--sleep=1500 : Milliseconds between lookups (ip-api.com allows 45 a minute)}
        {--dry-run : Show what would change without writing}';

    protected $description = 'Fill in missing user countries from their latest known IP address';

    public function handle(): int
    {
        $users = DB::table('users')->whereNull('deleted_at')->whereNull('country_code')->orderBy('id')->get(['id', 'is_super_admin', 'last_seen_at']);

        // Impersonating a user logs a login as them from the super admin's address.
        $adminIps = DB::table('activity_log')->where('log_name', 'auth')
            ->whereIn('causer_id', DB::table('users')->where('is_super_admin', true)->pluck('id'))
            ->pluck('properties')->map(fn ($json) => json_decode((string) $json, true)['ip'] ?? null)
            ->filter()->unique()->all();

        $updated = $noIp = $unresolved = 0;

        foreach ($users as $user) {
            [$ip, $seenAt] = $this->latestSighting($user->id, $user->is_super_admin ? [] : $adminIps);

            if ($ip === null) {
                $noIp++;

                continue;
            }

            $wasCached = Cache::has("ip_country:{$ip}");
            $country = Country::fromIp($ip);

            if (! $wasCached) {
                usleep(max(0, (int) $this->option('sleep')) * 1000);
            }

            if ($country === null) {
                $unresolved++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("User #{$user->id}: {$country}");
            } else {
                DB::table('users')->where('id', $user->id)->update([
                    'country_code' => $country,
                    'last_seen_at' => $user->last_seen_at ?? $seenAt,
                ]);
            }

            $updated++;
        }

        $this->info(($this->option('dry-run') ? 'Would update' : 'Updated').": {$updated}, no known IP: {$noIp}, IP not placed: {$unresolved}");

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $ignoredIps
     * @return array{0: ?string, 1: ?Carbon}
     */
    private function latestSighting(int $userId, array $ignoredIps): array
    {
        $session = DB::table('sessions')->where('user_id', $userId)
            ->whereNotNull('ip_address')->whereNotIn('ip_address', $ignoredIps)
            ->orderByDesc('last_activity')->first();
        if ($session) {
            return [$session->ip_address, Carbon::createFromTimestamp($session->last_activity, config('app.timezone'))];
        }

        $logins = DB::table('activity_log')->where('log_name', 'auth')->where('causer_id', $userId)
            ->orderByDesc('id')->get(['properties', 'created_at']);
        foreach ($logins as $login) {
            $ip = json_decode((string) $login->properties, true)['ip'] ?? null;
            if ($ip && ! in_array($ip, $ignoredIps, true)) {
                return [$ip, Carbon::parse($login->created_at)];
            }
        }

        $request = DB::table('request_logs')->where('user_id', $userId)
            ->whereNotNull('ip_address')->whereNotIn('ip_address', $ignoredIps)
            ->orderByDesc('id')->first();

        return $request ? [$request->ip_address, Carbon::parse($request->created_at)] : [null, null];
    }
}
