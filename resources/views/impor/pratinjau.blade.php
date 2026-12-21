@extends('layouts.app')
@section('judul', 'Pratinjau impor')
@section('subjudul')
<span class="kal-judul-m">Impor · {{ $def['label'] }}</span>
@endsection
@section('kembali', route('impor'))
@section('kembali_teks', 'Impor dari Excel')
@section('kelas_isi', 'penuh')

@php
    use App\Services\ImporExcelService as Impor;
    $siap = $hasil['siap'];
    $batasTampil = 100;
@endphp

@section('isi')
<div style="padding:0 var(--pad)">
    <p class="kal-catatan" style="margin:14px 0 0">Berkas: <strong>{{ $berkasAsal }}</strong>. Belum ada data yang disimpan. Periksa dulu hasilnya di bawah.</p>
</div>

@if ($hasil['galatBerkas'])
    <p class="ff-galat" role="alert" style="margin-top:14px">{{ $hasil['galatBerkas'] }}</p>
    <div style="padding:0 var(--pad);margin-top:14px"><a href="{{ route('impor') }}" class="btn-garis">Kembali dan pilih berkas lain</a></div>
@else
    <div class="ff-kpi-band" style="--n: 3;margin-top:14px">
        <x-kpi label="Siap diimpor" :nilai="(string) count($siap)" catatan="Data baru" />
        <x-kpi label="Dilewati" :nilai="(string) count($hasil['duplikat'])" catatan="Sudah ada" />
        <x-kpi label="Salah" :nilai="(string) count($hasil['galat'])" catatan="Tidak ikut disimpan" :tier="count($hasil['galat']) > 0 ? 'tunggak' : null" />
    </div>

    @if ($jenis === 'akun' && $siap !== [])
        <p class="kal-catatan" style="margin:12px var(--pad) 0">Saldo awal ikut dihitung di semua laporan kas. Pastikan angkanya benar sebelum menyimpan.</p>
    @endif
    @if ($hasil['kelasBaru'] !== [])
        <p class="kal-catatan" style="margin:12px var(--pad) 0">Kelas baru yang akan dibuat: <strong>{{ implode(', ', $hasil['kelasBaru']) }}</strong>.</p>
    @endif

    @if ($hasil['galat'] !== [])
        <div class="ff-seksi" style="margin-top:22px"><h2>Baris yang salah</h2><span class="meta">{{ count($hasil['galat']) }} baris, perbaiki di Excel lalu unggah ulang bila perlu</span></div>
        <table class="tabel">
            <thead><tr><th>Baris</th><th>Nama</th><th>Masalah</th></tr></thead>
            <tbody>
            @foreach (array_slice($hasil['galat'], 0, $batasTampil) as $g)
                <tr><td class="mono">{{ $g['baris'] }}</td><td class="c-utama">{{ $g['ringkas'] !== '' ? $g['ringkas'] : '—' }}</td><td style="color:var(--tunggak-ink)">{{ $g['pesan'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
        @if (count($hasil['galat']) > $batasTampil)<p class="kal-catatan" style="margin:6px var(--pad)">…dan {{ count($hasil['galat']) - $batasTampil }} baris lain.</p>@endif
    @endif

    @if ($hasil['duplikat'] !== [])
        <div class="ff-seksi" style="margin-top:22px"><h2>Dilewati</h2><span class="meta">{{ count($hasil['duplikat']) }} baris</span></div>
        <table class="tabel">
            <thead><tr><th>Baris</th><th>Nama</th><th>Alasan</th></tr></thead>
            <tbody>
            @foreach (array_slice($hasil['duplikat'], 0, $batasTampil) as $g)
                <tr><td class="mono">{{ $g['baris'] }}</td><td class="c-utama">{{ $g['ringkas'] }}</td><td>{{ $g['alasan'] }}</td></tr>
            @endforeach
            </tbody>
        </table>
        @if (count($hasil['duplikat']) > $batasTampil)<p class="kal-catatan" style="margin:6px var(--pad)">…dan {{ count($hasil['duplikat']) - $batasTampil }} baris lain.</p>@endif
    @endif

    @if ($siap !== [])
        <div class="ff-seksi" style="margin-top:22px"><h2>Data yang akan diimpor</h2><span class="meta">{{ count($siap) }} baris{{ count($siap) > $batasTampil ? ' (menampilkan '.$batasTampil.' pertama)' : '' }}</span></div>
        <table class="tabel">
            <thead><tr><th>Baris</th>@foreach ($hasil['kolom'] as [, $judul])<th>{{ $judul }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach (array_slice($siap, 0, $batasTampil) as $b)
                <tr>
                    <td class="mono">{{ $b['baris'] }}</td>
                    @foreach ($hasil['kolom'] as [$kunci])<td>{{ Impor::tampil($kunci, $b['data'][$kunci] ?? null) }}</td>@endforeach
                </tr>
            @endforeach
            </tbody>
        </table>

        <form method="POST" action="{{ route('impor.simpan', $jenis) }}" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin:18px var(--pad)">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <button class="btn" type="submit" style="min-height:48px">Impor {{ count($siap) }} data</button>
            <a href="{{ route('impor') }}" class="btn-garis">Batal</a>
        </form>
    @else
        <div style="padding:0 var(--pad);margin-top:18px"><a href="{{ route('impor') }}" class="btn-garis">Kembali dan pilih berkas lain</a></div>
    @endif
@endif
@endsection
