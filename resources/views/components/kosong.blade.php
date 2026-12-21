@props(['apa', 'lalu' => null])
{{-- Keadaan kosong: dua baris (apa yang tidak ada, lalu satu tindakan). Tanpa ilustrasi. --}}
<div class="ff-kosong">{{ $apa }}@if ($lalu || $slot->isNotEmpty())<b>{{ $lalu }}{{ $slot }}</b>@endif</div>
