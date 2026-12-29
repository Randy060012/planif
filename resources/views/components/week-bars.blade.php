{{-- Une barre par jour : `days` associe une date à un nombre. --}}
@props(['days'])
@php
    $max = max(1, ...array_values($days));
    $names = array_map(fn (string $day) => Carbon\CarbonImmutable::parse($day)->locale('fr')->isoFormat('dd'), array_keys($days));
@endphp
<div {{ $attributes->class('rh-week-bars') }} role="img" aria-label="{{ collect($days)->map(fn ($count, $day) => Carbon\CarbonImmutable::parse($day)->locale('fr')->isoFormat('dddd').' : '.$count)->join(', ') }}">
    @foreach (array_values($days) as $index => $count)
        <span><i>{{ $count }}</i><b style="height:{{ round($count / $max * 100) }}%"></b><em>{{ mb_strtoupper(mb_substr($names[$index], 0, 1)) }}</em></span>
    @endforeach
</div>
