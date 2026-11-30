<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Surat berisi tautan untuk mengganti kata sandi.
 */
class PemulihanSandi extends Notification
{
    public function __construct(
        private string $tautan,
        private int $menit
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pemulihan Kata Sandi SHIRUBE')
            ->greeting('Halo!')
            ->line(
                'Kami menerima permintaan penggantian kata sandi '
                    . 'untuk akun SHIRUBE-mu.'
            )
            ->action('Ganti Kata Sandi', $this->tautan)
            ->line(
                'Tautan ini berlaku ' . $this->menit . ' menit.'
            )
            ->line(
                'Kalau kamu tidak merasa meminta ini, abaikan saja '
                    . 'surat ini. Kata sandimu tidak berubah.'
            )
            ->salutation('Salam, Tim SHIRUBE');
    }
}
