<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Kabar ke admin: ada bukti transfer baru yang perlu diverifikasi. */
class BuktiTransferMasuk extends Notification
{
    public function __construct(public Booking $booking)
    {
    }

    public function via(object $notifiable): array
    {
        return $notifiable->email ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;

        return (new MailMessage)
            ->subject('Bukti transfer baru: ' . $b->booking_code)
            ->line(($b->passenger_name ?: $b->user->name) . ' mengunggah bukti transfer Rp ' . number_format($b->total_price, 0, ',', '.') . '.')
            ->line('Rute: ' . $b->schedule->route->origin . ' → ' . $b->schedule->route->destination . ', berangkat ' . $b->schedule->departure_time->format('d M Y H:i'))
            ->action('Verifikasi pembayaran', route('admin.bookings.show', $b));
    }
}
