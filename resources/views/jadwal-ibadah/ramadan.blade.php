@extends('layouts.app')
@section('judul', 'Jadwal Ramadan')
@section('subjudul')
<span class="kal-judul-m">Ramadan {{ $p['th'] }} H · {{ $p['awal']->translatedFormat('d M') }} – {{ $p['akhir']->translatedFormat('d M Y') }}</span>
@endsection
@section('kembali', route('jadwal-ibadah'))
@section('kembali_teks', 'Jadwal ibadah')
@section('kelas_isi', 'penuh')

@section('filter')
    <div class="ff-aksi">
        <a href="{{ route('jadwal-ibadah.ramadan', ['tahun' => $p['th'] - 1]) }}" class="btn-garis" aria-label="Ramadan tahun sebelumnya">‹</a>
        <span style="font-weight:700;padding:0 8px">{{ $p['th'] }} H</span>
        <a href="{{ route('jadwal-ibadah.ramadan', ['tahun' => $p['th'] + 1]) }}" class="btn-garis" aria-label="Ramadan tahun berikutnya">›</a>
    </div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif
@if (! $p['pasti'])
    <p class="kal-catatan" style="padding:8px var(--pad) 0">Tanggal ini perkiraan; kalender KHGT belum memuat awal Syawal tahun ini.</p>
@endif

@php
    $semuaJenis = \App\Support\JenisIbadah::RAMADAN;
    $aktif = $petugas->where('aktif', true);
@endphp

@if ($bisaUbah)
    <div class="ff-seksi" style="margin-top:14px"><h2>Isi cepat</h2><span class="meta">Satu orang untuk beberapa hari, atau bergiliran</span></div>
    @if ($aktif->isEmpty())
        <x-kosong apa="Belum ada petugas aktif" lalu="Tambahkan nama imam dan pemateri di halaman Jadwal ibadah" />
    @else
        <form method="POST" action="{{ route('jadwal-ibadah.ramadan.isi') }}" style="padding:0 var(--pad);max-width:720px;display:grid;gap:12px">
            @csrf
            <input type="hidden" name="tahun" value="{{ $p['th'] }}">
            <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
                <div class="ff-field"><label for="isi-jenis">Tugas</label>
                    <select id="isi-jenis" class="input" name="jenis">@foreach ($semuaJenis as $k => $label)<option value="{{ $k }}" @selected(old('jenis') === $k)>{{ $label }}</option>@endforeach</select></div>
                <div class="ff-field"><label for="isi-dari">Dari tanggal</label><input id="isi-dari" class="input" type="date" name="dari" required min="{{ $p['awal']->toDateString() }}" max="{{ $p['akhir']->toDateString() }}" value="{{ old('dari', $p['awal']->toDateString()) }}"></div>
                <div class="ff-field"><label for="isi-sampai">Sampai tanggal</label><input id="isi-sampai" class="input" type="date" name="sampai" required min="{{ $p['awal']->toDateString() }}" max="{{ $p['akhir']->toDateString() }}" value="{{ old('sampai', $p['akhir']->toDateString()) }}"></div>
            </div>
            <fieldset style="border:0;margin:0;padding:0">
                <legend class="kal-catatan" style="margin:0 0 6px">Petugas (satu = untuk semua hari; beberapa = bergiliran sesuai urutan nama)</legend>
                <div style="display:flex;flex-wrap:wrap;gap:6px 18px">
                    @foreach ($aktif as $o)
                        <label style="display:flex;gap:8px;align-items:center;min-height:36px"><input type="checkbox" name="petugas[]" value="{{ $o->id }}" @checked(in_array($o->id, (array) old('petugas', [])))> {{ $o->nama }}</label>
                    @endforeach
                </div>
            </fieldset>
            <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="timpa" value="1"> Timpa hari yang sudah terisi</label>
            <div><button class="btn" type="submit" style="min-height:48px">Isi</button></div>
        </form>
    @endif
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Jadwal {{ $p['hari'] }} hari</h2><span class="meta">Geser ke samping dan ke bawah; judul kolom dan tanggal tetap terlihat</span></div>
<form method="POST" action="{{ route('jadwal-ibadah.ramadan.simpan') }}">
    @csrf
    <input type="hidden" name="tahun" value="{{ $p['th'] }}">
    <div class="ram-gulir">
        <table class="ram-tabel">
            <thead>
                <tr><th>Hari</th>@foreach ($semuaJenis as $label)<th>{{ $label }}</th>@endforeach</tr>
            </thead>
            <tbody>
            @for ($i = 0; $i < $p['hari']; $i++)
                @php $tgl = $p['awal']->copy()->addDays($i); $kunci = $tgl->toDateString(); @endphp
                <tr class="{{ $tgl->isToday() ? 'hari-ini' : '' }}">
                    <td><b>{{ $i + 1 }}</b> <span class="kal-catatan" style="margin:0">{{ $tgl->translatedFormat('D d/m') }}</span></td>
                    @foreach ($semuaJenis as $kode => $label)
                        @php $j = $jadwal->get($kunci.'|'.$kode); @endphp
                        <td>
                            @if ($bisaUbah)
                                <input type="hidden" name="lama[{{ $kunci }}][{{ $kode }}]" value="{{ $j?->petugas_id }}">
                                <select class="input" name="petugas[{{ $kunci }}][{{ $kode }}]" aria-label="{{ $label }} {{ $tgl->format('d/m') }}">
                                    <option value="">—</option>
                                    @foreach ($petugas as $o)
                                        @if ($o->aktif || $o->id === $j?->petugas_id)<option value="{{ $o->id }}" @selected($o->id === $j?->petugas_id)>{{ $o->nama }}</option>@endif
                                    @endforeach
                                </select>
                            @else
                                {{ $j?->petugas?->nama ?? '—' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endfor
            </tbody>
        </table>
    </div>
    @if ($bisaUbah)
        <div style="padding:14px var(--pad) 20px"><button class="btn" type="submit" style="min-height:48px">Simpan jadwal</button></div>
    @endif
</form>
@endsection
