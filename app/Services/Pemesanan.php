<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use Illuminate\Support\Facades\DB;

/** Aturan bersama pemesanan: melepas kursi (batal/kedaluwarsa) dipakai user, admin, dan jadwal otomatis. */
class Pemesanan
{
    /**
     * Pemesanan yang belum dibayar (tanpa bukti transfer) dan lewat batas waktu → dibatalkan, kursinya dilepas.
     * @return int jumlah pemesanan yang dibatalkan
     */
    public static function lepasKedaluwarsa(?int $scheduleId = null): int
    {
        $ids = Booking::query()
            ->where('status', Booking::PENDING)
            ->whereNull('payment_proof')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->when($scheduleId, fn ($q) => $q->where('schedule_id', $scheduleId))
            ->pluck('id');

        if ($ids->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($ids) {
            BookingSeat::whereIn('booking_id', $ids)->delete();
            Booking::whereIn('id', $ids)->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
        });

        return $ids->count();
    }

    public static function batalkan(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $booking->seats()->delete();
            $booking->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
        });
    }

    public static function konfirmasi(Booking $booking): void
    {
        $booking->update(['status' => Booking::CONFIRMED, 'paid_at' => now(), 'payment_method' => $booking->payment_method ?: 'transfer']);
    }
}
