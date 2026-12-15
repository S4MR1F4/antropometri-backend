<?php

namespace Tests\Feature;

use Tests\TestCase;

class VersionCheckTest extends TestCase
{
    public function test_version_check_returns_update_available_when_client_is_older(): void
    {
        config()->set('app.latest_version', '2.2.5');
        config()->set('app.min_supported_version', '2.0.0');
        config()->set('app.force_update', false);

        $response = $this->getJson('/api/version/check?current_version=2.2.4+12');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.latest_version', '2.2.5')
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.must_update', false);
    }

    public function test_version_check_flags_must_update_when_below_min_supported_version(): void
    {
        config()->set('app.latest_version', '2.2.5');
        config()->set('app.min_supported_version', '2.1.0');
        config()->set('app.force_update', false);

        $response = $this->getJson('/api/version/check?current_version=2.0.9');

        $response->assertOk()
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.must_update', true);
    }

    public function test_version_check_returns_up_to_date_for_current_version(): void
    {
        config()->set('app.latest_version', '2.2.5');
        config()->set('app.min_supported_version', '2.0.0');
        config()->set('app.force_update', false);

        $response = $this->getJson('/api/version/check?current_version=v2.2.5');

        $response->assertOk()
            ->assertJsonPath('data.update_available', false)
            ->assertJsonPath('data.must_update', false);
    }
}
