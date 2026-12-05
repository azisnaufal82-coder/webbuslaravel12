<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Pengirim pesan WhatsApp. Driver diatur di config/busticket.php (log | fonnte | off). */
class WhatsApp
{
    /** 0812-3456-7890 / +62812… / 62812… → 628123456789 */
    public static function normalisasi(?string $nomor): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);
        if ($angka === '') {
            return null;
        }
        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }

        return preg_match('/^628\d{7,12}$/', $angka) ? $angka : null;
    }

    public function kirim(?string $nomor, string $pesan): bool
    {
        $tujuan = static::normalisasi($nomor);
        $driver = config('busticket.wa.driver');

        if (! $tujuan || $driver === 'off') {
            return false;
        }

        if ($driver === 'log') {
            Log::info("[WA ke {$tujuan}] {$pesan}");

            return true;
        }

        if ($driver === 'fonnte') {
            $token = config('busticket.wa.token');
            if (! $token) {
                Log::warning('WA_DRIVER=fonnte tetapi WA_TOKEN kosong; pesan WA tidak dikirim.');

                return false;
            }

            $res = Http::asForm()->timeout(10)
                ->withHeaders(['Authorization' => $token])
                ->post(config('busticket.wa.url'), ['target' => $tujuan, 'message' => $pesan, 'countryCode' => '62']);

            if (! $res->successful() || $res->json('status') === false) {
                Log::warning('Gagal kirim WA ke ' . $tujuan . ': HTTP ' . $res->status() . ' ' . mb_substr($res->body(), 0, 200));

                return false;
            }

            return true;
        }

        Log::warning("WA_DRIVER '{$driver}' tidak dikenal; pesan WA tidak dikirim.");

        return false;
    }
}
