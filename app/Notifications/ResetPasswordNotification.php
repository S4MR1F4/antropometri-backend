<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public string $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $expiresMinutes = (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);

        return (new MailMessage)
            ->subject('Kode Pemulihan Kata Sandi - Antropometri Indonesia')
            ->markdown('emails.reset-password', [
                'userName' => $notifiable->name ?? 'Pengguna',
                'userEmail' => $notifiable->email ?? '-',
                'token' => $this->token,
                'expiresMinutes' => $expiresMinutes,
                'requestedAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'resetUrl' => MobileLink::url('/password/reset/' . $this->token, [
                    'email' => $notifiable->email,
                ]),
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
