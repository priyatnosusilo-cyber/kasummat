@extends('layouts.app')
@section('judul', 'Perubahan aset neto')
@section('subjudul')
<span class="kal-judul-m">Jurnal dan laporan · {{ $label }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    @include('akuntansi._filter')
@endsection

@section('isi')
@include('akuntansi._menu')
@include('akuntansi._isi-perubahan')
@endsection
