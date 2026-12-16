<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    public function check(Request $request)
    {
        $latestVersion = $this->normalizeVersion((string) config('app.latest_version', '2.2.5'));
        $minVersion = $this->normalizeVersion((string) config('app.min_supported_version', '2.0.0'));
        $forceUpdate = (bool) config('app.force_update', false);

        $currentRaw = $request->query('current_version');
        $currentVersion = is_string($currentRaw) && trim($currentRaw) !== ''
            ? $this->normalizeVersion($currentRaw)
            : null;

        $updateAvailable = $currentVersion !== null
            ? version_compare($currentVersion, $latestVersion, '<')
            : false;
        $mustUpdate = $forceUpdate || ($currentVersion !== null && version_compare($currentVersion, $minVersion, '<'));

        return response()->json([
            'success' => true,
            'status' => 'success',
            'data' => [
                'latest_version' => $latestVersion,
                'min_version' => $minVersion,
                'force_update' => $forceUpdate,
                'update_available' => $updateAvailable,
                'must_update' => $mustUpdate,
                'play_store_url' => config(
                    'app.mobile_play_store_url',
                    'https://play.google.com/store/apps/details?id=com.samrifa.antropometri'
                ),
                'market_url' => config('app.market_url', 'market://details?id=com.samrifa.antropometri'),
                'release_notes' => config(
                    'app.release_notes',
                    'Pembaruan Antropometri tersedia. Update untuk mendapatkan perbaikan stabilitas, sinkronisasi, dan keamanan data terbaru.'
                ),
            ],
        ]);
    }

    private function normalizeVersion(string $raw): string
    {
        $clean = ltrim(trim($raw), 'vV');
        $clean = explode('+', $clean)[0];
        $clean = explode('-', $clean)[0];
        return $clean !== '' ? $clean : '0.0.0';
    }
}
