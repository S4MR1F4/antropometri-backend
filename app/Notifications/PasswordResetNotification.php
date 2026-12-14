<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetNotification extends Notification
{
    public function __construct(
        public string $newPassword,
        public ?string $adminName = null
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $adminLabel = $this->adminName ?: 'Administrator Sistem';

        return (new MailMessage)
            ->subject('Kata Sandi Akun Diatur Ulang oleh Administrator - Antropometri')
            ->markdown('emails.admin-password-reset', [
                'userName' => $notifiable->name ?? 'Pengguna',
                'userEmail' => $notifiable->email ?? '-',
                'newPassword' => $this->newPassword,
                'adminName' => $adminLabel,
                'resetAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'loginUrl' => MobileLink::url('/login', ['reset' => 'success']),
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $adminLabel = $this->adminName ?: 'Administrator Sistem';

        return [
            'title' => 'Kata Sandi Diatur Ulang oleh Admin',
            'message' => "Kata sandi akun Anda telah diatur ulang oleh {$adminLabel}. Segera ubah kata sandi melalui menu Profil demi keamanan.",
            'type' => 'security',
            'severity' => 'warning',
            'is_critical' => false,
            'details' => [
                'Diatur Ulang Oleh' => $adminLabel,
                'Waktu' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
            ],
        ];
    }
}
