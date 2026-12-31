<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class Country
{
    /** Uppercase two-letter code, or null if it isn't one. */
    public static function normalize(?string $code): ?string
    {
        $code = strtoupper(trim((string) $code));

        return preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }

    /**
     * Country code for an IP address, from ip-api.com (free, 45 lookups a
     * minute), remembered for a day. Private addresses are never looked up.
     *
     * The CF-IPCountry header is ignored on purpose: this site is not behind
     * Cloudflare, so a visitor could send any value.
     */
    public static function fromIp(?string $ip): ?string
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        // A failed lookup returns null, which the cache doesn't keep, so it is retried.
        return Cache::remember("ip_country:{$ip}", now()->addDay(), function () use ($ip): ?string {
            try {
                $response = Http::timeout(3)->get("http://ip-api.com/json/{$ip}", ['fields' => 'status,countryCode']);
            } catch (\Throwable) {
                return null;
            }

            return $response->successful() ? self::normalize($response->json('countryCode')) : null;
        });
    }

    /** English name ("NG" → "Nigeria"), or the code itself if unknown. */
    public static function name(string $code): string
    {
        return (class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$code, 'en') : '') ?: $code;
    }

    /** An image, because Windows shows flag emoji as two letters. */
    public static function flagUrl(string $code): string
    {
        return 'https://flagcdn.com/'.strtolower($code).'.svg';
    }
}
