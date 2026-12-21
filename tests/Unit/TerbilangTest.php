<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Terbilang;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    public function test_angka_dasar_dan_belasan(): void
    {
        $this->assertSame('nol rupiah', Terbilang::rupiah(0));
        $this->assertSame('satu rupiah', Terbilang::rupiah(1));
        $this->assertSame('sebelas rupiah', Terbilang::rupiah(11));
        $this->assertSame('dua belas rupiah', Terbilang::rupiah(12));
        $this->assertSame('dua puluh satu rupiah', Terbilang::rupiah(21));
    }

    public function test_ratusan_ribuan_dan_jutaan(): void
    {
        $this->assertSame('seratus rupiah', Terbilang::rupiah(100));
        $this->assertSame('seribu rupiah', Terbilang::rupiah(1000));
        $this->assertSame('lima ratus ribu rupiah', Terbilang::rupiah(500000));
        $this->assertSame('satu juta lima ratus ribu rupiah', Terbilang::rupiah(1500000));
        $this->assertSame('sepuluh juta rupiah', Terbilang::rupiah(10000000));
    }
}
