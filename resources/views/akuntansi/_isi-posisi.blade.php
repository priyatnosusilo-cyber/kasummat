<table class="tabel">
    <thead><tr><th>Laporan posisi keuangan per {{ $posisi['tanggal']->translatedFormat('j F Y') }}</th><th class="num kanan">Rp</th></tr></thead>
    <tbody>
        <tr><td colspan="2" class="tebal">Aset</td></tr>
        @foreach ($posisi['aset'] as $r)
            <tr><td><span style="padding-left:18px">{{ $r['nama'] }}</span></td><td class="num kanan">{{ \App\Support\Rupiah::angka($r['nilai']) }}</td></tr>
        @endforeach
        <tr><td class="tebal">Total aset</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($posisi['total_aset']) }}</td></tr>

        <tr><td colspan="2" class="tebal" style="padding-top:12px">Liabilitas</td></tr>
        @forelse ($posisi['liabilitas'] as $r)
            <tr><td><span style="padding-left:18px">{{ $r['nama'] }}</span></td><td class="num kanan">{{ \App\Support\Rupiah::angka($r['nilai']) }}</td></tr>
        @empty
            <tr><td><span style="padding-left:18px">Tidak ada</span></td><td class="num kanan">0</td></tr>
        @endforelse
        <tr><td class="tebal">Total liabilitas</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($posisi['total_liabilitas']) }}</td></tr>

        <tr><td colspan="2" class="tebal" style="padding-top:12px">Aset neto</td></tr>
        <tr><td><span style="padding-left:18px">Tanpa pembatasan dari pemberi sumber daya</span></td><td class="num kanan">{{ \App\Support\Rupiah::angka($posisi['tanpa']) }}</td></tr>
        <tr><td><span style="padding-left:18px">Dengan pembatasan (dana proyek)</span></td><td class="num kanan">{{ \App\Support\Rupiah::angka($posisi['dengan']) }}</td></tr>
        <tr><td class="tebal">Total aset neto</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($posisi['total_aset_neto']) }}</td></tr>
    </tbody>
    <tfoot><tr><td class="tebal">Total liabilitas dan aset neto</td><td class="num kanan tebal">{{ \App\Support\Rupiah::angka($posisi['total_liabilitas_aset_neto']) }}</td></tr></tfoot>
</table>
<p class="kal-catatan catatan" style="padding:0 var(--pad)">
    {{ $posisi['seimbang'] ? 'Seimbang: total aset sama dengan total liabilitas ditambah aset neto.' : 'PERHATIAN: laporan tidak seimbang. Hubungi pengelola aplikasi.' }}
    Aset neto tanpa pembatasan bisa bernilai minus bila dana talangan sudah dialokasikan ke proyek; itu berarti kas bebas lebih kecil daripada utang talangan.
</p>
