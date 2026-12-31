@props(['href', 'kind' => 'secondary', 'icon' => null])
<a {{ $attributes->class(['rh-btn', "rh-btn--{$kind}"]) }} href="{{ $href }}">@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</a>
