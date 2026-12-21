<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota infaq barang {{ $i->nomor() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0b2a38; }
        .kop { border-bottom: 2px solid #0a4d68; padding-bottom: 6px; margin-bottom: 10px; }
        .judul { font-size: 14px; font-weight: bold; text-align: center; letter-spacing: 0.08em; margin: 4px 0 8px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 2px; vertical-align: top; }
        .label { width: 24%; color: #5b7480; }
        .barang { font-size: 13px; font-weight: bold; }
        .ttd { width: 40%; text-align: center; }
        .garis { border-top: 0.5px solid #0a4d68; margin-top: 30px; padding-top: 3px; }
        .kecil { font-size: 8.5px; color: #5b7480; }
    </style>
</head>
<body>
    <div class="kop">@include('laporan._kop', ['namaUnit' => null])</div>

    <div class="judul">NOTA PENERIMAAN INFAQ BARANG</div>

    <table>
        <tr><td class="label">Nomor</td><td><b>{{ $i->nomor() }}</b></td></tr>
        <tr><td class="label">Tanggal terima</td><td>{{ $i->tanggal->translatedFormat('l, d F Y') }}</td></tr>
        <tr><td class="label">Telah terima dari</td><td>{{ $i->anonim ? 'Hamba Allah' : ($i->donatur ?: '—') }}</td></tr>
        <tr><td class="label">Barang</td><td class="barang">{{ $i->nama_barang }}, {{ number_format($i->jumlah, 0, ',', '.') }} {{ $i->satuan }}</td></tr>
        @if ($i->perkiraan_nilai !== null)<tr><td class="label">Perkiraan nilai</td><td>{{ $rupiah($i->perkiraan_nilai) }}</td></tr>@endif
        @if ($i->proyek || $i->peruntukan)<tr><td class="label">Untuk</td><td>@if ($i->proyek)Proyek {{ $i->proyek->nama }}@if ($i->peruntukan) — @endif @endif{{ $i->peruntukan }}</td></tr>@endif
    </table>

    <table style="margin-top:8px">
        <tr>
            <td class="ttd">Yang menyerahkan<div class="garis">{{ $i->anonim ? 'Hamba Allah' : ($i->donatur ?: '') }}&nbsp;</div></td>
            <td style="width:20%"></td>
            <td class="ttd">Penerima (pengurus)<div class="garis">{{ $i->penerima ?: $i->pembuat?->name }}&nbsp;</div></td>
        </tr>
    </table>

    <div class="kecil" style="margin-top:6px">Nota dibuat oleh: {{ $i->pembuat?->name ?? '—' }} · dicatat {{ $i->created_at?->translatedFormat('d F Y H:i') }}</div>

    @include('laporan._ucapan')

    @include('laporan._kaki')
</body>
</html>
