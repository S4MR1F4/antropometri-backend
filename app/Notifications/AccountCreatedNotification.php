<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountCreatedNotification extends Notification
{
    public function __construct(
        public ?string $initialPassword = null,
        public ?string $adminName = null
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $adminLabel = $this->adminName ?: 'Administrator Sistem';

        return (new MailMessage)
            ->subject('Akun Antropometri Anda Telah Aktif')
            ->markdown('emails.account-created', [
                'userName' => $notifiable->name ?? 'Petugas',
                'userEmail' => $notifiable->email ?? '-',
                'userRole' => $notifiable->role ?? 'petugas',
                'adminName' => $adminLabel,
                'initialPassword' => $this->initialPassword,
                'createdAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
                'loginUrl' => MobileLink::url('/login'),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $adminLabel = $this->adminName ?: 'Administrator Sistem';

        return [
            'title' => 'Akun Antropometri Telah Diaktifkan',
            'message' => "Akun Anda dibuat oleh {$adminLabel}. Segera ubah kata sandi awal melalui menu Profil demi keamanan.",
            'type' => 'welcome',
            'severity' => 'success',
            'is_critical' => false,
            'details' => [
                'Nama Akun' => $notifiable->name ?? '-',
                'Email' => $notifiable->email ?? '-',
                'Peran' => ucfirst((string) ($notifiable->role ?? 'petugas')),
                'Dibuat Oleh' => $adminLabel,
            ],
        ];
    }
}
