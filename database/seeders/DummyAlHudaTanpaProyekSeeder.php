<?php

declare(strict_types=1);

namespace Database\Seeders;

/**
 * Sama dengan DummyAlHudaSeeder, tetapi tanpa data proyek (proyek kurban dan pemakaian titipan qurban untuk proyek).
 * Dipakai untuk server uji, sehingga proyek dibuat sendiri oleh pengguna.
 */
class DummyAlHudaTanpaProyekSeeder extends DummyAlHudaSeeder
{
    protected bool $sertakanProyek = false;
}
