<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Kabar ke pemesan: pesanan dibuat, lunas, dibatalkan, atau kedaluwarsa — lewat email dan WhatsApp. */
class StatusPemesanan extends Notification
{
    public const DIBUAT = 'dibuat';
    public const LUNAS = 'lunas';
    public const DIBATALKAN = 'dibatalkan';
    public const KEDALUWARSA = 'kedaluwarsa';

    public function __construct(public Booking $booking, public string $jenis)
    {
    }

    public function via(object $notifiable): array
    {
        $saluran = [];
        if ($notifiable->email) {
            $saluran[] = 'mail';
        }
        if (config('busticket.wa.driver') !== 'off' && $this->nomorWhatsApp($notifiable)) {
            $saluran[] = WhatsAppChannel::class;
        }

        return $saluran;
    }

    public function nomorWhatsApp(object $notifiable): ?string
    {
        return $this->booking->passenger_phone ?: $notifiable->phone;
    }

    public function judul(): string
    {
        return [
            self::DIBUAT => 'Selesaikan pembayaran',
            self::LUNAS => 'Pembayaran diterima — e-tiket Anda',
            self::DIBATALKAN => 'Pemesanan dibatalkan',
            self::KEDALUWARSA => 'Pemesanan kedaluwarsa',
        ][$this->jenis] . ' (' . $this->booking->booking_code . ')';
    }

    private function ringkasan(): array
    {
        $b = $this->booking;
        $s = $b->schedule;

        return [
            'Kode booking: ' . $b->booking_code,
            'Rute: ' . $s->route->origin . ' → ' . $s->route->destination,
            'Berangkat: ' . $s->departure_time->translatedFormat('l, d M Y H:i') . ' WIB',
            'Bus: ' . $s->bus->name . ' (' . $s->bus->bus_class . ')',
            'Kursi: ' . ($b->nomorKursi() ?: $b->num_of_seats),
            'Total: Rp ' . number_format($b->total_price, 0, ',', '.'),
        ];
    }

    private function kalimatUtama(): string
    {
        $b = $this->booking;

        return [
            self::DIBUAT => 'Kursi Anda sudah ditahan. Transfer Rp ' . number_format($b->total_price, 0, ',', '.')
                . ' ke ' . config('busticket.bank.nama') . ' ' . config('busticket.bank.nomor') . ' a.n. ' . config('busticket.bank.atas_nama')
                . ', lalu unggah bukti transfer sebelum ' . $b->expires_at?->format('H:i') . ' WIB. Lewat dari itu kursi dilepas otomatis.',
            self::LUNAS => 'Pembayaran Anda sudah dikonfirmasi. Tunjukkan e-tiket (kode booking) kepada petugas saat naik bus.',
            self::DIBATALKAN => 'Pemesanan Anda dibatalkan dan kursinya sudah dilepas. Jika merasa tidak membatalkan, hubungi kami.',
            self::KEDALUWARSA => 'Batas waktu pembayaran sudah lewat, jadi kursi dilepas. Silakan pesan ulang jika masih ingin berangkat.',
        ][$this->jenis];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pesan = (new MailMessage)
            ->subject($this->judul())
            ->greeting('Halo, ' . ($this->booking->passenger_name ?: $notifiable->name) . '!')
            ->line($this->kalimatUtama());

        foreach ($this->ringkasan() as $baris) {
            $pesan->line($baris);
        }

        return $pesan
            ->action('Lihat pemesanan', route('user.bookings.show', $this->booking))
            ->salutation('Salam, ' . config('app.name'));
    }

    public function toWhatsApp(object $notifiable): string
    {
        return '*' . config('app.name') . ' — ' . $this->judul() . "*\n\n"
            . $this->kalimatUtama() . "\n\n"
            . implode("\n", $this->ringkasan()) . "\n\n"
            . route('user.bookings.show', $this->booking);
    }
}
