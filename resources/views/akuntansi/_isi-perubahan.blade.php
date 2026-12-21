@php $f = fn (int $n) => \App\Support\Rupiah::angka($n); @endphp
<table class="tabel">
    <thead>
        <tr><th>Penghasilan komprehensif dan perubahan aset neto<br><span style="font-weight:normal">{{ $lap['awal']->translatedFormat('j F Y') }} – {{ $lap['akhir']->translatedFormat('j F Y') }}</span></th><th class="num kanan">Tanpa pembatasan</th><th class="num kanan">Dengan pembatasan</th><th class="num kanan">Jumlah</th></tr>
    </thead>
    <tbody>
        <tr><td colspan="4" class="tebal">Penghasilan</td></tr>
        @forelse ($lap['penghasilan'] as $r)
            <tr><td><span style="padding-left:18px">{{ $r['nama'] }}</span></td><td class="num kanan">{{ $f($r['tanpa']) }}</td><td class="num kanan">{{ $f($r['dengan']) }}</td><td class="num kanan">{{ $f($r['tanpa'] + $r['dengan']) }}</td></tr>
        @empty
            <tr><td><span style="padding-left:18px">Tidak ada penghasilan</span></td><td class="num kanan">0</td><td class="num kanan">0</td><td class="num kanan">0</td></tr>
        @endforelse
        <tr><td><span style="padding-left:18px">Aset neto yang berakhir pembatasannya</span></td><td class="num kanan">{{ $f($lap['pembebasan']['tanpa']) }}</td><td class="num kanan">{{ $f($lap['pembebasan']['dengan']) }}</td><td class="num kanan">{{ $f($lap['pembebasan']['tanpa'] + $lap['pembebasan']['dengan']) }}</td></tr>
        <tr><td class="tebal">Total penghasilan</td><td class="num kanan tebal">{{ $f($lap['total_penghasilan']['tanpa']) }}</td><td class="num kanan tebal">{{ $f($lap['total_penghasilan']['dengan']) }}</td><td class="num kanan tebal">{{ $f($lap['total_penghasilan']['total']) }}</td></tr>

        <tr><td colspan="4" class="tebal" style="padding-top:12px">Beban</td></tr>
        @forelse ($lap['beban'] as $r)
            <tr><td><span style="padding-left:18px">{{ $r['nama'] }}</span></td><td class="num kanan">{{ $f($r['tanpa']) }}</td><td class="num kanan">0</td><td class="num kanan">{{ $f($r['tanpa']) }}</td></tr>
        @empty
            <tr><td><span style="padding-left:18px">Tidak ada beban</span></td><td class="num kanan">0</td><td class="num kanan">0</td><td class="num kanan">0</td></tr>
        @endforelse
        <tr><td class="tebal">Total beban</td><td class="num kanan tebal">{{ $f($lap['total_beban']) }}</td><td class="num kanan tebal">0</td><td class="num kanan tebal">{{ $f($lap['total_beban']) }}</td></tr>

        <tr><td class="tebal" style="padding-top:12px">Surplus (defisit) periode ini</td><td class="num kanan tebal">{{ $f($lap['surplus']['tanpa']) }}</td><td class="num kanan tebal">{{ $f($lap['surplus']['dengan']) }}</td><td class="num kanan tebal">{{ $f($lap['surplus']['total']) }}</td></tr>
        <tr><td>Aset neto awal periode</td><td class="num kanan">{{ $f($lap['aset_neto_awal']['tanpa']) }}</td><td class="num kanan">{{ $f($lap['aset_neto_awal']['dengan']) }}</td><td class="num kanan">{{ $f($lap['aset_neto_awal']['total']) }}</td></tr>
    </tbody>
    <tfoot><tr><td class="tebal">Aset neto akhir periode</td><td class="num kanan tebal">{{ $f($lap['aset_neto_akhir']['tanpa']) }}</td><td class="num kanan tebal">{{ $f($lap['aset_neto_akhir']['dengan']) }}</td><td class="num kanan tebal">{{ $f($lap['aset_neto_akhir']['total']) }}</td></tr></tfoot>
</table>
<p class="kal-catatan catatan" style="padding:0 var(--pad)">Dana proyek diperlakukan sebagai dana dengan pembatasan. Saat dana itu dipakai atau dilepas ke dana bebas, jumlahnya dipindahkan sebagai "aset neto yang berakhir pembatasannya". Laporan arus kas belum termasuk.</p>
