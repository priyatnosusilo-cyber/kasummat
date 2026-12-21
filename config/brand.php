<?php

// Branding terpusat KasUmmat. Semua tampilan merek (kaki sidebar, kaki kuitansi,
// halaman masuk, halaman utama) membaca dari sini. Jangan tulis nama merek langsung di view.
return [
    'nama' => 'KasUmmat',
    'tagline' => 'Menjaga Amanah, Menguatkan Kepercayaan.',
    'didukung' => 'Didukung oleh',

    // Kontak publik di halaman utama. Nomor WhatsApp dalam format internasional tanpa tanda plus.
    'wa' => env('KONTAK_WA', '6287700121562'),
    'wa_tampil' => env('KONTAK_WA_TAMPIL', '0877 0012 1562'),
    'email' => env('KONTAK_EMAIL', 'priyatnosusilomm@gmail.com'),
];
