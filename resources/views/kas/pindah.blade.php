@extends('layouts.app')
@section('judul', 'Pindah dana')
@section('subjudul')
<span class="kal-judul-m">Buku kas · antar pos dan proyek · khusus ketua</span>
@endsection
@section('kembali', route('kas'))
@section('kembali_teks', 'Buku kas')

@php use App\Support\Rupiah; @endphp

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@include('kas._catatan-dana-bebas', ['gaya' => 'margin:14px 0 0'])
<p class="kal-catatan" style="margin:6px 0 0">Dana proyek hanya boleh dipakai untuk proyeknya. Satu-satunya cara memindahkan dana proyek ke kas umum, ke proyek lain, atau sebaliknya adalah lewat halaman ini, dengan alasan yang tercatat di laporan. Dari kas umum atau pos unit, yang bisa dipindah hanya dana bebasnya (di luar dana proyek).</p>

<form method="POST" action="{{ route('kas.pindah.simpan') }}" class="ff-daftar-form" style="max-width:560px;margin-top:18px;display:grid;gap:14px">
    @csrf
    <div class="ff-field">
        <label for="dari">Dari</label>
        <select id="dari" class="input" name="dari" required>
            @foreach ($pilihan as $p)
                <option value="{{ $p['kode'] }}" @selected(old('dari', 'umum') === $p['kode'])>{{ $p['nama'] }} (bisa dipindah {{ Rupiah::format(max(0, $p['saldo'])) }})</option>
            @endforeach
        </select>
    </div>
    <div class="ff-field">
        <label for="ke">Ke</label>
        <select id="ke" class="input" name="ke" required>
            <option value="">Pilih tujuan</option>
            @foreach ($pilihan as $p)
                @if ($p['tujuan'])<option value="{{ $p['kode'] }}" @selected(old('ke', request('ke')) === $p['kode'])>{{ $p['nama'] }}</option>@endif
            @endforeach
        </select>
    </div>
    <div class="ff-field">
        <label for="jumlah">Jumlah (rupiah, tanpa titik)</label>
        <input id="jumlah" class="input" type="number" min="1" step="1" name="jumlah" required value="{{ old('jumlah', (int) request('jumlah') ?: null) }}">
    </div>
    <div class="ff-field">
        <label for="tanggal">Tanggal</label>
        <input id="tanggal" class="input" type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}">
    </div>
    <div class="ff-field">
        <label for="alasan">Alasan</label>
        <input id="alasan" class="input" name="alasan" required minlength="5" maxlength="255" value="{{ old('alasan') }}" autocomplete="off" placeholder="Mis. Sisa dana proyek ke kas umum, hasil rapat takmir 12 Januari">
    </div>
    <p class="kal-catatan" style="margin:0">Tidak dihitung sebagai penerimaan atau penggunaan. Infaq yang diniatkan khusus sebaiknya tidak dipindah tanpa kesepakatan pengurus.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('kas') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Pindahkan</button>
    </div>
</form>

@if ($riwayat->isNotEmpty())
    <div class="ff-seksi" style="margin-top:24px"><h2>Riwayat</h2><span class="meta">30 terbaru</span></div>
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Dari → ke</th><th class="c-hidden">Alasan</th><th class="num">Jumlah</th><th></th></tr></thead>
        <tbody>
        @foreach ($riwayat as $r)
            <tr>
                <td class="mono" style="white-space:nowrap">{{ $r->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $r->namaDari() }} → {{ $r->namaKe() }}</td>
                <td class="c-hidden">{{ $r->alasan }}</td>
                <td class="num c-kanan">{{ Rupiah::format($r->jumlah) }}</td>
                <td class="c-aksi">
                    @if ($r->pinjaman_id === null)
                    <form method="POST" action="{{ route('kas.pindah.hapus', $r) }}">
                        @csrf @method('DELETE')
                        <button class="btn-garis bahaya" type="submit" aria-label="Batalkan pemindahan {{ Rupiah::format($r->jumlah) }}">Batalkan</button>
                    </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
