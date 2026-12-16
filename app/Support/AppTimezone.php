<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Dynamic user-aware timezone resolver & Indonesian formatter.
 *
 * Detects the requesting client's timezone via `X-Timezone` header,
 * `X-Timezone-Offset` header (minutes from UTC), or `timezone` query parameter.
 * Falls back cleanly to `Asia/Makassar` (WITA, UTC+8) when no client timezone
 * is provided (e.g., background jobs, CLI, or SSR before browser hydration).
 */
class AppTimezone
{
    public const DEFAULT_TIMEZONE = 'Asia/Makassar';

    /**
     * Resolve an IANA timezone identifier for the current request or fallback to WITA.
     */
    public static function resolve(?Request $request = null): string
    {
        $req = $request;
        if ($req === null && function_exists('request')) {
            try {
                $candidate = request();
                if ($candidate instanceof Request) {
                    $req = $candidate;
                }
            } catch (\Throwable) {
                $req = null;
            }
        }

        if ($req !== null) {
            // 1. Explicit IANA timezone header or query param
            $rawTz = $req->header('X-Timezone') ?? $req->query('timezone');
            if (is_string($rawTz) && trim($rawTz) !== '') {
                $tz = trim($rawTz);
                if (in_array($tz, timezone_identifiers_list(), true)) {
                    return $tz;
                }
            }

            // 2. Numeric UTC offset in minutes (e.g. 420 -> WIB, 480 -> WITA, 540 -> WIT)
            $rawOffset = $req->header('X-Timezone-Offset') ?? $req->query('tz_offset');
            if ($rawOffset !== null && is_numeric($rawOffset)) {
                $minutes = (int) $rawOffset;
                if ($minutes === 420) {
                    return 'Asia/Jakarta';
                }
                if ($minutes === 480) {
                    return 'Asia/Makassar';
                }
                if ($minutes === 540) {
                    return 'Asia/Jayapura';
                }
                if ($minutes >= -720 && $minutes <= 840) {
                    $sign = $minutes >= 0 ? '+' : '-';
                    $abs = abs($minutes);
                    $hours = intdiv($abs, 60);
                    $mins = $abs % 60;
                    return sprintf('%s%02d:%02d', $sign, $hours, $mins);
                }
            }
        }

        return self::DEFAULT_TIMEZONE;
    }

    /**
     * Return Indonesian timezone abbreviation (WIB / WITA / WIT) or UTC offset.
     */
    public static function abbreviation(DateTimeInterface $dateTime): string
    {
        $offsetSeconds = $dateTime->getOffset();
        if ($offsetSeconds === 7 * 3600) {
            return 'WIB';
        }
        if ($offsetSeconds === 8 * 3600) {
            return 'WITA';
        }
        if ($offsetSeconds === 9 * 3600) {
            return 'WIT';
        }

        $sign = $offsetSeconds >= 0 ? '+' : '-';
        $absMinutes = intdiv(abs($offsetSeconds), 60);
        $hours = intdiv($absMinutes, 60);
        $mins = $absMinutes % 60;

        return $mins === 0
            ? sprintf('UTC%s%d', $sign, $hours)
            : sprintf('UTC%s%d:%02d', $sign, $hours, $mins);
    }

    /**
     * Format a timestamp in Indonesian locale using the user's detected timezone (default WITA).
     */
    public static function format(
        DateTimeInterface|CarbonInterface|null $dateTime = null,
        string $pattern = 'd M Y, H:i',
        bool $withZone = true,
        ?Request $request = null,
    ): string {
        $tz = self::resolve($request);
        $carbon = $dateTime ? Carbon::instance($dateTime)->copy() : now();
        $localized = $carbon->timezone($tz)->locale('id');
        $formatted = $localized->translatedFormat($pattern);

        return $withZone ? $formatted . ' ' . self::abbreviation($localized) : $formatted;
    }
}
