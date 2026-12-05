<?php

namespace App\Http\Middleware;

use App\Services\Pemesanan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Melepas kursi dari pemesanan yang lewat batas bayar SESUDAH halaman terkirim ke pengunjung
 * (tidak menambah waktu tunggu). Membuat cron tidak wajib; jika cron dipasang, keduanya aman berjalan bersama.
 */
class RapikanPemesanan
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            Pemesanan::rapikanBerkala();
        } catch (\Throwable $e) {
            report($e); // jangan pernah membuat halaman pengunjung gagal karena tugas bersih-bersih
        }
    }
}
