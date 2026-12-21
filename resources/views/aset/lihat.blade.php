@extends('layouts.app')
@section('judul', $aset->nama)
@section('subjudul')
<span class="kal-judul-m">{{ $aset->nomor() }} · {{ \App\Models\Aset::JENIS[$aset->jenis] ?? $aset->jenis }}</span>
@endsection
@section('kembali', route('aset.daftar'))
@section('kembali_teks', 'Daftar aset')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@php
    $rincian = array_filter([
        'Milik pos' => $aset->unit?->nama ?? 'Umum',
        'Kondisi' => \App\Models\Aset::KONDISI[$aset->kondisi] ?? $aset->kondisi,
        'Penanggung jawab' => $aset->penanggung_jawab,
        'Asal' => \App\Models\Aset::ASAL[$aset->asal] ?? null,
        'Dari' => $aset->pemberi,
        'Tanggal perolehan' => $aset->tanggal_perolehan?->translatedFormat('d F Y'),
        'Nilai' => $aset->nilai !== null ? \App\Support\Rupiah::format($aset->nilai) : null,
        'Jenis surat' => $aset->surat_jenis,
        'Nomor surat' => $aset->surat_nomor,
        'Tanggal surat' => $aset->surat_tanggal?->translatedFormat('d F Y'),
        'Alamat' => $aset->alamat,
        'Catatan' => $aset->catatan,
    ], fn ($v) => $v !== null && $v !== '');
@endphp
<dl style="display:grid;grid-template-columns:minmax(120px,max-content) 1fr;gap:8px 16px;margin:16px 0;max-width:720px">
    @foreach ($rincian as $label => $nilai)
        <dt class="kal-catatan" style="margin:0">{{ $label }}</dt><dd style="margin:0;overflow-wrap:anywhere;white-space:pre-line">{{ $nilai }}</dd>
    @endforeach
</dl>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px">
    @if ($aset->tautanPeta())<a href="{{ $aset->tautanPeta() }}" target="_blank" rel="noopener noreferrer" class="btn" style="min-height:44px;display:inline-flex;align-items:center">Buka di Maps</a>@endif
    @if ($bisaUbah)<a href="{{ route('aset.ubah', $aset) }}" class="btn-garis" style="min-height:44px;display:inline-flex;align-items:center">Ubah data</a>@endif
</div>

<div class="ff-seksi"><h2>Foto</h2><span class="meta">{{ $foto->count() }} foto</span></div>
@if ($foto->isEmpty())
    <x-kosong apa="Belum ada foto" />
@else
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;margin:10px 0;max-width:720px">
        @foreach ($foto as $b)
            <div>
                <a href="{{ route('aset.berkas', [$aset, $b]) }}" target="_blank" rel="noopener"><img src="{{ route('aset.berkas', [$aset, $b]) }}" alt="{{ $b->nama }}" loading="lazy" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px;border:1px solid var(--hairline-strong)"></a>
                @if ($bisaUbah)
                    <form method="POST" action="{{ route('aset.berkas.hapus', [$aset, $b]) }}" data-tanya="{{ 'Hapus '.$b->nama.'?' }}" onsubmit="return confirm(this.dataset.tanya)">
                        @csrf @method('DELETE')
                        <button type="submit" style="background:none;border:0;padding:4px 0;color:var(--tunggak-ink);font-size:12.5px;text-decoration:underline;cursor:pointer">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif

<div class="ff-seksi" style="margin-top:18px"><h2>Dokumen</h2><span class="meta">{{ $dokumen->count() }} dokumen</span></div>
@if ($dokumen->isEmpty())
    <x-kosong apa="Belum ada dokumen" />
@else
    <ul style="list-style:none;margin:10px 0;padding:0;max-width:720px">
        @foreach ($dokumen as $b)
            <li style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:8px 0;border-bottom:1px solid var(--hairline)">
                <a href="{{ route('aset.berkas', [$aset, $b]) }}" target="_blank" rel="noopener" style="color:var(--primary);text-decoration:underline;overflow-wrap:anywhere;min-width:0">{{ $b->nama }}</a>
                @if ($bisaUbah)
                    <form method="POST" action="{{ route('aset.berkas.hapus', [$aset, $b]) }}" data-tanya="{{ 'Hapus '.$b->nama.'?' }}" onsubmit="return confirm(this.dataset.tanya)">
                        @csrf @method('DELETE')
                        <button type="submit" style="background:none;border:0;color:var(--tunggak-ink);font-size:12.5px;text-decoration:underline;cursor:pointer">Hapus</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endif

@if ($bisaUbah)
    <form method="POST" action="{{ route('aset.unggah', $aset) }}" enctype="multipart/form-data" data-batas-unggah class="ff-daftar-form" style="max-width:560px;margin-top:20px;display:grid;gap:12px">
        @csrf
        <div class="ff-field"><label for="foto">Tambah foto (JPG atau PNG)</label><x-berkas id="foto" name="foto[]" accept=".jpg,.jpeg,.png" multiple data-kecilkan /></div>
        <div class="ff-field"><label for="dokumen">Tambah dokumen (PDF, JPG, atau PNG)</label><x-berkas id="dokumen" name="dokumen[]" accept=".jpg,.jpeg,.png,.pdf" multiple data-kecilkan /></div>
        <p class="kal-catatan" style="margin:0">Foto besar dikecilkan otomatis. PDF maksimal 5 MB per berkas.</p>
        <p class="ff-galat" role="alert" data-batas-pesan hidden></p>
        <div><button class="btn" type="submit" style="min-height:48px">Unggah</button></div>
    </form>
@endif

@if ($bisaHapus)
    <form method="POST" action="{{ route('aset.hapus', $aset) }}" data-tanya="{{ 'Hapus '.$aset->nama.' beserta foto dan dokumennya? Tidak bisa dikembalikan.' }}" onsubmit="return confirm(this.dataset.tanya)" style="margin-top:32px">
        @csrf @method('DELETE')
        <button class="btn-garis bahaya" type="submit">Hapus aset ini</button>
    </form>
@endif
@endsection
