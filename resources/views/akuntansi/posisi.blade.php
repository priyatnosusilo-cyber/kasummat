@extends('layouts.app')
@section('judul', 'Laporan posisi keuangan')
@section('subjudul')
<span class="kal-judul-m">Jurnal dan laporan · {{ $laporan === 'posisi' ? 'Per '.$akhir->translatedFormat('j F Y') : $label }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    @include('akuntansi._filter')
@endsection

@section('isi')
@include('akuntansi._menu')
@include('akuntansi._isi-posisi')
@endsection
