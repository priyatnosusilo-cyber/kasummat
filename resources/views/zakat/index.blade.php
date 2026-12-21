@extends('layouts.app')
@section('judul', 'Zakat fitrah')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('zakat') ?? 'Keuangan' }} · buku zakat terpisah</span>
@endsection
@section('kelas_isi', 'penuh')

@section('kpi')
<div class="ff-kpi-band" style="--n: 3">
    <x-kpi label="Saldo zakat" :nilai="\App\Support\Rupiah::format($saldo)" catatan="Belum disetor ke penyalur" />
    <x-kpi label="Penerimaan" :nilai="\App\Support\Rupiah::format($penerimaan)" catatan="Total dari muzakki" />
    <x-kpi label="Setoran" :nilai="\App\Support\Rupiah::format($setoran)" :catatan="'Ke '.$penyalur" />
</div>
@endsection

@section('isi')
<div style="padding:0 var(--pad)">
    <p class="kal-catatan" style="margin:14px 0 0">
        Zakat fitrah tidak masuk kas umum. Saldonya hanya berkurang saat disetorkan ke penyalur
        ({{ $penyalur }}@if ($nomorMandat), mandat {{ $nomorMandat }}@endif).
        <a href="{{ route('zakat.laporan') }}" style="color:var(--primary);text-decoration:underline">Laporan zakat per tahun</a>
    </p>
</div>

<div class="ff-seksi" style="margin-top:14px"><h2>Riwayat</h2><span class="meta">{{ $daftar->count() }} catatan</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada penerimaan atau setoran zakat" lalu="Catat penerimaan dari muzakki di bawah" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="num">Nilai</th><th class="c-hidden">Kuitansi / bukti</th></tr></thead>
        <tbody>
        @foreach ($daftar as $z)
            <tr>
                <td class="mono">{{ $z->tanggal->format('d/m/Y') }}</td>
                <td>{{ $z->jenis === 'penerimaan' ? 'Penerimaan' : 'Setoran' }}</td>
                <td class="c-utama">
                    @if ($z->jenis === 'penerimaan')
                        {{ $z->muzakki }} · {{ $z->jumlah_jiwa }} jiwa
                    @else
                        Ke {{ $z->penyalur }}@if ($z->catatan) · {{ $z->catatan }}@endif
                    @endif
                </td>
                <td class="num c-kanan" style="color:{{ $z->jenis === 'penerimaan' ? 'var(--lunas-ink)' : 'var(--tunggak-ink)' }}">{{ $z->jenis === 'penerimaan' ? '+' : '−' }}{{ \App\Support\Rupiah::format($z->nilai) }}</td>
                <td class="c-hidden">
                    @if ($z->kuitansi)<a href="{{ route('kuitansi.lihat', $z->kuitansi) }}" style="color:var(--primary);text-decoration:underline">{{ $z->kuitansi->nomor }}</a>@endif
                    @if ($z->bukti_setor)<a href="{{ route('zakat.bukti', $z) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline">Bukti setor</a>@endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($bisaCatat)
    <div class="ff-seksi" style="margin-top:24px"><h2>Catat penerimaan</h2></div>
    <form method="POST" action="{{ route('zakat.penerimaan') }}" style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));align-items:end;padding:0 var(--pad);max-width:960px">
        @csrf
        <div class="ff-field"><label for="tgl">Tanggal</label><input id="tgl" class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}"></div>
        <div class="ff-field"><label for="mz">Nama muzakki</label><input id="mz" class="input" name="muzakki" required maxlength="120"></div>
        <div class="ff-field"><label for="jw">Jumlah jiwa</label><input id="jw" class="input" type="number" min="1" name="jumlah_jiwa" required value="1"></div>
        <div class="ff-field"><label for="nl">Nilai (Rp)</label><input id="nl" class="input" type="number" min="1" name="nilai" required></div>
        <button class="btn" type="submit" style="min-height:48px">Catat dan terbitkan kuitansi</button>
    </form>
@endif

@if ($bisaSetor)
    <div class="ff-seksi" style="margin-top:24px"><h2>Catat setoran ke penyalur</h2><span class="meta">Saldo {{ \App\Support\Rupiah::format($saldo) }}</span></div>
    <form method="POST" action="{{ route('zakat.setoran') }}" enctype="multipart/form-data" style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));align-items:end;padding:0 var(--pad);max-width:960px">
        @csrf
        <div class="ff-field"><label for="stgl">Tanggal setor</label><input id="stgl" class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}"></div>
        <div class="ff-field"><label for="spn">Penyalur</label><input id="spn" class="input" name="penyalur" required maxlength="120" value="{{ $penyalur }}"></div>
        <div class="ff-field"><label for="snl">Nilai (Rp)</label><input id="snl" class="input" type="number" min="1" name="nilai" required></div>
        <div class="ff-field"><label for="sbk">Bukti setor (foto/PDF)</label><x-berkas id="sbk" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required /></div>
        <button class="btn" type="submit" style="min-height:48px">Catat setoran</button>
    </form>
@endif
@endsection
