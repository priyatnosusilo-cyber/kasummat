<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    @include('laporan._gaya')
    <style>
        th, td { font-size: 9px; }
        tfoot td { border-top: 1px solid #0a4d68; font-weight: bold; }
        .ff-seksi h2 { margin-top: 14px; }
        .ff-seksi .meta { color: #5b7480; font-size: 9px; }
        .sr-only { display: none; }
    </style>
</head>
<body>
    @include('laporan._kop')
    <h1>{{ $judul }}</h1>
    <div class="sub">{{ $laporan === 'posisi' ? 'Per '.$akhir->translatedFormat('j F Y') : $label }}</div>

    @include('akuntansi._isi-'.$laporan)

    @include('laporan._kaki', ['dicetakKaki' => 'Dicetak '.now()->translatedFormat('j F Y')])
</body>
</html>
