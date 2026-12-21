@extends('layouts.app')
@section('judul', 'Pindah antar akun')
@section('subjudul')
<span class="kal-judul-m">Buku kas · mis. setor kas tunai ke bank</span>
@endsection
@section('kembali', route('kas'))
@section('kembali_teks', 'Buku kas')

@php use App\Support\Rupiah; @endphp

@section('isi')
@if ($errors->any())
    <p class="ff-galat" role="alert">{{ $errors->first() }}</p>
@endif

@if ($akun->count() < 2)
    <x-kosong apa="Butuh minimal dua akun" lalu="Tambahkan akun (mis. Rekening bank) di Pengaturan kas" />
@else
<p class="kal-catatan" style="margin:14px 0 0">Catat sekali di sini: uang keluar dari akun asal dan masuk ke akun tujuan bersamaan, jadi tidak ada sisi yang lupa dicatat. Total kas tidak berubah dan tidak dihitung sebagai penerimaan atau penggunaan.</p>
<form method="POST" action="{{ route('kas.mutasi.simpan') }}" class="ff-daftar-form" style="max-width:560px;margin-top:18px;display:grid;gap:14px">
    @csrf
    <div class="ff-field">
        <label for="dari_akun_id">Dari akun</label>
        <select id="dari_akun_id" class="input" name="dari_akun_id" required>
            @foreach ($akun as $a)
                <option value="{{ $a->id }}" @selected((string) old('dari_akun_id') === (string) $a->id)>{{ $a->nama }} (saldo {{ Rupiah::format($saldo[$a->id]) }})</option>
            @endforeach
        </select>
    </div>
    <div class="ff-field">
        <label for="ke_akun_id">Ke akun</label>
        <select id="ke_akun_id" class="input" name="ke_akun_id" required>
            <option value="">Pilih akun tujuan</option>
            @foreach ($akun->where('aktif', true) as $a)
                <option value="{{ $a->id }}" @selected((string) old('ke_akun_id') === (string) $a->id)>{{ $a->nama }}</option>
            @endforeach
        </select>
    </div>
    <div class="ff-field">
        <label for="jumlah">Jumlah (rupiah, tanpa titik)</label>
        <input id="jumlah" class="input" type="number" min="1" step="1" name="jumlah" required value="{{ old('jumlah') }}">
    </div>
    <div class="ff-field">
        <label for="tanggal">Tanggal</label>
        <input id="tanggal" class="input" type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}">
    </div>
    <div class="ff-field">
        <label for="catatan">Catatan</label>
        <input id="catatan" class="input" name="catatan" maxlength="255" value="{{ old('catatan') }}" autocomplete="off" placeholder="Mis. Setor infaq Jumat ke rekening masjid">
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('kas') }}" class="btn-garis" style="min-height:48px;display:inline-flex;align-items:center">Batal</a>
        <button class="btn" type="submit" style="min-height:48px">Pindahkan</button>
    </div>
</form>
@endif

@if ($riwayat->isNotEmpty())
    <div class="ff-seksi" style="margin-top:24px"><h2>Riwayat</h2><span class="meta">30 terbaru</span></div>
    <table class="tabel">
        <thead><tr><th>Tanggal</th><th>Dari → ke</th><th class="c-hidden">Catatan</th><th class="num">Jumlah</th><th></th></tr></thead>
        <tbody>
        @foreach ($riwayat as $r)
            <tr>
                <td class="mono" style="white-space:nowrap">{{ $r->tanggal->format('d/m/Y') }}</td>
                <td class="c-utama">{{ $r->dari->nama }} → {{ $r->ke->nama }}</td>
                <td class="c-hidden">{{ $r->catatan }}</td>
                <td class="num c-kanan">{{ Rupiah::format($r->jumlah) }}</td>
                <td class="c-aksi">
                    <form method="POST" action="{{ route('kas.mutasi.hapus', $r) }}">
                        @csrf @method('DELETE')
                        <button class="btn-garis bahaya" type="submit" aria-label="Batalkan mutasi {{ Rupiah::format($r->jumlah) }}">Batalkan</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif
@endsection
