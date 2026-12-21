@props(['tier' => null])
<span {{ $attributes->class(['chip', $tier]) }}>{{ $slot }}</span>
