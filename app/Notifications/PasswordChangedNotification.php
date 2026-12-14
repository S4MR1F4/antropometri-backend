<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    public function __construct(
        public string $methodLabel = 'Menu Ubah Kata Sandi',
        public ?string $ipAddress = null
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
        return (new MailMessage)
            ->subject('Peringatan Keamanan: Kata Sandi Akun Diperbarui - Antropometri')
            ->markdown('emails.password-changed', [
                'userName' => $notifiable->name ?? 'Pengguna',
                'userEmail' => $notifiable->email ?? '-',
                'methodLabel' => $this->methodLabel,
                'ipAddress' => $this->ipAddress,
                'changedAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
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
        $changedAt = now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';

        return [
            'title' => 'Kata Sandi Akun Diperbarui',
            'message' => "Kata sandi akun Anda berhasil diubah melalui {$this->methodLabel} pada {$changedAt}.",
            'type' => 'security',
            'severity' => 'info',
            'is_critical' => false,
            'details' => array_filter([
                'Metode' => $this->methodLabel,
                'Waktu Perubahan' => $changedAt,
                'Alamat IP' => $this->ipAddress,
            ]),
        ];
    }
}
