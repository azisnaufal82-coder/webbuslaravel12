<?php

namespace App\Notifications\Channels;

use App\Services\WhatsApp;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    public function __construct(private WhatsApp $wa)
    {
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp') || ! method_exists($notification, 'nomorWhatsApp')) {
            return;
        }

        $this->wa->kirim($notification->nomorWhatsApp($notifiable), $notification->toWhatsApp($notifiable));
    }
}
