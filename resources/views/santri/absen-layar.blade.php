{{-- Layar untuk HP bersama: sengaja tanpa menu dan tanpa tautan ke halaman lain. --}}
@extends('layouts.dasar')
@section('judul', 'Absen guru')

@push('kepala')
    {{-- Muat ulang berkala supaya tanggal dan daftar selalu yang terbaru. --}}
    <meta http-equiv="refresh" content="300">
@endpush

@section('badan')
<main style="width:min(560px, calc(100vw - 24px));margin:0 auto;padding:20px 0 32px">
    <h1 style="margin:0;font-size:24px;color:var(--deep)">Absen guru</h1>
    <p style="margin:4px 0 16px;color:var(--text-label)">{{ $namaLembaga }} · {{ now()->translatedFormat('l, d F Y') }}</p>

    @if (session('ok'))
        <p role="status" style="padding:12px 14px;border-radius:10px;background:rgba(var(--primary-rgb), .12);font-weight:600">{{ session('ok') }}</p>
    @endif
    @auth
        <p class="ff-galat" role="alert">Perangkat ini masih masuk sebagai pengurus. Keluar dulu sebelum dipakai bersama.</p>
    @endauth

    @forelse ($guru as $g)
        @php $a = $absen->get($g->id); @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid var(--hairline)">
            <b style="font-size:18px;overflow-wrap:anywhere">{{ $g->nama }}</b>
            @if ($a === null)
                <form method="POST" action="{{ route('absen.hadir', ['token' => $token, 'guru' => $g->id]) }}">
                    @csrf
                    <button class="btn" type="submit" style="min-height:56px;min-width:120px;font-size:18px">Hadir</button>
                </form>
            @elseif ($a->status === 'hadir')
                <span style="min-width:120px;text-align:center;font-size:18px;font-weight:700;color:var(--lunas-ink)">✓ {{ $a->jamPendek() }}</span>
            @else
                <span style="min-width:120px;text-align:center;font-size:18px;color:var(--text-label)">{{ \App\Models\AbsenGuru::STATUS[$a->status] ?? $a->status }}</span>
            @endif
        </div>
    @empty
        <p>Belum ada guru yang terdaftar.</p>
    @endforelse

    <p class="kal-catatan" style="margin-top:16px">Salah tekan, izin, atau sakit: sampaikan ke pengurus.</p>
</main>
@endsection
