@forelse ($buku as $bb)
    <div class="ff-seksi" style="margin-top:16px"><h2>{{ $bb['akun']['kode'] }} · {{ $bb['akun']['nama'] }}</h2><span class="meta">Saldo normal: {{ $bb['akun']['normal'] }}</span></div>
    <table class="tabel">
        <thead><tr><th style="width:92px">Tanggal</th><th>Nomor</th><th>Uraian</th><th class="num kanan">Debit</th><th class="num kanan">Kredit</th><th class="num kanan">Saldo</th></tr></thead>
        <tbody>
            <tr><td></td><td></td><td class="tebal">Saldo awal</td><td></td><td></td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($bb['saldo_awal']) }}</td></tr>
            @foreach ($bb['baris'] as $r)
                <tr>
                    <td>{{ $r['tanggal']->format('d/m/Y') }}</td><td>{{ $r['nomor'] }}</td><td>{{ $r['uraian'] }}</td>
                    <td class="num kanan">{{ $r['debit'] > 0 ? \App\Support\Rupiah::angka($r['debit']) : '' }}</td>
                    <td class="num kanan">{{ $r['kredit'] > 0 ? \App\Support\Rupiah::angka($r['kredit']) : '' }}</td>
                    <td class="num kanan">{{ \App\Support\Rupiah::angka($r['saldo']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><td colspan="3" class="tebal">Jumlah dan saldo akhir</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($bb['total_debit']) }}</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($bb['total_kredit']) }}</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($bb['saldo_akhir']) }}</td></tr></tfoot>
    </table>
@empty
    <p class="ff-kosong">Belum ada akun atau gerak pada periode ini.</p>
@endforelse
