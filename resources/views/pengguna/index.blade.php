@extends('layouts.app')
@section('judul', 'Pengguna dan akses')
@section('subjudul')
<span class="kal-judul-m">Pengaturan · peran dan tab yang boleh dibuka</span>
@endsection
@section('kembali', route('modul'))
@section('kembali_teks', 'Modul')

@section('isi')
<p class="kal-catatan" style="margin:14px 0 0">Ketua selalu bisa membuka semua tab. Untuk pengguna lain, centang tab yang boleh mereka buka. Peran menentukan apa yang boleh diubah di dalam tab itu.</p>

@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif
<div class="ff-seksi" style="margin-top:14px"><h2>Daftar pengguna</h2><span class="meta">{{ $daftar->count() }} orang</span></div>
<div style="overflow-x:auto">
<table class="tabel">
    <thead><tr><th>Nama</th><th>Peran</th><th>Tab yang boleh dibuka</th><th></th></tr></thead>
    <tbody>
    @foreach ($daftar as $u)
        @php $peranSekarang = $u->getRoleNames()->first() ?? 'petugas-kas'; $tabAktif = $u->tab_akses ?? \App\Support\TabAkses::untuk($u); @endphp
        <tr>
            <td colspan="4" style="padding:0">
                <form method="POST" action="{{ route('pengguna.ubah', $u) }}" class="ff-akses-baris">
                    @csrf
                    @method('PUT')
                    <div>
                        <div class="c-utama" style="font-weight:600">{{ $u->name }}@if ($u->nonaktif())<span class="ff-lencana-nonaktif">Nonaktif</span>@endif</div>
                        <div class="id">{{ $u->email }}</div>
                        <select class="input" name="peran" aria-label="Peran {{ $u->name }}" style="margin-top:6px">
                            @foreach ($peran as $kunci => $label)
                                <option value="{{ $kunci }}" @selected($peranSekarang === $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:8px 16px">
                        @foreach ($tab as $kunci => $label)
                            <label style="display:flex;gap:6px;align-items:center;font-size:13.5px;white-space:nowrap">
                                <input type="checkbox" name="tabs[]" value="{{ $kunci }}" @checked(in_array($kunci, $tabAktif, true))> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <button class="btn" type="submit" style="min-height:44px">Simpan</button>
                </form>
                <div class="ff-akun-aksi">
                    @if ($u->id === auth()->id())
                        <a href="{{ route('akun.sandi') }}" class="btn-garis" style="min-height:40px">Ganti kata sandi saya</a>
                    @else
                        <details>
                            <summary>Reset kata sandi</summary>
                            <form method="POST" action="{{ route('pengguna.sandi', $u) }}">
                                @csrf
                                @method('PUT')
                                <div class="ff-field">
                                    <label for="sandi-{{ $u->id }}">Kata sandi baru {{ $u->name }} (minimal 8)</label>
                                    <input id="sandi-{{ $u->id }}" class="input" type="password" name="password" required minlength="8" autocomplete="new-password">
                                </div>
                                <button class="btn" type="submit" style="min-height:44px">Simpan kata sandi baru</button>
                            </form>
                        </details>
                        <form method="POST" action="{{ route('pengguna.status', $u) }}" @if (! $u->nonaktif()) onsubmit="return confirm('Nonaktifkan {{ addslashes($u->name) }}? Orang ini tidak bisa masuk lagi, riwayat catatannya tetap ada.')" @endif>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="aksi" value="{{ $u->nonaktif() ? 'aktifkan' : 'nonaktifkan' }}">
                            <button class="btn-garis" type="submit" style="min-height:40px">{{ $u->nonaktif() ? 'Aktifkan kembali' : 'Nonaktifkan' }}</button>
                        </form>
                        @if ($bisaHapus[$u->id] ?? false)
                            <form method="POST" action="{{ route('pengguna.hapus', $u) }}" onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}? Akun ini belum punya catatan apa pun, dan penghapusan tidak bisa dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn-garis" type="submit" style="min-height:40px;color:#b91c1c;border-color:#b91c1c">Hapus akun</button>
                            </form>
                        @endif
                    @endif
                </div>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>

<div class="ff-seksi" style="margin-top:24px"><h2>Tambah pengguna</h2><span class="meta">Tab awal mengikuti peran jika tidak dicentang</span></div>
<form method="POST" action="{{ route('pengguna.simpan') }}" style="display:grid;gap:12px;padding:0 var(--pad);max-width:900px">
    @csrf
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
        <div class="ff-field"><label for="pn">Nama</label><input id="pn" class="input" name="nama" required maxlength="120"></div>
        <div class="ff-field"><label for="pe">Email</label><input id="pe" class="input" type="email" name="email" required maxlength="150"></div>
        <div class="ff-field"><label for="pp">Kata sandi (minimal 8)</label><input id="pp" class="input" type="password" name="password" required minlength="8"></div>
        <div class="ff-field"><label for="pr">Peran</label>
            <select id="pr" class="input" name="peran" required>@foreach ($peran as $kunci => $label)<option value="{{ $kunci }}">{{ $label }}</option>@endforeach</select>
        </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px 16px">
        @foreach ($tab as $kunci => $label)
            <label style="display:flex;gap:6px;align-items:center;font-size:13.5px;white-space:nowrap"><input type="checkbox" name="tabs[]" value="{{ $kunci }}"> {{ $label }}</label>
        @endforeach
    </div>
    <div><button class="btn" type="submit" style="min-height:48px">Tambah pengguna</button></div>
</form>
@endsection
