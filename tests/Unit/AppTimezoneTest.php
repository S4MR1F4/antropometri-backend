<?php

namespace Tests\Unit;

use App\Support\AppTimezone;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AppTimezoneTest extends TestCase
{
    public function test_defaults_to_wita_asia_makassar(): void
    {
        $request = Request::create('/api/health', 'GET');
        $this->assertEquals('Asia/Makassar', AppTimezone::resolve($request));

        $dt = Carbon::create(2026, 12, 16, 4, 0, 0, 'UTC');
        $formatted = AppTimezone::format($dt, 'd M Y, H:i', true, $request);
        $this->assertStringEndsWith('12:00 WITA', $formatted);
    }

    public function test_detects_wib_wita_wit_from_headers(): void
    {
        $dt = Carbon::create(2026, 12, 16, 4, 0, 0, 'UTC');

        $wibReq = Request::create('/api/test', 'GET', [], [], [], ['HTTP_X_TIMEZONE' => 'Asia/Jakarta']);
        $this->assertStringEndsWith('11:00 WIB', AppTimezone::format($dt, 'd M Y, H:i', true, $wibReq));

        $witaReq = Request::create('/api/test', 'GET', [], [], [], ['HTTP_X_TIMEZONE_OFFSET' => '480']);
        $this->assertStringEndsWith('12:00 WITA', AppTimezone::format($dt, 'd M Y, H:i', true, $witaReq));

        $witReq = Request::create('/api/test', 'GET', [], [], [], ['HTTP_X_TIMEZONE_OFFSET' => '540']);
        $this->assertStringEndsWith('13:00 WIT', AppTimezone::format($dt, 'd M Y, H:i', true, $witReq));
    }

    public function test_invalid_timezone_header_falls_back_safely_to_wita(): void
    {
        $req = Request::create('/api/test', 'GET', [], [], [], ['HTTP_X_TIMEZONE' => 'Invalid/Zone']);
        $this->assertEquals('Asia/Makassar', AppTimezone::resolve($req));
    }
}
