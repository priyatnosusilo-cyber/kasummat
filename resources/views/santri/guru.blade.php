@extends('layouts.app')
@section('judul', 'Guru & absen')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('santri') ?? 'TPQ' }} · absen datang guru</span>
@endsection
@section('kembali', route('santri.daftar'))
@section('kembali_teks', 'Data santri dan guru')
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('santri.guru') }}" class="ff-aksi">
        <label for="tanggal-absen" class="sr-only">Tanggal absen</label>
        <input id="tanggal-absen" class="input" type="date" name="tanggal" value="{{ $tanggal->toDateString() }}" max="{{ today()->toDateString() }}" onchange="this.form.submit()" style="width:200px">
        <button class="btn-garis" type="submit">Tampilkan</button>
    </form>
    <div class="ff-aksi ff-spacer">
        <a href="{{ route('santri.guru.rekap', ['bulan' => $tanggal->format('Y-m')]) }}" class="btn-garis">Rekap bulanan</a>
    </div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

<div class="ff-seksi" style="margin-top:14px"><h2>Absen {{ $tanggal->translatedFormat('l, d F Y') }}</h2><span class="meta">{{ $absen->where('status', 'hadir')->count() }} hadir dari {{ $hariIni->count() }} guru</span></div>
@if ($hariIni->isEmpty())
    <x-kosong apa="Belum ada guru" lalu="Tambahkan guru di bagian bawah halaman ini" />
@else
    <form method="POST" action="{{ route('santri.guru.absen') }}" style="padding:0 var(--pad);max-width:720px">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
        @foreach ($hariIni as $g)
            @php $a = $absen->get($g->id); @endphp
            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;padding:8px 0;border-bottom:1px solid var(--hairline)">
                <b style="flex:1 1 160px;overflow-wrap:anywhere">{{ $g->nama }}@if ($g->kelas)<span class="kal-catatan" style="margin-left:6px">{{ $g->kelas->nama }}</span>@endif</b>
                <input type="hidden" name="lama[{{ $g->id }}]" value="{{ $a?->status }}|{{ $a?->jamPendek() }}">
                <select class="input" name="status[{{ $g->id }}]" aria-label="Status {{ $g->nama }}" style="width:130px" @disabled(! $bisaUbah)>
                    <option value="">—</option>
                    @foreach (\App\Models\AbsenGuru::STATUS as $k => $label)<option value="{{ $k }}" @selected($a?->status === $k)>{{ $label }}</option>@endforeach
                </select>
                <input class="input" type="time" name="jam[{{ $g->id }}]" value="{{ $a?->jamPendek() }}" aria-label="Jam datang {{ $g->nama }}" style="width:120px" @disabled(! $bisaUbah)>
            </div>
        @endforeach
        @if ($bisaUbah)
            <p class="kal-catatan" style="margin:8px 0">Hadir tanpa jam memakai jam sekarang (hanya untuk hari ini).</p>
            <button class="btn" type="submit" style="min-height:48px">Simpan absen</button>
        @endif
    </form>
@endif

@if ($bisaUbah)
    <div class="ff-seksi" style="margin-top:28px"><h2>Tautan absen untuk HP bersama</h2><span class="meta">{{ $tautan ? 'Aktif' : 'Belum dibuat' }}</span></div>
    <div style="padding:0 var(--pad);max-width:720px">
        <p class="kal-catatan" style="margin:0 0 8px">Buka tautan ini di HP atau tablet di TPQ yang <b>tidak</b> login. Guru cukup menekan namanya.</p>
        @if ($tautan)
            <input class="input" readonly value="{{ $tautan }}" aria-label="Tautan absen" onfocus="this.select()" style="width:100%">
        @endif
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">
            <form method="POST" action="{{ route('santri.guru.tautan') }}">@csrf<button class="btn-garis" type="submit">{{ $tautan ? 'Ganti tautan' : 'Buat tautan' }}</button></form>
            @if ($tautan)
                <form method="POST" action="{{ route('santri.guru.tautan.matikan') }}">@csrf @method('DELETE')<button class="btn-garis bahaya" type="submit">Matikan</button></form>
            @endif
        </div>
    </div>

    <div class="ff-seksi" style="margin-top:28px"><h2>Daftar guru</h2><span class="meta">{{ $guru->count() }} guru</span></div>
    <div style="padding:0 var(--pad);display:grid;gap:8px;max-width:760px">
        @foreach ($guru as $g)
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;border:1px solid var(--hairline-strong);border-radius:8px;padding:8px 10px">
                <form method="POST" action="{{ route('santri.guru.perbarui', $g) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;flex:1">
                    @csrf @method('PUT')
                    <input class="input" name="nama" required maxlength="120" value="{{ $g->nama }}" aria-label="Nama guru" style="width:180px">
                    <input class="input" name="telp" maxlength="30" value="{{ $g->telp }}" placeholder="No. HP" aria-label="No. HP {{ $g->nama }}" style="width:140px">
                    <select class="input" name="kelas_id" aria-label="Kelas {{ $g->nama }}" style="width:150px">
                        <option value="">Tanpa kelas</option>
                        @foreach ($kelas as $k)<option value="{{ $k->id }}" @selected($g->kelas_id === $k->id)>{{ $k->nama }}</option>@endforeach
                    </select>
                    <label style="display:flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" name="aktif" value="1" @checked($g->aktif)> Aktif</label>
                    <button class="btn-garis" type="submit" style="min-height:36px">Simpan</button>
                </form>
                @if ($g->absen_count === 0)
                    <form method="POST" action="{{ route('santri.guru.hapus', $g) }}" data-tanya="{{ 'Hapus '.$g->nama.'?' }}" onsubmit="return confirm(this.dataset.tanya)">
                        @csrf @method('DELETE')
                        <button class="btn-garis bahaya" type="submit" style="min-height:36px">Hapus</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
    <form method="POST" action="{{ route('santri.guru.simpan') }}" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end;padding:0 var(--pad) 16px;margin-top:12px;max-width:760px">
        @csrf
        <div class="ff-field"><label for="guru-nama">Nama guru baru</label><input id="guru-nama" class="input" name="nama" required maxlength="120" autocomplete="off"></div>
        <div class="ff-field"><label for="guru-telp">No. HP (opsional)</label><input id="guru-telp" class="input" name="telp" maxlength="30" autocomplete="off"></div>
        <div class="ff-field"><label for="guru-kelas">Kelas</label>
            <select id="guru-kelas" class="input" name="kelas_id">
                <option value="">Tanpa kelas</option>
                @foreach ($kelas as $k)<option value="{{ $k->id }}">{{ $k->nama }}</option>@endforeach
            </select>
        </div>
        <button class="btn" type="submit" style="min-height:48px">+ Tambah guru</button>
    </form>
@endif
@endsection
