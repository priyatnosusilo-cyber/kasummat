<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu {{ $p->jenis === 'talangan' ? 'utang' : 'piutang' }} {{ $p->nama }}</title>
    @include('laporan._gaya')
</head>
<body>
    @include('laporan._kop', ['namaUnit' => $p->unit?->nama])
    @php
        $talangan = $p->jenis === 'talangan';
        $dibayar = $p->dibayar();
        $ikhlas = $p->diikhlaskan();
        $sisa = $p->sisa();
        $target = $p->targetSampaiKini();
    @endphp
    <div class="sub">Kartu {{ $talangan ? 'utang (dana talangan)' : 'piutang (kas dipinjamkan)' }} · nomor {{ str_pad((string) $p->id, 4, '0', STR_PAD_LEFT) }} · dicetak {{ $dicetak }}</div>

    <h2>Keterangan</h2>
    <table class="ringkas">
        <tr><td>{{ $talangan ? 'Pemberi talangan' : 'Peminjam' }}</td><td class="kanan tebal">{{ $p->nama }}</td></tr>
        <tr><td>Tanggal diterima</td><td class="kanan">{{ $p->tanggal->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Jumlah pokok</td><td class="kanan tebal">{{ $rupiah($p->jumlah) }}</td></tr>
        <tr><td>Masuk ke akun</td><td class="kanan">{{ $p->akun?->nama }}{{ $p->unit ? ' · pos '.$p->unit->nama : '' }}</td></tr>
        @foreach ($p->alokasi as $a)
            <tr><td>Dialokasikan ke</td><td class="kanan">Proyek {{ $a->keProyek?->nama }} · {{ $rupiah($a->jumlah) }}</td></tr>
        @endforeach
        @if ($p->rencana_selesai)<tr><td>Rencana lunas</td><td class="kanan">{{ $p->rencana_selesai->translatedFormat('d F Y') }}</td></tr>@endif
        @if ($p->cicilan_bulanan)<tr><td>Rencana cicilan</td><td class="kanan">{{ $rupiah($p->cicilan_bulanan) }} per bulan</td></tr>@endif
        <tr><td>Akad tertulis</td><td class="kanan">{{ $p->akad_path ? 'Ada, tersimpan di aplikasi' : 'Belum diunggah' }}</td></tr>
        @if ($p->catatan)<tr><td>Catatan</td><td class="kanan">{{ $p->catatan }}</td></tr>@endif
    </table>

    <h2>Posisi</h2>
    <table class="ringkas">
        <tr><td>Sudah {{ $talangan ? 'dibayar' : 'dikembalikan' }}</td><td class="kanan">{{ $rupiah($dibayar) }}</td></tr>
        @if ($ikhlas > 0)<tr><td>Diikhlaskan pemberi (menjadi sumbangan, tanpa uang keluar)</td><td class="kanan">{{ $rupiah($ikhlas) }}</td></tr>@endif
        @if ($target !== null)<tr><td>Semestinya sudah dibayar menurut rencana</td><td class="kanan">{{ $rupiah($target) }}</td></tr>@endif
        <tr><td class="tebal">Sisa {{ $talangan ? 'utang' : 'piutang' }} per {{ now()->translatedFormat('d F Y') }}</td><td class="kanan tebal">{{ $rupiah($sisa) }}</td></tr>
    </table>

    <h2>Riwayat</h2>
    @if ($p->bayar->isEmpty())
        <p>Belum ada pembayaran.</p>
    @else
        <table>
            <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Akun</th><th class="kanan">Jumlah</th></tr></thead>
            <tbody>
            @foreach ($p->bayar as $b)
                <tr>
                    <td>{{ $b->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $b->diikhlaskan() ? 'Diikhlaskan' : ($talangan ? 'Pembayaran' : 'Pengembalian') }}{{ $b->catatan ? ' · '.$b->catatan : '' }}</td>
                    <td>{{ $b->akun?->nama ?? '—' }}</td>
                    <td class="kanan">{{ $rupiah($b->jumlah) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <p style="margin-top:14px">Dengan ini kedua pihak menyatakan bahwa catatan di atas sesuai dengan keadaan per tanggal cetak.</p>
    <table style="width:100%;margin-top:10px;border:0">
        <tr>
            <td style="border:0;width:33%;text-align:center;vertical-align:top">{{ $talangan ? 'Pemberi talangan' : 'Peminjam' }}<br><br><br><br>( {{ $p->nama }} )</td>
            <td style="border:0;width:33%;text-align:center;vertical-align:top">Bendahara<br><br><br><br>( ........................ )</td>
            <td style="border:0;width:33%;text-align:center;vertical-align:top">Ketua<br><br><br><br>( ........................ )</td>
        </tr>
    </table>

    @include('laporan._kaki')
</body>
</html>
