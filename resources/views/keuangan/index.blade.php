@extends('layouts.app')
@section('judul', 'Ringkasan dana')
@section('subjudul')
<span class="kal-judul-m">Total dana per {{ now()->translatedFormat('d F Y') }}</span>
@endsection

@section('kpi')
@include('keuangan._kpi', ['saldoAkun' => $totalDana])
@endsection

@section('isi')
@if ($pinjaman['utang'] > 0 || $pinjaman['piutang'] > 0)
    <div class="ff-seksi" style="margin-top:20px"><h2>Pinjaman belum lunas</h2><span class="meta">Tanpa nama orang</span></div>
    <table class="tabel">
        <tbody>
        @if ($pinjaman['utang'] > 0)
            <tr><td class="c-utama">Utang kas (talangan, sudah ada di total dana, harus dikembalikan)</td><td class="num c-kanan">{{ \App\Support\Rupiah::format($pinjaman['utang']) }}</td></tr>
            <tr><td class="c-utama">Total dana setelah dikurangi utang talangan</td><td class="num c-kanan" style="color:{{ $totalDana - $pinjaman['utang'] < 0 ? 'var(--tunggak-ink)' : 'inherit' }}">{{ $totalDana - $pinjaman['utang'] < 0 ? '−' : '' }}{{ \App\Support\Rupiah::format(abs($totalDana - $pinjaman['utang'])) }}</td></tr>
        @endif
        @if ($pinjaman['piutang'] > 0)
            <tr><td class="c-utama">Piutang kas (dipinjam orang, belum ada di total dana)</td><td class="num c-kanan">{{ \App\Support\Rupiah::format($pinjaman['piutang']) }}</td></tr>
        @endif
        </tbody>
    </table>
    @if (auth()->user()?->hasAnyRole(['ketua', 'bendahara']))
        <p class="kal-catatan" style="padding:0 var(--pad)"><a href="{{ route('kas.pinjaman') }}">Lihat daftar pinjaman</a></p>
    @endif
@endif

<div class="ff-seksi" style="margin-top:20px"><h2>Saldo per akun</h2><span class="meta">{{ $akun->count() }} akun</span></div>
@if ($akun->isEmpty())
    <x-kosong apa="Belum ada akun kas" lalu="Tambahkan akun di buku kas, mis. Kas tunai atau Rekening bank" />
@else
    <table class="tabel">
        <thead><tr><th>Akun</th><th class="c-hidden">Jenis</th><th class="num">Saldo</th></tr></thead>
        <tbody>
        @foreach ($akun as $a)
            <tr>
                <td class="c-utama">{{ $a['nama'] }}</td>
                <td class="c-hidden">{{ $a['jenis'] === 'bank' ? 'Bank' : 'Kas tunai' }}</td>
                <td class="num c-kanan">{{ \App\Support\Rupiah::format($a['saldo']) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr><th colspan="2">Jumlah seluruh akun</th><th class="num c-kanan">{{ \App\Support\Rupiah::format($saldoAkun) }}</th></tr>
        </tfoot>
    </table>
@endif

@if ($saldoUnit !== [])
    <div class="ff-seksi" style="margin-top:24px"><h2>Saldo per pos sub lembaga</h2><span class="meta">Rincian kas umum</span></div>
    <table class="tabel">
        <thead><tr><th>Pos</th><th class="num">Saldo</th></tr></thead>
        <tbody>
        @foreach ($saldoUnit as $b)
            <tr><td class="c-utama">{{ $b['nama'] }}</td><td class="num c-kanan">{{ \App\Support\Rupiah::format($b['saldo']) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><th>Jumlah kas umum</th><th class="num c-kanan">{{ \App\Support\Rupiah::format($kasUmum) }}</th></tr></tfoot>
    </table>
@endif

@if ($proyek->isNotEmpty())
    <div class="ff-seksi" style="margin-top:24px"><h2>Dana per proyek</h2><span class="meta">Bagian dari kas di atas</span></div>
    @include('kas._catatan-dana-bebas', ['gaya' => 'margin:8px 0 0;padding:0 var(--pad)'])
    @include('keuangan.kartu-proyek', ['proyek' => $proyek])
@endif
@endsection
