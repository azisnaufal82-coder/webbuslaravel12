<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Notifications\StatusPemesanan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Aturan bersama pemesanan: melepas kursi (batal/kedaluwarsa) dipakai user, admin, dan jadwal otomatis. */
class Pemesanan
{
    /**
     * Pemesanan yang belum dibayar (tanpa bukti transfer) dan lewat batas waktu → dibatalkan, kursinya dilepas,
     * pemesan diberi kabar. Baris dikunci, jadi dua proses yang berjalan bersamaan tidak memproses (dan mengabari) dobel.
     * @return int jumlah pemesanan yang dibatalkan
     */
    public static function lepasKedaluwarsa(?int $scheduleId = null): int
    {
        $ids = DB::transaction(function () use ($scheduleId) {
            $ids = Booking::query()
                ->where('status', Booking::PENDING)
                ->whereNull('payment_proof')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->when($scheduleId, fn ($q) => $q->where('schedule_id', $scheduleId))
                ->lockForUpdate()
                ->pluck('id');

            if ($ids->isNotEmpty()) {
                BookingSeat::whereIn('booking_id', $ids)->delete();
                Booking::whereIn('id', $ids)->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
            }

            return $ids;
        });

        foreach ($ids as $id) {
            Notifikasi::statusPemesanan($id, StatusPemesanan::KEDALUWARSA);
        }

        return $ids->count();
    }

    /**
     * Pengganti cron: dipanggil sesudah setiap request, tapi paling sering sekali per menit
     * (kunci di cache), jadi hosting tanpa cron pun status pemesanan tetap rapi.
     */
    public static function rapikanBerkala(): int
    {
        if (! Cache::add('pemesanan:rapikan', true, 60)) {
            return 0;
        }

        return static::lepasKedaluwarsa();
    }

    public static function batalkan(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->seats()->delete();
            $booking->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
        });

        Notifikasi::statusPemesanan($booking->id, StatusPemesanan::DIBATALKAN);
    }

    public static function konfirmasi(Booking $booking): void
    {
        $booking->update(['status' => Booking::CONFIRMED, 'paid_at' => now(), 'payment_method' => $booking->payment_method ?: 'transfer']);

        Notifikasi::statusPemesanan($booking->id, StatusPemesanan::LUNAS);
    }
}
