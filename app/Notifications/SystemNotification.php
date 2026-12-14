<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemNotification extends Notification
{
    protected string $title;
    protected string $message;
    protected array $meta;

    public function __construct(string $title, string $message, array $meta = [])
    {
        $this->title = $title;
        $this->message = $message;
        $this->meta = $meta;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        // Only send email for critical clinical alerts or when explicitly flagged,
        // preventing email inbox spam on routine normal records.
        if (!empty($this->meta['is_critical']) || !empty($this->meta['send_mail'])) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $isCritical = !empty($this->meta['is_critical']);
        $actionUrl = $this->meta['action_url']
            ?? $this->meta['card_url']
            ?? (isset($this->meta['measurement_id'])
                ? MobileLink::url('/measurements/' . $this->meta['measurement_id'], [
                    'subject_id' => $this->meta['subject_id'] ?? null,
                ])
                : MobileLink::url('/notifications'));

        $actionLabel = $this->meta['action_label']
            ?? (isset($this->meta['card_url'])
                ? 'Lihat Kartu Pasien & Riwayat Lengkap'
                : 'Buka di Aplikasi Antropometri');

        $mail = (new MailMessage)
            ->subject($this->title)
            ->markdown('emails.clinical-notification', [
                'title' => $this->title,
                'recipientName' => $notifiable->name ?? 'Petugas',
                'isCritical' => $isCritical,
                'bodyMessage' => $this->message,
                'details' => $this->meta['details'] ?? [],
                'recommendation' => $this->meta['recommendation'] ?? null,
                'actionUrl' => $actionUrl,
                'actionLabel' => $actionLabel,
                'sentAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        if ($isCritical) {
            $mail->error();
        }

        return $mail;
    }

    /**
     * Get the array representation of the notification (stored in database for mobile/web).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $isCritical = !empty($this->meta['is_critical']);

        return [
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->meta['type'] ?? ($isCritical ? 'clinical_alert' : 'measurement_saved'),
            'severity' => $this->meta['severity'] ?? ($isCritical ? 'critical' : 'info'),
            'is_critical' => $isCritical,
            'category' => $this->meta['category'] ?? null,
            'primary_status' => $this->meta['primary_status'] ?? null,
            'measurement_id' => $this->meta['measurement_id'] ?? null,
            'subject_id' => $this->meta['subject_id'] ?? null,
            'subject_name' => $this->meta['subject_name'] ?? null,
            'petugas_name' => $this->meta['petugas_name'] ?? null,
            'measured_at' => $this->meta['measured_at'] ?? null,
            'card_url' => $this->meta['card_url'] ?? null,
            'details' => $this->meta['details'] ?? null,
            'recommendation' => $this->meta['recommendation'] ?? null,
        ];
    }
}
