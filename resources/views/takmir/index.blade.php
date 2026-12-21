@extends('layouts.app')
@section('judul', 'Struktur takmir')
@section('subjudul')
<span class="kal-judul-m">{{ \App\Support\SubLembaga::nama('takmir') ?? 'Organisasi' }} · {{ $aktif ? $aktif->nama : 'Belum ada periode' }}</span>
@endsection

@section('isi')
{{-- Periode --}}
@if ($aktif)
    <p class="kal-catatan" style="margin:14px 0 0">
        Periode aktif: <b>{{ $aktif->nama }}</b> · mulai {{ $aktif->mulai->translatedFormat('d M Y') }}
        @if ($aktif->sk_nomor) · SK {{ $aktif->sk_nomor }}@endif
    </p>
@endif

@if ($bisaUbah)
    <details style="margin-top:10px" @if (! $aktif) open @endif>
        <summary style="cursor:pointer;color:var(--primary);font-weight:600">{{ $aktif ? 'Buat periode baru' : 'Buat periode pertama' }}</summary>
        <form method="POST" action="{{ route('takmir.periode.simpan') }}" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));align-items:end;margin-top:10px;max-width:760px">
            @csrf
            <div class="ff-field"><label for="pnama">Nama periode</label><input id="pnama" class="input" name="nama" required maxlength="120" value="Kepengurusan {{ now()->year }}–{{ now()->year + 5 }}"></div>
            <div class="ff-field"><label for="pmulai">Mulai</label><input id="pmulai" class="input" type="date" name="mulai" required value="{{ now()->toDateString() }}"></div>
            <div class="ff-field"><label for="sknomor">Nomor SK (opsional)</label><input id="sknomor" class="input" name="sk_nomor" maxlength="80"></div>
            <div class="ff-field"><label for="sktgl">Tanggal SK (opsional)</label><input id="sktgl" class="input" type="date" name="sk_tanggal"></div>
            <div><button class="btn" type="submit" style="min-height:48px">Simpan periode</button></div>
        </form>
    </details>
@endif

{{-- Pengurus aktif --}}
<div class="ff-seksi" style="margin-top:22px"><h2>Pengurus aktif</h2><span class="meta">{{ $pengurusAktif->count() }} orang</span></div>

{{-- Form tambah pengurus di atas tabel, supaya langsung terlihat tanpa menggulir (terutama di HP). --}}
@if ($bisaUbah && $aktif)
    <form method="POST" action="{{ route('takmir.pengurus.simpan') }}" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end;margin:12px 0">
        @csrf
        <input type="hidden" name="periode_id" value="{{ $aktif->id }}">
        <div class="ff-field"><label for="tpj">Jabatan</label>
            <select id="tpj" class="input" name="jabatan_id" required>
                <option value="">— pilih jabatan —</option>
                @foreach ($jabatan->where('aktif', true) as $j)
                    <option value="{{ $j->id }}">{{ $j->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="ff-field"><label for="tpn">Nama</label><input id="tpn" class="input" name="nama" required maxlength="120" placeholder="Nama pengurus" autocomplete="off"></div>
        <div class="ff-field"><label for="tpm">Mulai menjabat</label><input id="tpm" class="input" type="date" name="mulai" required value="{{ now()->toDateString() }}"></div>
        <div><button class="btn" type="submit" style="min-height:48px;white-space:nowrap">+ Tambah pengurus</button></div>
    </form>
@endif

<table class="tabel">
    <thead>
        <tr>
            <th>Jabatan</th>
            <th>Nama</th>
            <th>Mulai</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    @forelse ($pengurusAktif as $p)
        <tr>
            <td class="c-utama">{{ $p->jabatan }}</td>
            <td>{{ $p->nama }}</td>
            <td class="mono">{{ $p->mulai->translatedFormat('d M Y') }}</td>
            <td class="c-aksi">
                @if ($bisaUbah)
                    <details>
                        <summary style="font-size:12.5px;color:var(--primary);text-decoration:underline;cursor:pointer">Ganti</summary>
                        <form method="POST" action="{{ route('takmir.pengurus.ganti', $p) }}" style="display:grid;gap:6px;margin-top:6px;min-width:200px">
                            @csrf
                            @method('PUT')
                            <input class="input" type="date" name="selesai" required min="{{ $p->mulai->toDateString() }}" aria-label="Tanggal selesai menjabat">
                            <input class="input" name="catatan" maxlength="255" placeholder="Alasan (opsional)" aria-label="Alasan pergantian">
                            <button class="btn-garis" type="submit">Catat selesai</button>
                        </form>
                    </details>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="c-sub">Belum ada pengurus.</td></tr>
    @endforelse

    </tbody>
</table>

{{-- Riwayat --}}
<div class="ff-seksi" style="margin-top:24px"><h2>Riwayat pergantian</h2><span class="meta">{{ $riwayat->count() }} catatan</span></div>
@if ($riwayat->isEmpty())
    <p class="c-sub" style="margin:10px 0">Belum ada pergantian.</p>
@else
    <table class="tabel">
        <thead><tr><th>Jabatan</th><th>Nama</th><th>Masa jabatan</th><th class="c-hidden">Catatan</th></tr></thead>
        <tbody>
        @foreach ($riwayat as $p)
            <tr>
                <td class="c-utama">{{ $p->jabatan }}</td>
                <td>{{ $p->nama }}</td>
                <td class="mono">{{ $p->mulai->translatedFormat('d M Y') }} – {{ $p->selesai->translatedFormat('d M Y') }}</td>
                <td class="c-hidden">{{ $p->catatan ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

{{-- Jabatan yang bisa diatur --}}
<div class="ff-seksi" style="margin-top:24px"><h2>Jabatan</h2><span class="meta">Bisa ditambah, diubah, dan dinonaktifkan</span></div>
@if ($bisaUbah)
    <form method="POST" action="{{ route('takmir.jabatan.simpan') }}" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end;margin:12px 0">
        @csrf
        <div class="ff-field"><label for="jnama">Nama jabatan baru</label><input id="jnama" class="input" name="nama" required maxlength="80" placeholder="Mis. Ketua bidang dakwah" autocomplete="off"></div>
        <div class="ff-field"><label for="jurut">Urutan</label><input id="jurut" class="input" type="number" min="0" name="urutan" value="100"></div>
        <div><button class="btn" type="submit" style="min-height:48px;white-space:nowrap">+ Tambah jabatan</button></div>
    </form>
@endif
<table class="tabel">
    <thead><tr><th>Nama jabatan</th><th>Urutan</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($jabatan as $j)
        <tr>
            <td class="c-utama">{{ $j->nama }}</td>
            <td class="mono">{{ $j->urutan }}</td>
            <td>{{ $j->aktif ? 'Aktif' : 'Nonaktif' }}</td>
            <td class="c-aksi">
                @if ($bisaUbah)
                    <details>
                        <summary style="font-size:12.5px;color:var(--primary);text-decoration:underline;cursor:pointer">Ubah</summary>
                        <form method="POST" action="{{ route('takmir.jabatan.ubah', $j) }}" style="display:grid;gap:6px;margin-top:6px;min-width:220px">
                            @csrf
                            @method('PUT')
                            <input class="input" name="nama" required maxlength="80" value="{{ $j->nama }}" aria-label="Nama jabatan">
                            <input class="input" type="number" min="0" name="urutan" required value="{{ $j->urutan }}" aria-label="Urutan">
                            <label style="display:flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" name="aktif" value="1" @checked($j->aktif)> Aktif</label>
                            <button class="btn-garis" type="submit">Simpan</button>
                        </form>
                        <form method="POST" action="{{ route('takmir.jabatan.hapus', $j) }}" style="margin-top:6px">
                            @csrf
                            @method('DELETE')
                            <button class="btn-garis bahaya" type="submit" style="font-size:12.5px">Hapus</button>
                        </form>
                    </details>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="c-sub">Belum ada jabatan.</td></tr>
    @endforelse
    </tbody>
</table>

@endsection
