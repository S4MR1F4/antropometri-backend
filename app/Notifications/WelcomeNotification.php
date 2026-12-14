<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeNotification extends Notification
{
    public function __construct()
    {
        //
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
        return (new MailMessage)
            ->subject('Selamat Datang di Antropometri Indonesia')
            ->markdown('emails.welcome', [
                'userName' => $notifiable->name ?? 'Petugas',
                'userEmail' => $notifiable->email ?? '-',
                'userRole' => $notifiable->role ?? 'petugas',
                'registeredAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'loginUrl' => MobileLink::url('/login'),
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Selamat Datang di Antropometri Indonesia',
            'message' => 'Akun Anda aktif dan siap digunakan untuk pemantauan status gizi secara online maupun offline.',
            'type' => 'welcome',
            'severity' => 'success',
            'is_critical' => false,
            'details' => [
                'Nama Akun' => $notifiable->name ?? '-',
                'Email' => $notifiable->email ?? '-',
                'Peran' => ucfirst((string) ($notifiable->role ?? 'petugas')),
            ],
        ];
    }
}
