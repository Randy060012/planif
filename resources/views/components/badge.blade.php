@props(['kind' => '', 'symbol' => null])
<span {{ $attributes->class(['rh-badge', "rh-badge--{$kind}" => $kind !== '']) }}>@if ($symbol)<span aria-hidden="true">{{ $symbol }}</span>@endif<span>{{ $slot }}</span></span>
