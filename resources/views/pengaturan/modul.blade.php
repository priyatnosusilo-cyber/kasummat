@extends('layouts.app')
@section('judul', 'Modul')
@section('subjudul', 'Pengaturan · nyalakan atau matikan fitur')
@section('kelas_isi', 'penuh')

@section('isi')
<p style="margin:14px 0 6px;color:var(--text-label);font-size:14px">Mematikan modul hanya menyembunyikan menunya. Data tidak dihapus dan bisa dipakai lagi saat modul dinyalakan kembali.</p>

<form method="POST" action="{{ route('modul.simpan') }}">
    @csrf
    @method('PUT')
    <table class="tabel">
        <thead><tr><th>Modul</th><th>Syarat</th><th class="c-aksi">Aktif</th></tr></thead>
        <tbody>
        @foreach ($katalog as $m)
            <tr>
                <td class="nama c-utama">{{ $m['nama'] }}<div class="id">{{ $m['kode'] }}</div></td>
                <td class="c-hidden">{{ $m['syarat'] ? collect($m['syarat'])->map(fn ($s) => config('modul.'.$s.'.nama'))->implode(', ') : '—' }}</td>
                <td class="c-aksi">
                    <label style="display:flex;gap:8px;align-items:center;justify-content:flex-end">
                        <input type="checkbox" name="modul[]" value="{{ $m['kode'] }}" @checked(old('modul') ? in_array($m['kode'], old('modul'), true) : $m['aktif'])>

                    </label>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @error('modul')<p class="ff-galat" role="alert">{{ $message }}</p>@enderror
    <div style="padding:16px 0">
        <button class="btn" type="submit" style="min-height:48px">Simpan pengaturan</button>
    </div>
</form>
@endsection
