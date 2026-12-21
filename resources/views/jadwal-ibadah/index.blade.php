@extends('layouts.app')
@section('judul', 'Jadwal ibadah')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('jadwal') ?? 'Jadwal' }} · {{ $bulan->translatedFormat('F Y') }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <div class="ff-aksi">
        <a href="{{ route('jadwal-ibadah', ['bulan' => $sebelumnya]) }}" class="btn-garis" aria-label="Bulan sebelumnya">‹</a>
        <form method="GET" class="ff-field" style="width:170px">
            <label for="bulan" class="sr-only">Pilih bulan</label>
            <input id="bulan" type="month" name="bulan" value="{{ $bulan->format('Y-m') }}" class="input" onchange="this.form.submit()">
        </form>
        <a href="{{ route('jadwal-ibadah', ['bulan' => $berikutnya]) }}" class="btn-garis" aria-label="Bulan berikutnya">›</a>
    </div>
    <div class="ff-aksi ff-spacer">
        <a href="{{ route('jadwal-ibadah.ramadan') }}" class="btn-garis">Jadwal Ramadan</a>
        @if ($bisaUbah)
            <form method="POST" action="{{ route('jadwal-ibadah.buat') }}">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan->format('Y-m') }}">
                <button class="btn" type="submit">Buat jadwal bulan ini</button>
            </form>
        @endif
    </div>
@endsection

@section('isi')
{{-- Formulir tambah ditaruh di atas agar langsung terlihat sebelum daftar. --}}
@if ($bisaUbah)
    <div class="ff-seksi" style="margin-top:14px"><h2>Tambah petugas</h2><span class="meta">Petugas yang nonaktif tidak masuk pembagian baru</span></div>
    <form method="POST" action="{{ route('petugas-ibadah.simpan') }}" class="ff-form-baris" style="--kolom: 1fr 1fr auto; margin-top:12px">
        @csrf
        <div class="ff-field">
            <label for="nama">Nama petugas</label>
            <input id="nama" class="input" name="nama" required maxlength="120" value="{{ old('nama') }}">
        </div>
        <div class="ff-field">
            <label for="kontak">Kontak (opsional)</label>
            <input id="kontak" class="input" name="kontak" maxlength="60" value="{{ old('kontak') }}">
        </div>
        <button class="btn" type="submit">Tambah petugas</button>
    </form>
@endif

<p class="kal-catatan" style="margin-top:24px">Jadwal dibuat per pekan (Senin sampai Ahad). Imam sholat dan muadzin bertugas satu pekan penuh. Khatib dan imam Jumat bertugas pada hari Jumat pekan itu. Tanggal yang sudah terisi tidak diubah saat jadwal dibuat ulang.</p>

<div class="ff-seksi"><h2>Jadwal mingguan</h2><span class="meta">{{ $petugas->where('aktif', true)->count() }} petugas aktif</span></div>
<table class="tabel">
    <thead>
        <tr>
            <th>Pekan</th>
            <th>Imam sholat</th>
            <th>Muadzin</th>
            <th>Khatib Jumat</th>
            <th>Imam Jumat</th>
        </tr>
    </thead>
    <tbody>
    @foreach ($baris as $b)
        <tr>
            <td class="c-utama">
                <span class="mono">{{ $b['senin']->translatedFormat('d M') }} – {{ $b['senin']->copy()->addDays(6)->translatedFormat('d M Y') }}</span>
                <div class="id">Senin {{ $b['senin']->translatedFormat('d M') }} · {{ $b['pasaranSenin'] }}</div>
                <div class="id">Jumat {{ $b['jumat']->translatedFormat('d M') }} · {{ $b['pasaranJumat'] }}</div>
            </td>
            @foreach (['imam_sholat' => 'Imam sholat', 'muadzin' => 'Muadzin', 'khatib_jumat' => 'Khatib Jumat', 'imam_jumat' => 'Imam Jumat'] as $jenis => $labelJenis)
                @php $j = $b['sel'][$jenis] ?? false; @endphp
                <td data-label="{{ $labelJenis }}">
                    @if ($j === false)
                        <span class="c-sub">Belum diisi</span>
                    @else
                        <span>{{ $j->petugas?->nama ?? 'Belum diisi' }}</span>
                        @if ($j->pengganti)<div class="id">Pengganti: {{ $j->pengganti->nama }}</div>@endif
                        @if ($j->catatan)<div class="id">{{ $j->catatan }}</div>@endif
                        @if ($bisaUbah)<div><a href="{{ route('jadwal-ibadah.ubah', $j) }}" class="id" style="color:var(--primary);text-decoration:underline">Ubah</a></div>@endif
                    @endif
                </td>
            @endforeach
        </tr>
    @endforeach
    </tbody>
</table>

<div class="ff-seksi" style="margin-top:24px"><h2>Petugas</h2><span class="meta">Daftar petugas</span></div>
<table class="tabel">
    <thead><tr><th>Nama</th><th>Kontak</th><th>Status</th>@if ($bisaUbah)<th></th>@endif</tr></thead>
    <tbody>
    @forelse ($petugas as $p)
        <tr>
            <td class="c-utama">{{ $p->nama }}</td>
            <td class="c-hidden">{{ $p->kontak ?? '—' }}</td>
            <td>{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</td>
            @if ($bisaUbah)
                <td class="c-aksi">
                    <form method="POST" action="{{ route('petugas-ibadah.status', $p) }}">
                        @csrf
                        @method('PUT')
                        <button class="btn-garis" type="submit">{{ $p->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="4" class="c-sub">Belum ada petugas. Tambahkan lewat formulir di atas.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
