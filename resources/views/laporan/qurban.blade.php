<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan tabungan qurban</title>
    @include('laporan._gaya')
</head>
<body>
    @include('laporan._kop', ['namaUnit' => \App\Support\SubLembaga::nama('qurban')])
    <div class="sub">Laporan tabungan qurban · dicetak {{ $dicetak }}</div>

    <h2>Ringkasan</h2>
    <table class="ringkas">
        <tr><td>Titipan qurban (dana penabung, bukan pendapatan)</td><td class="kanan tebal">{{ $rupiah($totalTitipan) }}</td></tr>
        <tr><td>Jumlah penabung</td><td class="kanan">{{ $daftar->count() }} orang</td></tr>
    </table>

    <h2>Daftar penabung</h2>
    @if ($daftar->isEmpty())
        <p>Belum ada penabung qurban.</p>
    @else
        <table>
            <thead><tr><th>Penabung</th><th class="kanan">Target</th><th class="kanan">Titipan</th><th class="kanan">Progres</th></tr></thead>
            <tbody>
            @foreach ($daftar as $baris)
                <tr>
                    <td>{{ $baris['penabung']->nama }}</td>
                    <td class="kanan">{{ $rupiah($baris['penabung']->target) }}</td>
                    <td class="kanan">{{ $rupiah($baris['saldo']) }}</td>
                    <td class="kanan">{{ $baris['persen'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2>Riwayat titipan</h2>
    @if ($riwayat->isEmpty())
        <p>Belum ada setoran atau pengembalian.</p>
    @else
        <table>
            <thead><tr><th>Tanggal</th><th>Penabung</th><th>Jenis</th><th class="kanan">Nilai</th><th>Catatan</th></tr></thead>
            <tbody>
            @foreach ($riwayat as $r)
                <tr>
                    <td>{{ $r->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $r->penabung?->nama ?? '—' }}</td>
                    <td>{{ $jenis[$r->jenis] ?? $r->jenis }}</td>
                    <td class="kanan">{{ $rupiah($r->nilai) }}</td>
                    <td>{{ $r->catatan ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <p class="catatan">Setoran penabung adalah titipan, bukan pendapatan lembaga. Saat hewan dibeli, dana titipan dipindah ke proyek kurban.</p>

    @include('laporan._kaki')
</body>
</html>
