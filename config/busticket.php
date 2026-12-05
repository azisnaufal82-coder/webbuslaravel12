<?php

// Pengaturan khusus aplikasi tiket bus. Isi lewat .env (lihat .env.example), jangan ditulis langsung di kode.
return [
    'bank' => [
        'nama' => env('BANK_NAMA', 'BCA'),
        'nomor' => env('BANK_NOMOR', '1234567890'),
        'atas_nama' => env('BANK_ATAS_NAMA', 'PT BusTicket Indonesia'),
    ],

    // Notifikasi WhatsApp.
    //   log    = tidak mengirim, hanya dicatat di storage/logs (aman untuk uji/demo, gratis)
    //   fonnte = kirim lewat api.fonnte.com (butuh token dari dashboard Fonnte)
    //   off    = matikan notifikasi WA
    'wa' => [
        'driver' => env('WA_DRIVER', 'log'),
        'token' => env('WA_TOKEN'),
        'url' => env('WA_URL', 'https://api.fonnte.com/send'),
    ],
];
