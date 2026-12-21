@if ($entri->isEmpty())
    <p class="ff-kosong">Belum ada jurnal pada periode ini.</p>
@else
    <table class="tabel">
        <thead><tr><th style="width:92px">Tanggal</th><th>Nomor dan uraian</th><th>Akun</th><th class="num kanan">Debit</th><th class="num kanan">Kredit</th></tr></thead>
        @php $nama = app(\App\Services\JurnalService::class)->daftarAkun(); $totalD = 0; $totalK = 0; @endphp
        @foreach ($entri as $e)
            <tbody>
            @foreach ($e['baris'] as $i => $b)
                @php $totalD += $b['debit']; $totalK += $b['kredit']; @endphp
                <tr>
                    <td>{{ $i === 0 ? $e['tanggal']->format('d/m/Y') : '' }}</td>
                    <td>@if ($i === 0)<b>{{ $e['nomor'] }}</b> · {{ $e['sumber'] }}<br><span style="color:#5b7480">{{ $e['uraian'] }}</span>@endif</td>
                    <td style="{{ $b['kredit'] > 0 ? 'padding-left:22px' : '' }}">{{ $b['kode'] }} {{ $nama[$b['kode']]['nama'] ?? $b['kode'] }}</td>
                    <td class="num kanan">{{ $b['debit'] > 0 ? \App\Support\Rupiah::angka($b['debit']) : '' }}</td>
                    <td class="num kanan">{{ $b['kredit'] > 0 ? \App\Support\Rupiah::angka($b['kredit']) : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        @endforeach
        <tfoot><tr><td colspan="3" class="tebal">Jumlah</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($totalD) }}</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($totalK) }}</td></tr></tfoot>
    </table>
@endif
<p class="kal-catatan catatan" style="padding:0 var(--pad)">Jurnal disusun otomatis dari buku kas, jadi selalu cocok dengan catatan kas. Zakat fitrah (buku amanah tersendiri) dan infaq barang (bukan uang) tidak termasuk.</p>
