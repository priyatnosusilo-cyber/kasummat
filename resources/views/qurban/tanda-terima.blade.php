<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tanda terima {{ $nomor }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0b2a38; }
        .kop { border-bottom: 2px solid #0a4d68; padding-bottom: 6px; margin-bottom: 12px; }
        .judul { font-size: 14px; font-weight: bold; text-align: center; letter-spacing: 0.08em; margin: 6px 0 10px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 2px; vertical-align: top; }
        .label { width: 28%; color: #5b7480; }
        .jumlah { font-size: 14px; font-weight: bold; }
        .terbilang { font-style: italic; }
        .ttd { width: 46%; text-align: center; }
        .garis { border-top: 0.5px solid #0a4d68; margin-top: 34px; padding-top: 3px; }
        .catatan { font-size: 9px; color: #5b7480; }
    </style>
</head>
<body>
    <div class="kop">
        @include('laporan._kop')
    </div>

    <div class="judul">TANDA TERIMA SETORAN TABUNGAN QURBAN</div>

    <table>
        <tr><td class="label">Nomor</td><td><b>{{ $nomor }}</b></td></tr>
        <tr><td class="label">Tanggal</td><td>{{ $t->tanggal->translatedFormat('d F Y') }}</td></tr>
        <tr><td class="label">Telah terima dari</td><td>{{ $penabung->nama }}</td></tr>
        <tr><td class="label">Jumlah</td><td class="jumlah">{{ $rupiah($t->nilai) }}</td></tr>
        <tr><td class="label">Terbilang</td><td class="terbilang">{{ ucfirst($terbilang) }}</td></tr>
        <tr><td class="label">Total tabungan</td><td>{{ $rupiah($saldo) }}</td></tr>
        @if ($sisa !== null)
            <tr><td class="label">Sisa menuju target</td><td>{{ $sisa > 0 ? $rupiah($sisa).' (target '.$rupiah($penabung->target).')' : 'Target '.$rupiah($penabung->target).' sudah terpenuhi' }}</td></tr>
        @endif
    </table>

    <table style="margin-top:12px">
        <tr>
            <td class="catatan" style="width:54%;padding-right:14px">Dana ini adalah titipan penabung untuk ibadah qurban, bukan infaq atau pendapatan lembaga. Total tabungan dihitung sampai setoran ini dicatat.</td>
            <td class="ttd">
                Bendahara
                <div class="garis">{{ $bendahara ?: '' }}&nbsp;</div>
            </td>
        </tr>
    </table>

    <div style="margin-top:8px;border-top:0.5px solid #d5e6ec;padding-top:5px;text-align:center;color:#0b2a38">
        <div style="font-size:9px;font-style:italic">&ldquo;Sesungguhnya Kami telah memberimu (Muhammad) nikmat yang banyak. Maka laksanakanlah salat karena Tuhanmu, dan berkurbanlah.&rdquo;</div>
        <div style="font-size:9px;font-weight:bold;margin-top:1px">(QS. Al-Kausar: 1&ndash;2)</div>
        <div style="font-size:8.5px;margin-top:3px;color:#5b7480">Semoga Allah SWT melapangkan rezeki, meneguhkan niat, dan menerima ibadah qurban Bapak/Ibu.</div>
    </div>

    @include('laporan._kaki')
</body>
</html>
