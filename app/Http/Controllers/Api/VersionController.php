<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class VersionController extends Controller
{
    public function check()
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'latest_version' => config('app.latest_version', '2.2.2'),
                'min_version' => config('app.min_supported_version', '2.0.0'),
                'force_update' => (bool) config('app.force_update', false),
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
}
