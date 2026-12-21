<?php

// Pengaturan kalender KHGT.
return [
    // Baris tambahan tabel KHGT, format "YYYY-MM-DD = TAHUN_HIJRIAH BULAN_HIJRIAH" (satu baris satu bulan).
    // Dipakai untuk memperpanjang tabel setelah 11 April 2032 tanpa mengubah kode.
    'khgt_tambahan' => env('KALENDER_KHGT_TAMBAHAN', ''),
];
