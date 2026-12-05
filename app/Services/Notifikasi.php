<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BuktiTransferMasuk;
use App\Notifications\StatusPemesanan;

/**
 * Mengirim notifikasi SESUDAH halaman terkirim ke pengunjung (tidak memperlambat klik "Pesan"),
 * dan tanpa queue worker. Gagal kirim email/WA tidak pernah membatalkan pemesanan — hanya dicatat di log.
 */
class Notifikasi
{
    public static function statusPemesanan(int $bookingId, string $jenis): void
    {
        static::nanti(function () use ($bookingId, $jenis) {
            $b = Booking::with(['user', 'schedule.bus', 'schedule.route', 'seats'])->find($bookingId);
            $b?->user?->notify(new StatusPemesanan($b, $jenis));
        });
    }

    public static function buktiTransferMasuk(int $bookingId): void
    {
        static::nanti(function () use ($bookingId) {
            $b = Booking::with(['user', 'schedule.route'])->find($bookingId);
            if ($b) {
                User::where('role', 'admin')->get()->each->notify(new BuktiTransferMasuk($b));
            }
        });
    }

    private static function nanti(\Closure $kerja): void
    {
        $aman = function () use ($kerja) {
            try {
                $kerja();
            } catch (\Throwable $e) {
                report($e);
            }
        };

        // Perintah artisan/tes: tidak ada pengunjung yang menunggu → langsung. Web: sesudah respons terkirim.
        app()->runningInConsole() ? $aman() : app()->terminating($aman);
    }
}
