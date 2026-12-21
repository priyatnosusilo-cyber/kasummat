@extends('layouts.app')
@section('judul', 'Ubah infaq barang')
@section('subjudul')
<span class="kal-judul-m">Infaq barang · ubah {{ $infaq->nama_barang }}</span>
@endsection
@section('kembali', route('infaq-barang.lihat', $infaq))
@section('kembali_teks', 'Rincian')
@section('kelas_isi', 'penuh')

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif
<form method="POST" action="{{ route('infaq-barang.perbarui', $infaq) }}" enctype="multipart/form-data" style="margin-top:18px">
    @csrf @method('PUT')
    @include('infaq-barang._form', ['awalan' => 'ub'])
    <div style="padding:0 var(--pad);margin-top:12px;display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('infaq-barang.lihat', $infaq) }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Simpan perubahan</button>
    </div>
</form>
@endsection
