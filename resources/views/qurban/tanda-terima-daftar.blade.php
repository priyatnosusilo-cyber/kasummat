@extends('layouts.app')
@section('judul', 'Tabungan qurban')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('qurban') ?? 'Keuangan' }} · tanda terima setoran</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('qurban.tanda-terima.daftar') }}" class="ff-aksi" style="flex-wrap:wrap">
        <label for="cari" class="sr-only">Cari tanda terima</label>
        <input id="cari" class="input" type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama, nomor, atau nilai" style="flex:1 1 200px;max-width:250px">
        <label for="tahun" class="sr-only">Tahun</label>
        <select id="tahun" class="input" name="tahun" style="flex:1 1 120px;max-width:140px">
            <option value="">Semua tahun</option>
            @foreach ($tahunAda as $th)
                <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
            @endforeach
        </select>
        <label for="dari" class="sr-only">Dari tanggal</label>
        <input id="dari" class="input" type="date" name="dari" value="{{ $dari }}" title="Dari tanggal" style="flex:1 1 140px;max-width:155px">
        <label for="sampai" class="sr-only">Sampai tanggal</label>
        <input id="sampai" class="input" type="date" name="sampai" value="{{ $sampai }}" title="Sampai tanggal" style="flex:1 1 140px;max-width:155px">
        <label for="urut" class="sr-only">Urutan</label>
        <select id="urut" class="input" name="urut" style="flex:1 1 150px;max-width:170px">
            @foreach ($pilihanUrut as $kunci => $nama)
                <option value="{{ $kunci }}" @selected($urut === $kunci)>{{ $nama }}</option>
            @endforeach
        </select>
        <button class="btn-garis" type="submit">Tampilkan</button>
        @if ($menyaring)<a href="{{ route('qurban.tanda-terima.daftar') }}" class="btn-garis">Bersihkan</a>@endif
    </form>
    @if ($jumlahHasil > 0 && $jumlahHasil <= $batasCetak)
        <div class="ff-aksi ff-spacer">
            <a href="{{ route('qurban.tanda-terima.cetak', request()->query()) }}" target="_blank" rel="noopener" class="btn-garis">Cetak {{ $jumlahHasil === 1 ? '1 tanda terima' : 'semua '.$jumlahHasil.' tanda terima' }}</a>
        </div>
    @endif
@endsection

@section('kpi')
<div class="ff-kpi-band" style="--n: 2">
    <x-kpi label="Tanda terima" :nilai="(string) $jumlahHasil" :catatan="$menyaring ? 'Cocok dari '.$jumlahSemua.' setoran' : 'Semua setoran'" />
    <x-kpi label="Total setoran" :nilai="\App\Support\Rupiah::format($totalHasil)" :catatan="$menyaring ? 'Dari hasil saringan' : 'Seluruh tanda terima'" />
</div>
@endsection

@section('isi')
@include('qurban._tab', ['tab' => 'tanda-terima'])
<div style="padding:0 var(--pad)">
    @if ($errors->any())<p class="ff-galat" role="alert">{{ $errors->first() }}</p>@endif
    <p class="kal-catatan" style="margin:14px 0 0">Tiap setoran otomatis punya tanda terima. Cetak di sini, atau kirim lewat WhatsApp: penabung menerima tautan PDF yang bisa dibuka tanpa login. Bila nomor HP penabung tercatat di Data jamaah, pesan langsung tertuju ke nomornya.@if ($jumlahHasil > $batasCetak) Cetak gabungan paling banyak {{ $batasCetak }} tanda terima sekaligus, jadi persempit dulu dengan tahun atau tanggal.@endif</p>
</div>

<div class="ff-seksi" style="margin-top:14px"><h2>{{ $menyaring ? 'Hasil pencarian' : 'Semua tanda terima' }}</h2><span class="meta">{{ $pilihanUrut[$urut] }}</span></div>
@if ($daftar->isEmpty())
    <x-kosong :apa="$jumlahSemua > 0 ? 'Tanda terima tidak ditemukan' : 'Belum ada setoran qurban'" :lalu="$jumlahSemua > 0 ? 'Coba kata lain, atau hapus rentang tanggal' : 'Catat setoran dari tab Penabung'" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Penabung</th><th class="c-hidden">Nomor</th><th class="num">Nilai</th><th class="num c-hidden">Total tabungan</th><th>Tanda terima</th></tr></thead>
        <tbody>
        @foreach ($daftar as $b)
            @php $t = $b['t']; $wa = $adaNomorWa($b); @endphp
            <tr>
                <td class="c-sub" data-label="Tanggal" style="white-space:nowrap">{{ $t->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $t->penabung?->nama }}<span style="display:block;font-size:11.5px;font-weight:400;color:var(--text-meta)">Setoran ke-{{ $b['ke'] }}</span></td>
                <td class="c-sub mono" data-label="Nomor">{{ $b['nomor'] }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($t->nilai) }}</td>
                <td class="num c-hidden">{{ \App\Support\Rupiah::format($b['saldo']) }}</td>
                <td class="c-aksi">
                    <div style="display:flex;gap:4px 12px;flex-wrap:wrap;align-items:center;font-size:12.5px;white-space:nowrap">
                        <a href="{{ route('qurban.tanda-terima', $t) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline">Cetak</a>
                        <a href="{{ route('qurban.tanda-terima', ['titipan' => $t, 'unduh' => 1]) }}" style="color:var(--primary);text-decoration:underline">Unduh</a>
                        <a href="{{ $tautanWa($b) }}" target="_blank" rel="noopener" style="color:#15803d;text-decoration:underline;font-weight:600" title="{{ $wa ? 'Kirim ke nomor '.$t->penabung?->jamaah?->kontak : 'Nomor HP penabung belum tercatat di Data jamaah, pilih kontaknya di WhatsApp' }}">WhatsApp</a>
                        <button type="button" class="tt-bagikan" data-url="{{ $urlUnduh($b) }}" data-judul="Tanda terima {{ $b['nomor'] }}" style="background:none;border:0;padding:0;font:inherit;color:var(--primary);text-decoration:underline;cursor:pointer">Salin tautan</button>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <x-pager :p="$daftar" />
@endif

<script>
(function () {
    document.querySelectorAll('.tt-bagikan').forEach(function (b) {
        if (navigator.share) { b.textContent = 'Bagikan'; }
        b.addEventListener('click', function () {
            var url = b.getAttribute('data-url');
            if (navigator.share) {
                navigator.share({ title: b.getAttribute('data-judul'), url: url }).catch(function () {});
                return;
            }
            var selesai = function () { b.textContent = 'Tautan disalin'; setTimeout(function () { b.textContent = 'Salin tautan'; }, 2000); };
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(selesai, function () { window.prompt('Salin tautan ini:', url); });
            } else {
                window.prompt('Salin tautan ini:', url);
            }
        });
    });
})();
</script>
@endsection
