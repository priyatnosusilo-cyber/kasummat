<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku kas {{ $periode }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0b2a38; }
        h1 { font-size: 16px; margin: 0 0 2px; color: #0a4d68; }
        h2 { font-size: 12px; margin: 16px 0 6px; color: #0a4d68; border-bottom: 1px solid #d5e6ec; padding-bottom: 3px; }
        .sub { color: #5b7480; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 5px; border-bottom: 0.5px solid #d5e6ec; text-align: left; vertical-align: top; }
        th { font-size: 9px; text-transform: uppercase; letter-spacing: 0.04em; color: #5b7480; }
        .kanan { text-align: right; white-space: nowrap; }
        .rapat { white-space: nowrap; }
        .ringkas td { font-size: 11px; }
        .tebal { font-weight: bold; }
        .kaki { margin-top: 18px; font-size: 8px; color: #5b7480; border-top: 0.5px solid #d5e6ec; padding-top: 4px; }
    </style>
</head>
<body>
    @include('laporan._kop')
    <div class="sub">Laporan buku kas · {{ $periode }}</div>

    <h2>Ringkasan</h2>
    <table class="ringkas">
        <tr><td>Saldo awal</td><td class="kanan">{{ $rupiah($rekap['saldo_awal']) }}</td></tr>
        <tr><td>Penerimaan</td><td class="kanan">{{ $rupiah($rekap['masuk']) }}</td></tr>
        <tr><td>Penggunaan</td><td class="kanan">{{ $rupiah($rekap['keluar']) }}</td></tr>
        @if ($rekap['pinjaman'] !== 0)
            <tr><td>Pinjaman dan talangan (bersih)</td><td class="kanan">{{ ($rekap['pinjaman'] < 0 ? '- ' : '').$rupiah(abs($rekap['pinjaman'])) }}</td></tr>
        @endif
        <tr><td class="tebal">Saldo akhir</td><td class="kanan tebal">{{ $rupiah($rekap['saldo_akhir']) }}</td></tr>
    </table>

    <h2>Transaksi</h2>
    @if ($transaksi->isEmpty())
        <p>Belum ada transaksi di periode ini.</p>
    @else
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Uraian</th><th>Kategori</th><th>Akun</th><th class="kanan">Masuk</th><th class="kanan">Keluar</th></tr>
            </thead>
            <tbody>
            @foreach ($transaksi as $t)
                <tr>
                    <td class="rapat">{{ $t->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $t->uraian }}</td>
                    <td class="rapat">{{ $t->kategori?->nama ?? '—' }}</td>
                    <td class="rapat">{{ $t->akun->nama }}</td>
                    <td class="kanan">{{ $t->jenis === 'masuk' ? $rupiah($t->jumlah) : '' }}</td>
                    <td class="kanan">{{ $t->jenis === 'keluar' ? $rupiah($t->jumlah) : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Rincian per kategori</h2>
    @if (empty($rekap['per_kategori']))
        <p>Belum ada rincian kategori.</p>
    @else
        <table>
            <thead><tr><th>Kategori</th><th>Jenis</th><th class="kanan">Jumlah</th></tr></thead>
            <tbody>
            @foreach ($rekap['per_kategori'] as $k)
                <tr><td>{{ $k['kategori'] }}</td><td>{{ $k['jenis'] === 'masuk' ? 'Masuk' : 'Keluar' }}</td><td class="kanan">{{ $rupiah($k['total']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Saldo per akun (akhir periode)</h2>
    <table>
        <thead><tr><th>Akun</th><th>Jenis</th><th class="kanan">Saldo</th></tr></thead>
        <tbody>
        @foreach ($akun as $a)
            <tr><td>{{ $a->nama }}</td><td>{{ $a->jenis === 'bank' ? 'Bank' : 'Kas tunai' }}</td><td class="kanan">{{ $rupiah($saldoAkun[$a->id]) }}</td></tr>
        @endforeach
        </tbody>
    </table>

    @if ($arusPinjaman->isNotEmpty())
        <h2>Pinjaman dan talangan (bukan penerimaan atau penggunaan)</h2>
        <table>
            <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Nama</th><th>Catatan</th><th class="kanan">Jumlah</th></tr></thead>
            <tbody>
            @foreach ($arusPinjaman as $p)
                <tr><td class="rapat">{{ $p['tanggal']->format('d/m/Y') }}</td><td>{{ $p['jenis'] }}</td><td>{{ $p['nama'] }}</td><td>{{ $p['catatan'] }}</td><td class="kanan">{{ ($p['nilai'] < 0 ? '- ' : '+ ').$rupiah(abs($p['nilai'])) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($pindah->isNotEmpty())
        <h2>Pindah dana antar pos dan proyek (bukan penerimaan atau penggunaan)</h2>
        <table>
            <thead><tr><th>Tanggal</th><th>Dari</th><th>Ke</th><th>Alasan</th><th class="kanan">Jumlah</th></tr></thead>
            <tbody>
            @foreach ($pindah as $p)
                <tr><td class="rapat">{{ $p->tanggal->format('d/m/Y') }}</td><td>{{ $p->namaDari() }}</td><td>{{ $p->namaKe() }}</td><td>{{ $p->alasan }}</td><td class="kanan">{{ $rupiah($p->jumlah) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($mutasi->isNotEmpty())
        <h2>Pindah antar akun (total kas tidak berubah)</h2>
        <table>
            <thead><tr><th>Tanggal</th><th>Dari akun</th><th>Ke akun</th><th>Catatan</th><th class="kanan">Jumlah</th></tr></thead>
            <tbody>
            @foreach ($mutasi as $m)
                <tr><td class="rapat">{{ $m->tanggal->format('d/m/Y') }}</td><td>{{ $m->dari->nama }}</td><td>{{ $m->ke->nama }}</td><td>{{ $m->catatan }}</td><td class="kanan">{{ $rupiah($m->jumlah) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($sisaPinjaman['utang'] > 0)
        <p style="margin-top:10px"><b>Catatan:</b> saldo kas di atas sudah termasuk dana talangan yang wajib dikembalikan. Sisa utang talangan per tanggal cetak: <b>{{ $rupiah($sisaPinjaman['utang']) }}</b>.</p>
    @endif

    @if ($saldoUnit !== [])
        <h2>Saldo per pos sub lembaga (akhir periode)</h2>
        <table>
            <thead><tr><th>Pos</th><th class="kanan">Saldo</th></tr></thead>
            <tbody>
            @foreach ($saldoUnit as $b)
                <tr><td>{{ $b['nama'] }}</td><td class="kanan">{{ $rupiah($b['saldo']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @include('laporan._kaki', ['dicetakKaki' => 'Dicetak '.now()->translatedFormat('d F Y H:i')])
</body>
</html>
