@extends('layouts.app')
@section('judul', 'Data santri dan guru')
@section('subjudul')
<span class="kal-judul-m">Organisasi · {{ \App\Support\SubLembaga::nama('santri') ?? 'peserta didik TPQ' }}</span>
@endsection
@section('kelas_isi', 'penuh')

@section('filter')
    <form method="GET" action="{{ route('santri.daftar') }}" class="ff-aksi">
        <label for="cari" class="sr-only">Cari nama santri</label>
        <input id="cari" class="input" name="cari" value="{{ $cari }}" placeholder="Cari nama" style="width:220px">
        <label for="kelas-filter" class="sr-only">Filter kelas</label>
        <select id="kelas-filter" class="input" name="kelas" style="width:180px">
            <option value="">Semua kelas</option>
            @foreach ($kelas as $k)
                <option value="{{ $k->id }}" @selected((string) $kelasDipilih === (string) $k->id)>{{ $k->nama }}</option>
            @endforeach
        </select>
        <button class="btn-garis" type="submit">Tampilkan</button>
    </form>
    <div class="ff-aksi ff-spacer">
        <a href="{{ route('santri.guru') }}" class="btn-garis">Guru & absen</a>
        <a href="{{ route('santri.infaq') }}" class="btn-garis">Infaq pendidikan</a>
        @if ($bisaUbah)<a href="{{ route('impor') }}#impor-santri" class="btn-garis">Impor dari Excel</a>@endif
    </div>
@endsection

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

{{-- Form tambah diletakkan di atas daftar agar langsung terlihat, terutama di HP. --}}
@if ($bisaUbah)
    <div class="ff-seksi" style="margin-top:14px"><h2>Tambah santri</h2></div>
    <div style="padding:0 var(--pad);margin-top:10px;max-width:920px">
        @include('santri._form', [
            'santri' => null,
            'kelas' => $kelas,
            'aksi' => route('santri.simpan'),
            'metode' => 'POST',
            'tombol' => '+ Tambah santri',
            'awalan' => 'tambah',
        ])
    </div>

    <div class="ff-seksi" style="margin-top:22px"><h2>Kelas</h2><span class="meta">{{ $kelas->count() }} kelas</span></div>
    <div style="padding:0 var(--pad);margin-top:10px;display:grid;gap:8px;max-width:760px">
        @forelse ($kelas as $k)
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;border:1px solid var(--hairline-strong);border-radius:8px;padding:8px 10px">
                <form method="POST" action="{{ route('santri.kelas.perbarui', $k) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;flex:1">
                    @csrf
                    @method('PUT')
                    <label class="sr-only" for="kelas-nama-{{ $k->id }}">Nama kelas</label>
                    <input id="kelas-nama-{{ $k->id }}" class="input" name="nama" required maxlength="80" value="{{ $k->nama }}" style="width:170px">
                    <label class="sr-only" for="kelas-urut-{{ $k->id }}">Urutan</label>
                    <input id="kelas-urut-{{ $k->id }}" class="input" type="number" min="0" max="9999" name="urutan" value="{{ $k->urutan }}" style="width:90px">
                    <button class="btn-garis" type="submit" style="min-height:36px">Simpan</button>
                </form>
                <span class="meta">{{ $k->santri_count }} santri</span>
                <form method="POST" action="{{ route('santri.kelas.hapus', $k) }}" data-tanya="{{ 'Hapus kelas '.$k->nama.'?' }}" onsubmit="return confirm(this.dataset.tanya)">
                    @csrf
                    @method('DELETE')
                    <button class="btn-garis" type="submit" style="min-height:36px" @disabled($k->santri_count > 0) title="{{ $k->santri_count > 0 ? 'Pindahkan santri dulu sebelum menghapus kelas ini' : 'Hapus kelas' }}">Hapus</button>
                </form>
            </div>
        @empty
            <span class="c-sub">Belum ada kelas. Tambahkan kelas di bawah.</span>
        @endforelse
    </div>
    <form method="POST" action="{{ route('santri.kelas.simpan') }}" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end;padding:0 var(--pad);margin-top:12px;max-width:620px">
        @csrf
        <div class="ff-field"><label for="knama">Nama kelas baru</label><input id="knama" class="input" name="nama" required maxlength="80" placeholder="Mis. Jilid 1" autocomplete="off"></div>
        <div class="ff-field"><label for="kurut">Urutan</label><input id="kurut" class="input" type="number" min="0" name="urutan" value="100"></div>
        <div><button class="btn-garis" type="submit" style="min-height:48px;white-space:nowrap">+ Tambah kelas</button></div>
    </form>
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Daftar santri</h2><span class="meta">{{ $daftar->where('aktif', true)->count() }} aktif · {{ $daftar->count() }} tercatat</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada santri" lalu="Tambahkan santri di atas" />
@else
    <table class="tabel">
        <thead><tr><th></th><th>Nama</th><th>Kelas</th><th class="c-hidden">Wali</th><th class="c-hidden">Telepon</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $s)
            <tr style="{{ $s->aktif ? '' : 'opacity:.55' }}">
                <td style="width:52px">
                    @if ($s->foto_path)
                        <img src="{{ route('santri.foto', $s) }}" alt="Foto {{ $s->nama }}" loading="lazy" style="width:40px;height:40px;object-fit:cover;border-radius:50%">
                    @else
                        <span style="display:grid;place-items:center;width:40px;height:40px;border-radius:50%;background:var(--mist);color:var(--deep);font-weight:700">{{ mb_substr($s->nama, 0, 1) }}</span>
                    @endif
                </td>
                <td class="c-utama">{{ $s->nama }}</td>
                <td>{{ $s->kelas?->nama ?? '—' }}</td>
                <td class="c-hidden">{{ $s->nama_wali }}</td>
                <td class="c-hidden mono">{{ $s->telp_wali ?? '—' }}</td>
                <td>{{ $s->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                <td class="c-aksi">
                    @if ($bisaUbah)
                        <a href="{{ route('santri.ubah', $s) }}" style="color:var(--primary);text-decoration:underline;font-size:12.5px">Ubah</a>
                        <form method="POST" action="{{ route('santri.status', $s) }}" style="display:inline">
                            @csrf
                            @method('PUT')
                            <button class="btn-garis" type="submit" style="font-size:12.5px;min-height:30px">{{ $s->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
