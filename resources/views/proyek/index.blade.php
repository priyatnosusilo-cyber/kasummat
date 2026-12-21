@extends('layouts.app')
@section('judul', 'Proyek')
@section('subjudul')
<span class="kal-judul-m">Keuangan · kantong dana proyek</span>
@endsection
@section('kelas_isi', 'penuh')

@section('isi')
<div style="padding:0 var(--pad)">
    <p class="kal-catatan" style="margin:14px 0 0">Proyek adalah kantong dana di dalam buku kas. Transaksi yang dipilih proyek dihitung di kas dan di laporan proyek.</p>
    @include('kas._catatan-dana-bebas', ['gaya' => 'margin:6px 0 0'])
</div>

<div class="ff-seksi" style="margin-top:14px"><h2>Daftar proyek</h2><span class="meta">{{ $daftar->count() }} proyek</span></div>
@if ($daftar->isEmpty())
    <x-kosong apa="Belum ada proyek" lalu="Tambahkan proyek pertama di bawah" />
@else
    <table class="tabel">
        <thead><tr><th>Proyek</th><th class="c-hidden">Tipe</th><th class="num">Target</th><th class="num">Realisasi keluar</th><th class="c-hidden">Masuk</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($daftar as $row)
            @php $p = $row['proyek']; @endphp
            <tr>
                <td class="c-utama">{{ $p->nama }}</td>
                <td class="c-sub" data-label="Tipe">{{ $tipe[$p->tipe] ?? $p->tipe }}</td>
                <td class="num c-sub" data-label="Target">{{ \App\Support\Rupiah::format($p->anggaran) }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($row['keluar']) }}</td>
                <td class="num c-sub" data-label="Masuk">{{ \App\Support\Rupiah::format($row['masuk']) }}</td>
                <td class="c-sub" data-label="Status">{{ $status[$p->status] ?? $p->status }}</td>
                <td class="c-aksi"><a href="{{ route('proyek.lihat', $p) }}" style="color:var(--primary);text-decoration:underline">Buka</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

<div class="ff-seksi" style="margin-top:24px"><h2>Tambah proyek</h2></div>
<form method="POST" action="{{ route('proyek.simpan') }}" class="ff-form-tiga" style="padding:0 var(--pad);max-width:900px">
    @csrf
    <div class="ff-field"><label for="nama">Nama proyek</label><input id="nama" class="input" name="nama" required maxlength="150" placeholder="Mis. Renovasi atap"></div>
    @if ($unit->isNotEmpty())<div class="ff-field"><label for="unit_id">Pos sub lembaga</label><select id="unit_id" class="input" name="unit_id"><option value="">Umum</option>@foreach ($unit as $u)@if ($u->aktif)<option value="{{ $u->id }}">{{ $u->nama }}</option>@endif @endforeach</select></div>@endif
    <div class="ff-field"><label for="tipe">Tipe</label><select id="tipe" class="input" name="tipe">@foreach ($tipe as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div class="ff-field"><label for="anggaran">Target (Rp)</label><input id="anggaran" class="input" type="number" min="0" name="anggaran" value="0" required></div>
    <div style="grid-column:1/-1"><button class="btn" type="submit" style="min-height:48px">Simpan proyek</button></div>
</form>
@endsection
