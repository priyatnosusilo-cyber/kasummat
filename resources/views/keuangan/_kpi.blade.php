{{-- Kartu angka keuangan: dipakai Beranda dan Ringkasan dana. Variabel: saldoAkun, kasUmum, danaBebas, titipan, pinjaman, punyaQurban. --}}
@php $netto = $saldoAkun - $pinjaman['utang']; @endphp
<div class="ff-kpi-band" style="--n: {{ 3 + (int) $punyaQurban + 2 * (int) ($pinjaman['utang'] > 0) }}">
    <x-kpi label="Total dana" :nilai="\App\Support\Rupiah::format($saldoAkun)" catatan="Jumlah seluruh akun" />
    <x-kpi label="Kas umum" :nilai="\App\Support\Rupiah::format($kasUmum)" catatan="Di luar tabungan qurban" />
    <x-kpi label="Dana bebas" :nilai="\App\Support\Rupiah::format($danaBebas)" catatan="Kas umum di luar dana proyek" :tier="$danaBebas < 0 ? 'tunggak' : null" />
    @if ($pinjaman['utang'] > 0)
        <x-kpi label="Utang talangan" :nilai="\App\Support\Rupiah::format($pinjaman['utang'])" catatan="Sudah di dalam kas, wajib dikembalikan" tier="tunggak" />
        <x-kpi label="Kas neto" :nilai="($netto < 0 ? '−' : '').\App\Support\Rupiah::format(abs($netto))" :catatan="$netto < 0 ? 'Total dana belum cukup menutup utang' : 'Total dana dikurangi utang talangan'" :tier="$netto < 0 ? 'tunggak' : null" />
    @endif
    @if ($punyaQurban)
        <x-kpi label="Tabungan qurban" :nilai="\App\Support\Rupiah::format($titipan)" catatan="Titipan penabung" />
    @endif
</div>
