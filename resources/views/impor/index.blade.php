@extends('layouts.app')
@section('judul', 'Impor dari Excel')
@section('subjudul')
<span class="kal-judul-m">Organisasi · data awal dari Excel</span>
@endsection
@section('kelas_isi', 'penuh')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<div style="padding:0 var(--pad)">
    <p class="kal-catatan" style="margin:14px 0 0">Punya data di Excel? Unduh templatnya, isi, lalu unggah. Berkas diperiksa lebih dulu dan Anda bisa melihat hasilnya sebelum disimpan. Data yang sudah ada tidak ditimpa.</p>
</div>

@foreach ($jenis as $kunci => $j)
    <div class="ff-seksi" id="impor-{{ $kunci }}" style="margin-top:22px"><h2>{{ $j['label'] }}</h2><span class="meta">{{ $j['tercatat'] }} tercatat</span></div>
    <div style="padding:0 var(--pad);max-width:900px">
        <p class="kal-catatan" style="margin:8px 0">{{ $j['deskripsi'] }}</p>
        <p class="kal-catatan" style="margin:0 0 10px">Kolom:
            @foreach ($j['kolom'] as [, $judul, , $wajib])<strong>{{ $judul }}</strong>{{ $wajib ? '*' : '' }}{{ ! $loop->last ? ', ' : '' }}@endforeach
            (* wajib)
        </p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
            <a href="{{ route('impor.templat', $kunci) }}" class="btn-garis">Unduh templat Excel</a>
            <form method="POST" action="{{ route('impor.periksa', $kunci) }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
                @csrf
                <x-berkas name="berkas" id="berkas-{{ $kunci }}" accept=".xlsx,.xls,.csv" required />
                <button class="btn" type="submit">Periksa berkas</button>
            </form>
        </div>
    </div>
@endforeach
@endsection
