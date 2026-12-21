<table class="tabel">
    <thead>
        <tr><th rowspan="2" style="width:64px">Kode</th><th rowspan="2">Akun</th><th colspan="2" class="num kanan">Saldo awal</th><th colspan="2" class="num kanan">Mutasi</th><th colspan="2" class="num kanan">Saldo akhir</th></tr>
        <tr><th class="num kanan">Debit</th><th class="num kanan">Kredit</th><th class="num kanan">Debit</th><th class="num kanan">Kredit</th><th class="num kanan">Debit</th><th class="num kanan">Kredit</th></tr>
    </thead>
    <tbody>
        @foreach ($neraca['baris'] as $r)
            <tr>
                <td>{{ $r['kode'] }}</td><td>{{ $r['nama'] }}</td>
                @foreach (['awal_debit', 'awal_kredit', 'mutasi_debit', 'mutasi_kredit', 'akhir_debit', 'akhir_kredit'] as $kolom)
                    <td class="num kanan">{{ $r[$kolom] > 0 ? \App\Support\Rupiah::angka($r[$kolom]) : '' }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2" class="tebal">Jumlah</td>
            @foreach (['awal_debit', 'awal_kredit', 'mutasi_debit', 'mutasi_kredit', 'akhir_debit', 'akhir_kredit'] as $kolom)
                <td class="num kanan tebal">{{ \App\Support\Rupiah::angka($neraca['total'][$kolom]) }}</td>
            @endforeach
        </tr>
    </tfoot>
</table>
<p class="kal-catatan catatan" style="padding:0 var(--pad)">
    {{ $neraca['seimbang'] ? 'Seimbang: jumlah debit sama dengan jumlah kredit.' : 'PERHATIAN: jumlah debit tidak sama dengan kredit. Hubungi pengelola aplikasi.' }}
    Saldo awal akun penghasilan dan beban dipindahkan ke aset neto pada awal periode.
</p>
