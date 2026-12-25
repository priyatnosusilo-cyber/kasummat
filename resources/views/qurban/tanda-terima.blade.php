<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Tanda terima tabungan qurban</title>
    <style>
        @page { margin: 26px 34px 22px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #0b2a38; margin: 0; }
        .kop { border-bottom: 2px solid #0a4d68; padding-bottom: 5px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .judul { font-size: 13px; font-weight: bold; letter-spacing: 0.06em; color: #0a4d68; }
        .nomor { font-size: 9.5px; color: #5b7480; text-align: right; }
        .nomor b { color: #0b2a38; font-size: 10.5px; }
        .isi td { padding: 3px 0; }
        .label { width: 120px; color: #5b7480; }
        .nama { font-size: 12.5px; font-weight: bold; }
        .kotak { background: #eef6f9; border: 0.5px solid #b9d6e0; padding: 5px 9px; }
        .jumlah { font-size: 16px; font-weight: bold; color: #0a4d68; }
        .terbilang { font-style: italic; font-size: 9.5px; color: #33515e; }
        .ringkas td { padding: 4px 8px; border: 0.5px solid #d5e6ec; font-size: 9.5px; }
        .ringkas .angka { font-weight: bold; font-size: 10.5px; }
        .qr { width: 112px; text-align: center; padding-left: 12px; }
        .qr div { font-size: 7.5px; color: #5b7480; margin-top: 2px; }
        .catatan { font-size: 8.5px; color: #5b7480; padding-right: 16px; }
        .ttd { width: 210px; text-align: center; font-size: 9.5px; }
        .garis { border-top: 0.5px solid #0a4d68; margin-top: 36px; padding-top: 2px; font-weight: bold; }
        .lunas { color: #15803d; font-weight: bold; }
        .putus { page-break-after: always; }
    </style>
</head>
<body>
@foreach ($halaman as $b)
    @php $t = $b['t']; $p = $t->penabung; @endphp
    <div class="{{ $loop->last ? '' : 'putus' }}">
        <div class="kop">@include('laporan._kop')</div>

        <table>
            <tr>
                <td class="judul">TANDA TERIMA SETORAN TABUNGAN QURBAN</td>
                <td class="nomor">Nomor<br><b>{{ $b['nomor'] }}</b></td>
            </tr>
        </table>

        <table style="margin-top:6px">
            <tr>
                <td>
                    <table class="isi">
                        <tr><td class="label">Telah terima dari</td><td class="nama">{{ $p?->nama }}</td></tr>
                        <tr><td class="label">Tanggal setor</td><td>{{ $t->tanggal->translatedFormat('l, d F Y') }}</td></tr>
                        <tr><td class="label">Untuk</td><td>Setoran ke-{{ $b['ke'] }} tabungan qurban</td></tr>
                        <tr>
                            <td class="label" style="padding-top:8px">Jumlah</td>
                            <td><div class="kotak"><span class="jumlah">{{ $rupiah($t->nilai) }}</span><br><span class="terbilang">{{ ucfirst($b['terbilang']) }}</span></div></td>
                        </tr>
                    </table>

                    <table class="ringkas" style="margin-top:7px">
                        <tr>
                            <td>Total tabungan<br><span class="angka">{{ $rupiah($b['saldo']) }}</span></td>
                            @if ($b['sisa'] !== null)
                                <td>Target<br><span class="angka">{{ $rupiah((int) $p?->target) }}</span></td>
                                <td>@if ($b['sisa'] > 0)Sisa menuju target<br><span class="angka">{{ $rupiah($b['sisa']) }}</span>@else Status<br><span class="angka lunas">Target terpenuhi</span>@endif</td>
                            @endif
                        </tr>
                    </table>
                </td>
                <td class="qr">
                    <img src="{{ $b['qr'] }}" width="96" height="96" alt="QR keaslian">
                    <div>Pindai untuk cek keaslian</div>
                </td>
            </tr>
        </table>

        <table style="margin-top:9px">
            <tr>
                <td class="catatan">Dana ini titipan penabung untuk ibadah qurban, bukan infaq atau pendapatan lembaga. Total tabungan dihitung sampai setoran ini dicatat. Simpan tanda terima ini sebagai bukti setoran.</td>
                <td class="ttd">
                    Bendahara
                    <div class="garis">{{ $bendahara ?: '' }}&nbsp;</div>
                </td>
            </tr>
        </table>

        <div style="margin-top:8px;border-top:0.5px solid #d5e6ec;padding-top:4px;text-align:center">
            <div style="font-size:8.5px;font-style:italic">&ldquo;Sesungguhnya Kami telah memberimu (Muhammad) nikmat yang banyak. Maka laksanakanlah salat karena Tuhanmu, dan berkurbanlah.&rdquo;</div>
            <div style="font-size:8.5px;font-weight:bold;margin-top:1px">(QS. Al-Kausar: 1&ndash;2)</div>
            <div style="font-size:8px;margin-top:2px;color:#5b7480">Semoga Allah SWT melapangkan rezeki, meneguhkan niat, dan menerima ibadah qurban Bapak/Ibu.</div>
        </div>

        @include('laporan._kaki')
    </div>
@endforeach
</body>
</html>
