@extends('layouts.app')
@section('judul', 'Infaq barang')
@section('subjudul')
<span class="kal-judul-m">Infaq barang · {{ $infaq->nama_barang }}</span>
@endsection
@section('kembali', route('infaq-barang.daftar'))
@section('kembali_teks', 'Infaq barang')
@section('kelas_isi', 'penuh')

@section('kpi')
<div class="ff-kpi-band" style="--n: 3">
    <x-kpi label="Diterima" :nilai="number_format($infaq->jumlah, 0, ',', '.')" :catatan="$infaq->satuan" />
    <x-kpi label="Sudah dipakai" :nilai="number_format($terpakai, 0, ',', '.')" :catatan="$infaq->satuan" />
    <x-kpi label="Sisa" :nilai="number_format($infaq->sisa(), 0, ',', '.')" :catatan="$infaq->satuan" />
</div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<div class="ff-seksi" style="margin-top:14px"><h2>Rincian</h2><span class="meta">Status: <strong>{{ $infaq->labelStatus() }}</strong></span></div>
<table class="tabel">
    <tbody>
        <tr><th style="width:200px">Tanggal diterima</th><td>{{ $infaq->tanggal->format('d/m/Y') }}</td></tr>
        <tr><th>Donatur</th><td>{{ $infaq->anonim ? 'Hamba Allah' : ($infaq->donatur ?? '—') }}@if ($infaq->anonim && $infaq->donatur) <span class="c-sub">(tercatat: {{ $infaq->donatur }})</span>@endif</td></tr>
        <tr><th>Barang</th><td>{{ $infaq->nama_barang }}, {{ number_format($infaq->jumlah, 0, ',', '.') }} {{ $infaq->satuan }}</td></tr>
        <tr><th>Perkiraan nilai</th><td>{{ $infaq->perkiraan_nilai !== null ? \App\Support\Rupiah::format($infaq->perkiraan_nilai) : '—' }}</td></tr>
        <tr><th>Diterima oleh</th><td>{{ $infaq->penerima ?? '—' }}</td></tr>
        <tr><th>Untuk apa</th><td>{{ $infaq->peruntukan ?? '—' }}</td></tr>
        @if ($infaq->proyek)<tr><th>Untuk proyek</th><td><a href="{{ route('proyek.lihat', $infaq->proyek) }}" style="color:var(--primary);text-decoration:underline">{{ $infaq->proyek->nama }}</a></td></tr>@endif
        <tr><th>Dicatat oleh</th><td>{{ $infaq->pembuat?->name ?? '—' }}</td></tr>
        <tr><th>Catatan</th><td style="white-space:pre-line">{{ $infaq->catatan ?? '—' }}</td></tr>
        @if ($infaq->foto_path)<tr><th>Foto</th><td><a href="{{ route('infaq-barang.foto', $infaq) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline">Lihat foto barang</a></td></tr>@endif
    </tbody>
</table>
<div class="ff-aksi" style="padding:0 var(--pad);margin-top:10px">
    <a href="{{ route('infaq-barang.nota', $infaq) }}" class="btn-garis" target="_blank" rel="noopener">Cetak nota (PDF)</a>
    @if ($bisaCatat)<a href="{{ route('infaq-barang.ubah', $infaq) }}" class="btn-garis">Ubah data</a>@endif
</div>

@if ($bisaCatat && $infaq->sisa() > 0)
    <div class="ff-seksi" style="margin-top:24px"><h2>Catat penggunaan</h2><span class="meta">Barang dipakai atau disalurkan untuk apa</span></div>
    <form method="POST" action="{{ route('infaq-barang.penggunaan', $infaq) }}" style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));align-items:end;padding:0 var(--pad);max-width:960px">
        @csrf
        <div class="ff-field"><label for="pg-tgl">Tanggal</label><input id="pg-tgl" class="input" type="date" name="tanggal" required min="{{ $infaq->tanggal->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('tanggal', now()->toDateString()) }}"></div>
        <div class="ff-field"><label for="pg-jml">Jumlah dipakai (maks. {{ number_format($infaq->sisa(), 0, ',', '.') }} {{ $infaq->satuan }})</label><input id="pg-jml" class="input" type="number" min="1" max="{{ $infaq->sisa() }}" step="1" name="jumlah" required inputmode="numeric" value="{{ old('jumlah') }}"></div>
        <div class="ff-field" style="grid-column:1/-1"><label for="pg-alo">Dipakai atau disalurkan untuk apa</label><input id="pg-alo" class="input" name="alokasi" required maxlength="200" autocomplete="off" placeholder="Mis. Dipakai renovasi serambi, atau dibagikan ke 10 keluarga RT 03" value="{{ old('alokasi', $infaq->peruntukan) }}"></div>
        @if ($proyek->isNotEmpty())
            <div class="ff-field"><label for="pg-pry">Terkait proyek (opsional)</label>
                <select id="pg-pry" class="input" name="proyek_id"><option value="">Tidak terkait proyek</option>@foreach ($proyek as $p)<option value="{{ $p->id }}" @selected((string) old('proyek_id', $infaq->proyek_id) === (string) $p->id)>{{ $p->nama }}</option>@endforeach</select>
            </div>
        @endif
        <div class="ff-field" style="grid-column:1/-1"><label for="pg-cat">Catatan (opsional)</label><input id="pg-cat" class="input" name="catatan" maxlength="1000" autocomplete="off" value="{{ old('catatan') }}"></div>
        <div><button class="btn" type="submit" style="min-height:48px">Catat penggunaan</button></div>
    </form>
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Riwayat penggunaan</h2><span class="meta">{{ $infaq->penggunaan->count() }} catatan</span></div>
@if ($infaq->penggunaan->isEmpty())
    <x-kosong apa="Barang ini belum dipakai" lalu="Catat penggunaannya begitu barang dipakai atau disalurkan" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Untuk apa</th><th class="c-hidden">Proyek</th><th class="num">Jumlah</th>@if ($bisaHapus)<th></th>@endif</tr></thead>
        <tbody>
        @foreach ($infaq->penggunaan as $g)
            <tr>
                <td class="mono" style="white-space:nowrap">{{ $g->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama"><div>{{ $g->alokasi }}</div>@if ($g->catatan)<div class="c-sub">{{ $g->catatan }}</div>@endif</td>
                <td class="c-hidden">{{ $g->proyek?->nama ?? '—' }}</td>
                <td class="num c-kanan">{{ number_format($g->jumlah, 0, ',', '.') }} {{ $infaq->satuan }}</td>
                @if ($bisaHapus)
                    <td class="c-aksi">
                        <form method="POST" action="{{ route('infaq-barang.penggunaan.hapus', $g) }}" onsubmit="return confirm('Hapus catatan penggunaan ini? Sisa barang akan bertambah kembali.')">@csrf @method('DELETE')
                            <button class="btn-garis bahaya" type="submit">Hapus</button>
                        </form>
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
