<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $k->nomor }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0b2a38; }
        .kop { border-bottom: 2px solid #0a4d68; padding-bottom: 6px; margin-bottom: 12px; }
        .kop .nama { font-size: 16px; font-weight: bold; color: #0a4d68; }
        .kop .alamat { font-size: 9px; color: #5b7480; }
        .judul { font-size: 14px; font-weight: bold; text-align: center; letter-spacing: 0.08em; margin: 6px 0 10px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 2px; vertical-align: top; }
        .label { width: 28%; color: #5b7480; }
        .jumlah { font-size: 14px; font-weight: bold; }
        .terbilang { font-style: italic; }
        .ttd { width: 46%; text-align: center; }
        .garis { border-top: 0.5px solid #0a4d68; margin-top: 34px; padding-top: 3px; }
        .materai { border: 1px dashed #5b7480; width: 150px; height: 60px; text-align: center; font-size: 9px; color: #5b7480; padding-top: 18px; box-sizing: border-box; }
        .kaki { margin-top: 10px; font-size: 8px; color: #5b7480; }
        .status-void { color: #b91c1c; font-weight: bold; font-size: 13px; text-align: center; margin-top: 6px; }
    </style>
</head>
<body>
    <div class="kop">
        @include('laporan._kop', ['namaUnit' => $k->unit?->nama])
    </div>

    <div class="judul">KUITANSI {{ strtoupper($jenisNama) }}</div>

    <table>
        <tr><td class="label">Nomor</td><td><b>{{ $k->nomor }}</b></td><td rowspan="6" style="width:120px;text-align:center"><img src="{{ $qr }}" width="100" height="100" alt="QR verifikasi"><div style="font-size:8px;color:#5b7480">Pindai untuk verifikasi</div></td></tr>
        <tr><td class="label">Tanggal</td><td>{{ $k->tanggal->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="label">Telah terima dari</td><td>{{ $k->anonim ? 'Hamba Allah' : ($k->donatur ?: '—') }}</td></tr>
        <tr><td class="label">Jumlah</td><td class="jumlah">{{ $rupiah($k->jumlah) }}</td></tr>
        <tr><td class="label">Terbilang</td><td class="terbilang">{{ ucfirst($k->terbilang) }}</td></tr>
        <tr><td class="label">Untuk</td><td>@if ($k->uraian && ! str_contains(mb_strtolower($k->uraian), mb_strtolower($jenisNama))){{ $jenisNama }} — @endif{{ $k->uraian ?: $jenisNama }}</td></tr>
    </table>

    <table style="margin-top:10px">
        <tr>
            <td style="width:50%">
                @if ($k->bermaterai)
                    <div class="materai">Materai<br>{{ $rupiah($tarifMaterai) }}</div>
                @endif
            </td>
            <td class="ttd">
                Bendahara
                <div class="garis">{{ $bendahara ?: '' }}&nbsp;</div>
            </td>
        </tr>
    </table>

    @if ($k->created_at && ! $k->created_at->isToday())
        <div class="kaki">Cetak ulang {{ now()->format('d/m/Y H:i') }}. Nomor dan isi sama dengan kuitansi asli yang terbit {{ $k->created_at->format('d/m/Y') }}.</div>
    @endif
    @if ($k->status === 'void')
        <div class="status-void">DIBATALKAN: {{ $k->void_alasan }}</div>
    @endif

    @include('laporan._ucapan')

    @include('laporan._kaki')
</body>
</html>
