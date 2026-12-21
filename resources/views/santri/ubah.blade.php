@extends('layouts.app')
@section('judul', 'Ubah santri')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('santri') ?? 'Data santri' }} · {{ $santri->nama }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<div style="padding:0 var(--pad);margin-top:14px;max-width:920px;display:grid;gap:18px">
    @if ($santri->foto_path)
        <div style="display:flex;align-items:center;gap:14px">
            <img src="{{ route('santri.foto', $santri) }}" alt="Foto {{ $santri->nama }}" style="width:96px;height:96px;object-fit:cover;border-radius:12px;border:1px solid var(--hairline-strong)">
            <span class="kal-catatan">Mengunggah foto baru akan mengganti foto yang sekarang.</span>
        </div>
    @endif

    @include('santri._form', [
        'santri' => $santri,
        'kelas' => $kelas,
        'aksi' => route('santri.perbarui', $santri),
        'metode' => 'PUT',
        'tombol' => 'Simpan perubahan',
        'awalan' => 'ubah',
    ])

    <div><a href="{{ route('santri.daftar') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Kembali ke daftar santri</a></div>
</div>
@endsection
