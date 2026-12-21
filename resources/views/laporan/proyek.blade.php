<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan proyek {{ $proyek->nama }}</title>
    @include('laporan._gaya')
</head>
<body>
    @include('laporan._kop', ['namaUnit' => ($proyek->unit_id ?? null) ? \App\Models\Unit::query()->whereKey($proyek->unit_id)->value('nama') : null])
    <div class="sub">Laporan proyek · {{ $proyek->nama }} · {{ $tipe }} · {{ $status }} · dicetak {{ $dicetak }}</div>

    <h2>Ringkasan</h2>
    <table class="ringkas">
        <tr><td>Target</td><td class="kanan tebal">{{ $rupiah($proyek->anggaran) }}</td></tr>
        <tr><td>Dana masuk (infaq dan dana lain)</td><td class="kanan">{{ $rupiah($masuk) }}</td></tr>
        <tr><td>Realisasi keluar (pengeluaran proyek)</td><td class="kanan">{{ $rupiah($keluar) }}</td></tr>
        <tr><td>Pencapaian (dana masuk dibagi target)</td><td class="kanan">{{ $persen !== null ? $persen.'%' : '—' }}</td></tr>
        <tr><td class="tebal">Sisa target (target dikurangi dana masuk)</td><td class="kanan tebal">{{ $rupiah($proyek->anggaran - $masuk) }}</td></tr>
    </table>

    <h2>Pos target</h2>
    @if ($pos->isEmpty())
        <p>Belum ada pos target.</p>
    @else
        <table>
            <thead><tr><th>Pos</th><th class="kanan">Target</th><th class="kanan">Terpakai</th><th class="kanan">Sisa</th></tr></thead>
            <tbody>
            @foreach ($pos as $p)
                <tr>
                    <td>{{ $p['pos']->nama }}</td>
                    <td class="kanan">{{ $rupiah($p['pos']->anggaran) }}</td>
                    <td class="kanan">{{ $rupiah($p['keluar']) }}</td>
                    <td class="kanan">{{ $rupiah($p['sisa']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Transaksi proyek</h2>
    @if ($transaksi->isEmpty())
        <p>Belum ada transaksi di proyek ini.</p>
    @else
        <table>
            <thead><tr><th>Tanggal</th><th>Uraian</th><th>Akun</th><th class="kanan">Masuk</th><th class="kanan">Keluar</th></tr></thead>
            <tbody>
            @foreach ($transaksi as $t)
                <tr>
                    <td>{{ $t->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $t->uraian }}</td>
                    <td>{{ $t->akun?->nama ?? '—' }}</td>
                    <td class="kanan">{{ $t->jenis === 'masuk' ? $rupiah($t->jumlah) : '' }}</td>
                    <td class="kanan">{{ $t->jenis === 'keluar' ? $rupiah($t->jumlah) : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @include('laporan._kaki')
</body>
</html>
