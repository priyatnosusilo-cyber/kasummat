@php $logoPdf = \App\Support\LogoLembaga::dataUri(); @endphp
<table style="width:100%;border-collapse:collapse;margin:0 0 4px">
    <tr>
        @if ($logoPdf)
            <td style="width:52px;padding:0 10px 0 0;border:0;vertical-align:middle"><img src="{{ $logoPdf }}" height="44" alt=""></td>
        @endif
        <td style="padding:0;border:0;vertical-align:middle">
            <div style="font-size:16px;font-weight:bold;color:#0a4d68;margin:0 0 2px">{{ $namaLembaga }}</div>
            @isset($namaUnit)@if ($namaUnit)<div style="font-size:12px;font-weight:bold;color:#0b2a38;margin:0 0 2px">{{ $namaUnit }}</div>@endif @endisset
            @isset($alamatLembaga)@if ($alamatLembaga)<div style="font-size:9px;color:#5b7480">{{ $alamatLembaga }}</div>@endif @endisset
        </td>
    </tr>
</table>
