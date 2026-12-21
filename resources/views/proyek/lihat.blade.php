@extends('layouts.app')
@section('judul', 'Proyek')
@section('subjudul')
<span class="kal-judul-m">{{ $proyek->nama }}</span> <span class="kal-judul-h">{{ $status[$proyek->status] ?? $proyek->status }}</span>
@endsection
@section('kembali', route('proyek.daftar'))
@section('kembali_teks', 'Proyek')
@section('kelas_isi', 'penuh')

@section('filter')
    <div class="ff-aksi ff-spacer">
        <a href="{{ route('proyek.laporan.pdf', $proyek) }}" class="btn-garis">Unduh laporan PDF</a>
    </div>
@endsection

@section('kpi')
<div class="ff-kpi-band" style="--n: 4">
    <x-kpi label="Target" :nilai="\App\Support\Rupiah::format($proyek->anggaran)" :catatan="$tipe[$proyek->tipe] ?? $proyek->tipe" />
    <x-kpi label="Dana masuk" :nilai="\App\Support\Rupiah::format($masuk)" :catatan="$proyek->anggaran > 0 ? round($masuk / $proyek->anggaran * 100).'% pencapaian dari target' : 'Tanpa target'" />
    <x-kpi label="Realisasi keluar" :nilai="\App\Support\Rupiah::format($keluar)" catatan="Pengeluaran proyek" />
    <x-kpi label="Sisa target" :nilai="\App\Support\Rupiah::format($proyek->anggaran - $masuk)" :tier="$proyek->anggaran - $masuk < 0 ? 'tunggak' : null" catatan="Target dikurangi dana masuk" />
</div>
@endsection

@section('isi')
@if ($bisaUbah)
    <details style="padding:0 var(--pad);margin-top:14px">
        <summary style="cursor:pointer;color:var(--primary);font-weight:600">Ubah proyek</summary>
        <form method="POST" action="{{ route('proyek.ubah', $proyek) }}" style="display:grid;gap:10px;grid-template-columns:2fr 1fr 1fr;align-items:end;margin-top:10px;max-width:900px">
            @csrf
            @method('PUT')
            <div class="ff-field"><label for="nm">Nama</label><input id="nm" class="input" name="nama" required maxlength="150" value="{{ $proyek->nama }}"></div>
            <div class="ff-field"><label for="ang">Target (Rp)</label><input id="ang" class="input" type="number" min="0" name="anggaran" required value="{{ $proyek->anggaran }}"></div>
            <div class="ff-field"><label for="st">Status</label>
                <select id="st" class="input" name="status">@foreach ($status as $k => $l)<option value="{{ $k }}" @selected($proyek->status === $k)>{{ $l }}</option>@endforeach</select>
            </div>
            <input type="hidden" name="tipe" value="{{ $proyek->tipe }}">
            @if ($unit->isNotEmpty())<div class="ff-field"><label for="unit_id">Pos sub lembaga</label><select id="unit_id" class="input" name="unit_id"><option value="">Umum</option>@foreach ($unit as $u)<option value="{{ $u->id }}" @selected($proyek->unit_id === $u->id)>{{ $u->nama }}</option>@endforeach</select></div>@endif
            <div style="grid-column:1/-1"><button class="btn" type="submit" style="min-height:48px">Simpan perubahan</button></div>
        </form>
    </details>
@endif

{{-- Pos anggaran --}}
<div class="ff-seksi" style="margin-top:20px"><h2>Pos target</h2><span class="meta">{{ $pos->count() }} pos</span></div>
@if ($pos->isEmpty())
    <x-kosong apa="Belum ada pos target"lalu="Tambahkan pos di bawah, mis. Hewan, Pemotongan, Distribusi daging" />
@else
    <table class="tabel">
        <thead><tr><th>Pos</th><th class="num">Target</th><th class="num">Terpakai</th><th class="num">Sisa</th><th class="c-hidden">Progres</th>@if ($bisaUbah)<th></th>@endif</tr></thead>
        <tbody>
        @foreach ($pos as $row)
            @php $ps = $row['pos']; @endphp
            <tr>
                <td class="c-utama">{{ $ps->nama }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($ps->anggaran) }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($row['keluar']) }}</td>
                <td class="num c-kanan" style="color:{{ $row['sisa'] < 0 ? 'var(--tunggak-ink)' : 'inherit' }}">{{ \App\Support\Rupiah::format($row['sisa']) }}</td>
                <td class="c-hidden" style="min-width:120px">
                    <div style="background:var(--mist);height:8px;border-radius:4px"><div style="width:{{ $row['persen'] }}%;background:var(--deep);height:100%;border-radius:4px"></div></div>
                    <div class="id">{{ $row['persen'] }}% terpakai</div>
                </td>
                @if ($bisaUbah)
                    <td class="c-aksi">
                        <details>
                            <summary style="font-size:12.5px;color:var(--primary);text-decoration:underline;cursor:pointer">Ubah</summary>
                            <form method="POST" action="{{ route('pos.ubah', $ps) }}" style="display:grid;gap:6px;margin-top:6px;min-width:200px">
                                @csrf
                                @method('PUT')
                                <input class="input" name="nama" required maxlength="120" value="{{ $ps->nama }}" aria-label="Nama pos">
                                <input class="input" type="number" min="0" name="anggaran" required value="{{ $ps->anggaran }}" aria-label="Target pos">
                                <button class="btn-garis" type="submit">Simpan</button>
                            </form>
                            <form method="POST" action="{{ route('pos.hapus', $ps) }}" style="margin-top:6px">
                                @csrf
                                @method('DELETE')
                                <button class="btn-garis bahaya" type="submit" style="font-size:12.5px">Hapus</button>
                            </form>
                        </details>
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($bisaUbah)
    <form method="POST" action="{{ route('proyek.pos.simpan', $proyek) }}" style="display:grid;gap:10px;grid-template-columns:2fr 1fr auto;align-items:end;margin-top:12px;padding:0 var(--pad);max-width:800px">
        @csrf
        <div class="ff-field"><label for="pn">Nama pos</label><input id="pn" class="input" name="nama" required maxlength="120" placeholder="Mis. Hewan"></div>
        <div class="ff-field"><label for="pa">Target (Rp)</label><input id="pa" class="input" type="number" min="0" name="anggaran" required value="0"></div>
        <button class="btn" type="submit" style="min-height:48px">+ Tambah pos</button>
    </form>
@endif

{{-- Catat transaksi --}}
@if ($bisaCatat && $proyek->status !== 'ditutup')
    <details style="padding:0 var(--pad);margin-top:18px">
        <summary style="cursor:pointer;color:var(--primary);font-weight:600">+ Catat transaksi proyek ini</summary>
        <form method="POST" action="{{ route('proyek.transaksi', $proyek) }}" style="display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end;margin-top:10px;max-width:900px">
            @csrf
            <div class="ff-field"><label for="ptgl">Tanggal</label><input id="ptgl" class="input" type="date" name="tanggal" required value="{{ now()->toDateString() }}"></div>
            <div class="ff-field"><label for="pjns">Jenis</label><select id="pjns" class="input" name="jenis"><option value="keluar">Keluar</option><option value="masuk">Masuk</option></select></div>
            <div class="ff-field"><label for="pakn">Akun</label><select id="pakn" class="input" name="akun_id" required>@foreach ($akun as $a)<option value="{{ $a->id }}">{{ $a->nama }}</option>@endforeach</select></div>
            <div class="ff-field"><label for="ppos">Pos target</label>
                <select id="ppos" class="input" name="pos_id"><option value="">Tanpa pos</option>@foreach ($pos as $row)<option value="{{ $row['pos']->id }}">{{ $row['pos']->nama }}</option>@endforeach</select>
            </div>
            <div class="ff-field"><label for="pjml">Jumlah (Rp)</label><input id="pjml" class="input" type="number" min="1" name="jumlah" required></div>
            <div class="ff-field" style="grid-column:span 2"><label for="pura">Uraian</label><input id="pura" class="input" name="uraian" required maxlength="255"></div>
            <div><button class="btn" type="submit" style="min-height:48px">Catat</button></div>
        </form>
    </details>
@endif

@if ($infaqBarang->isNotEmpty())
    <div class="ff-seksi" style="margin-top:20px"><h2>Infaq barang untuk proyek ini</h2><span class="meta">{{ $infaqBarang->count() }} catatan</span></div>
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Barang</th><th class="c-hidden">Donatur</th><th class="num">Diterima</th><th class="num">Dipakai di proyek</th></tr></thead>
        <tbody>
        @foreach ($infaqBarang as $b)
            <tr>
                <td class="mono" style="white-space:nowrap">{{ $b->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama"><a href="{{ route('infaq-barang.lihat', $b) }}" style="color:var(--primary)">{{ $b->nama_barang }}</a></td>
                <td class="c-hidden">{{ $b->anonim ? 'Hamba Allah' : ($b->donatur ?? '—') }}</td>
                <td class="num">{{ number_format($b->jumlah, 0, ',', '.') }} {{ $b->satuan }}</td>
                <td class="num">{{ number_format((int) ($barangDipakai[$b->id] ?? 0), 0, ',', '.') }} {{ $b->satuan }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="kal-catatan" style="margin:6px var(--pad) 0">Infaq barang tidak masuk buku kas, jadi tidak menambah dana masuk proyek.</p>
@endif

<div class="ff-seksi" style="margin-top:20px"><h2>Transaksi proyek</h2><span class="meta">{{ $transaksi->count() }} transaksi</span></div>
@if ($transaksi->isEmpty())
    <x-kosong apa="Belum ada transaksi untuk proyek ini" lalu="Catat transaksi dengan tombol di atas" />
@else
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Uraian</th><th class="c-hidden">Akun</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
        @foreach ($transaksi as $t)
            <tr>
                <td class="mono">{{ $t->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $t->uraian }}@if ($t->pos)<div class="id">Pos: {{ $t->pos->nama }}</div>@endif</td>
                <td class="c-hidden">{{ $t->akun->nama }}</td>
                <td class="num c-kanan" style="color:{{ $t->jenis === 'keluar' ? 'var(--tunggak-ink)' : 'var(--lunas-ink)' }}">{{ $t->jenis === 'keluar' ? '−' : '+' }}{{ \App\Support\Rupiah::format($t->jumlah) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
