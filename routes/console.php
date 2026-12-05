<?php

use App\Services\Pemesanan;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lepas kursi dari pemesanan yang tidak dibayar sampai batas waktu.
// Di server: cron `* * * * * php /path/ke/proyek/artisan schedule:run >> /dev/null 2>&1`.
Artisan::command('pemesanan:lepas-kedaluwarsa', function () {
    $n = Pemesanan::lepasKedaluwarsa();
    $this->info("{$n} pemesanan kedaluwarsa dibatalkan, kursinya dilepas.");
})->purpose('Batalkan pemesanan yang lewat batas waktu bayar');

Schedule::command('pemesanan:lepas-kedaluwarsa')->everyMinute()->withoutOverlapping();
