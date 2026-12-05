<?php

// Pengaturan khusus aplikasi tiket bus. Isi lewat .env (lihat .env.example), jangan ditulis langsung di kode.
return [
    'bank' => [
        'nama' => env('BANK_NAMA', 'BCA'),
        'nomor' => env('BANK_NOMOR', '1234567890'),
        'atas_nama' => env('BANK_ATAS_NAMA', 'PT BusTicket Indonesia'),
    ],
];
