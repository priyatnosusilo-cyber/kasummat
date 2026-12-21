@extends('layouts.jamaah')
@section('judul', 'Jadwal Ramadan · '.$namaLembaga)
@section('merek', $namaLembaga)

@section('isi')
{{-- Logo, nama lembaga, dan judul menempel di atas begitu kepala besar tergulir lewat. --}}
<div class="pub-lengket" data-lengket aria-hidden="true">
    @if (\App\Support\LogoLembaga::ada())<img src="{{ route('lembaga.logo') }}" alt="">@endif
    <b>{{ $namaLembaga }} · Jadwal Ramadan {{ $p['th'] }} H</b>
</div>
<div data-kepala>
    <h1 style="margin:0;line-height:1.25">Jadwal Ramadan {{ $p['th'] }} H</h1>
    <p class="ff-daftar-sub" style="margin-top:6px">{{ $namaLembaga }} · {{ $p['awal']->translatedFormat('d F') }} – {{ $p['akhir']->translatedFormat('d F Y') }}@if (! $p['pasti']) (perkiraan)@endif</p>
</div>
<p class="kal-catatan" style="margin:10px 0 0">Geser ke samping untuk imam subuh, kajian subuh, kajian iftar, imam magrib, imam tarawih, dan kultum.</p>

<div class="ram-gulir" style="margin-top:10px">
    <table class="ram-tabel">
        <thead><tr><th>Hari</th>@foreach (\App\Support\JenisIbadah::RAMADAN as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
        <tbody>
        @for ($i = 0; $i < $p['hari']; $i++)
            @php $tgl = $p['awal']->copy()->addDays($i); @endphp
            <tr class="{{ $tgl->isToday() ? 'hari-ini' : '' }}">
                <td><b>{{ $i + 1 }}</b> <span class="kal-catatan" style="margin:0">{{ $tgl->translatedFormat('D d/m') }}</span></td>
                @foreach (\App\Support\JenisIbadah::RAMADAN as $kode => $label)
                    @php $j = $jadwal->get($tgl->toDateString().'|'.$kode); @endphp
                    <td>{{ $j?->petugas?->nama ?? '—' }}</td>
                @endforeach
            </tr>
        @endfor
        </tbody>
    </table>
</div>
<p style="margin-top:16px"><a href="{{ route('jamaah') }}" class="btn-garis">Kembali ke beranda</a></p>
@endsection
