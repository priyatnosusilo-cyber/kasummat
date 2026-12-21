@props(['label', 'nilai', 'catatan' => null, 'tier' => null, 'satuan' => null, 'href' => null])
@php
    // Warna hanya untuk status: tutup 3px + warna nilai. Kartu tanpa tier = netral.
    [$tutup, $tinta] = [
        'lunas' => ['var(--lunas)', 'var(--lunas-ink)'],
        'belum' => ['var(--belum)', 'var(--belum-ink)'],
        'tunggak' => ['var(--tunggak)', 'var(--tunggak-ink)'],
    ][$tier] ?? ['rgba(11,42,56,0.22)', 'var(--text)'];
@endphp
<div class="ff-kpi" role="group" aria-label="{{ $label }}" style="--tier: {{ $tutup }}; --tier-ink: {{ $tinta }}">
    <div class="ff-kpi-label">{{ $label }}</div>
    <div class="ff-kpi-nilai {{ mb_strlen((string) $nilai) > 9 ? 'panjang' : '' }}">@if ($href)<a href="{{ $href }}" style="color:inherit;text-decoration:none">{{ $nilai }}</a>@else{{ $nilai }}@endif @if ($satuan)<small>{{ $satuan }}</small>@endif</div>
    @if ($catatan)<div class="ff-kpi-cat">{{ $catatan }}</div>@endif
</div>
