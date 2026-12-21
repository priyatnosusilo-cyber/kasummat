<?php

// Saklar pendaftaran lembaga. Saat trial di server, bisa ditutup dengan PENDAFTARAN_TERBUKA=false.
return [
    'terbuka' => (bool) env('PENDAFTARAN_TERBUKA', true),
];
