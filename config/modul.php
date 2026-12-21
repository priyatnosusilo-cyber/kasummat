<?php

// Katalog modul KasUmmat. Kode mengikuti blueprint (bagian 5).
// 'wajib'    : selalu aktif, tidak bisa dimatikan.
// 'syarat'   : modul yang harus aktif lebih dulu.
// 'tahap'    : tahap rilis di blueprint (1 = MVP).
// 'bawaan'   : aktif saat lembaga baru didaftarkan.
// 'tersedia' : fiturnya sudah dibuat, sehingga bisa dinyalakan di layar pengaturan.
return [
    'inti' => [
        'nama' => 'Inti (profil, pengguna, peran)',
        'wajib' => true,
        'syarat' => [],
        'tahap' => 1,
        'bawaan' => true,
        'tersedia' => true,
    ],
    'B1' => [
        'nama' => 'Laporan kas',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 1,
        'bawaan' => true,
        'tersedia' => true,
    ],
    'B2' => [
        'nama' => 'Kuitansi infaq dan sedekah',
        'wajib' => false,
        'syarat' => ['B1'],
        'tahap' => 1,
        'bawaan' => true,
        'tersedia' => true,
    ],
    'D1' => [
        'nama' => 'Kalender ormas (KHGT)',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 1,
        'bawaan' => true,
        'tersedia' => true,
    ],
    'A1' => [
        'nama' => 'Jadwal imam, muadzin, dan khatib Jumat',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 2,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'C1' => [
        'nama' => 'Struktur takmir',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 3,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'D2' => [
        'nama' => 'Kalender umum (libur dan hari besar)',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 3,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'B4' => [
        'nama' => 'Proyek (kantong dana)',
        'wajib' => false,
        'syarat' => ['B1'],
        'tahap' => 2,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'B3' => [
        'nama' => 'Tabungan qurban (titipan)',
        'wajib' => false,
        'syarat' => ['B1'],
        'tahap' => 3,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'C2' => [
        'nama' => 'Ringkasan rapat',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 3,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'C3' => [
        'nama' => 'Daftar aset',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 3,
        'bawaan' => false,
        'tersedia' => true,
    ],
    'E1' => [
        'nama' => 'Data santri dan guru (TPQ)',
        'wajib' => false,
        'syarat' => [],
        'tahap' => 2,
        'bawaan' => false,
        'tersedia' => true,
    ],
];
