<?php

namespace Tests\Feature;

use App\Models\Measurement;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\PeriodicReportNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\SystemNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationAndEmailAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_uses_secure_token_and_never_leaks_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'petugas@samrifa.com',
            'password' => Hash::make('OriginalSecret123!'),
        ]);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'petugas@samrifa.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.mode', 'token')
            ->assertJsonMissingPath('data.new_password');

        // Password must NOT be overwritten before token verification
        $this->assertTrue(Hash::check('OriginalSecret123!', $user->fresh()->password));

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_change_password_revokes_other_tokens_and_sends_security_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123'),
        ]);

        $otherToken = $user->createToken('old-device');
        $currentToken = $user->createToken('current-device');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $currentToken->plainTextToken,
        ])->postJson('/api/auth/change-password', [
            'current_password' => 'OldPassword123',
            'new_password' => 'NewPassword456',
            'new_password_confirmation' => 'NewPassword456',
        ]);

        $response->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $otherToken->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $currentToken->accessToken->id]);

        Notification::assertSentTo($user, PasswordChangedNotification::class);
    }

    public function test_notifications_endpoint_returns_unread_count_and_bulk_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $admin->notify(new SystemNotification(
            '[PERINGATAN GIZI] Uji Klinis — Obesitas',
            'Pemeriksaan mendeteksi kondisi perlu perhatian.',
            [
                'is_critical' => true,
                'category' => 'dewasa',
                'primary_status' => 'Obesitas',
                'details' => ['Nama Pasien' => 'Uji Klinis', 'IMT' => '32.1'],
                'recommendation' => 'Konsultasi ahli gizi.',
            ]
        ));

        $indexResponse = $this->actingAs($admin, 'sanctum')->getJson('/api/notifications');
        $indexResponse->assertOk()
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.notifications.0.data.is_critical', true)
            ->assertJsonPath('data.notifications.0.data.primary_status', 'Obesitas');

        $readAllResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/notifications/read-all');
        $readAllResponse->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        $this->assertEquals(0, $admin->unreadNotifications()->count());
    }

    public function test_notifications_web_deep_link_fallback_renders(): void
    {
        $response = $this->get('/notifications');
        $response->assertOk();
        $response->assertSee('Pusat Notifikasi');
    }

    public function test_version_check_uses_config_values(): void
    {
        $response = $this->getJson('/api/version/check');
        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'latest_version',
                    'min_version',
                    'force_update',
                    'play_store_url',
                    'market_url',
                    'release_notes',
                ],
            ]);
    }

    public function test_admin_creating_user_sends_account_created_notification(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/users', [
            'name' => 'Petugas Baru',
            'email' => 'petugas.baru@samrifa.com',
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'role' => 'petugas',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.email_sent', true);

        $created = User::where('email', 'petugas.baru@samrifa.com')->firstOrFail();
        Notification::assertSentTo($created, AccountCreatedNotification::class);
    }

    public function test_admin_can_dispatch_periodic_summary_report_emails_to_admin_and_petugas(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $petugas = User::factory()->create(['role' => 'petugas']);
        $subject = Subject::factory()->create(['user_id' => $petugas->id]);

        Measurement::factory()->create([
            'subject_id' => $subject->id,
            'user_id' => $petugas->id,
            'measurement_date' => now()->toDateString(),
            'category' => 'dewasa',
            'status_bmi' => 'Obesitas',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/admin/reports/send-email', [
            'period' => 'weekly',
            'audience' => 'all',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.sent_admins', 1)
            ->assertJsonPath('data.sent_petugas', 1);

        Notification::assertSentTo($admin, PeriodicReportNotification::class);
        Notification::assertSentTo($petugas, PeriodicReportNotification::class);
    }
}
