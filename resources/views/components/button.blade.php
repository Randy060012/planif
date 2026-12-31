@props(['kind' => 'primary', 'icon' => null, 'type' => 'submit'])
<button {{ $attributes->class(['rh-btn', "rh-btn--{$kind}"]) }} type="{{ $type }}">@if ($icon)<x-icon :name="$icon" />@endif{{ $slot }}</button>
