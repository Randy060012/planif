@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'wide' => false, 'hideLabel' => false])
@php
    $id = str_replace(['[', ']'], ['-', ''], $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $describedBy = trim(($help ? "{$id}-aide " : '').($errors->has($key) ? "{$id}-erreur" : ''));
@endphp
<div @class(['rh-field', 'rh-wide' => $wide])>
    <label for="{{ $id }}" @class(['rh-sr' => $hideLabel])>{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea {{ $attributes->class('rh-input')->merge(['rows' => 2]) }} id="{{ $id }}" name="{{ $name }}" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @error($key) aria-invalid="true" @enderror>{{ old($key, $value) }}</textarea>
    @else
        <input {{ $attributes->class('rh-input') }} id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @unless (in_array($type, ['password', 'file'])) value="{{ old($key, $value) }}" @endunless @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @error($key) aria-invalid="true" @enderror>
    @endif
    @if ($help)<p class="rh-help" id="{{ $id }}-aide">{{ $help }}</p>@endif
    @error($key)<p class="rh-error" id="{{ $id }}-erreur">{{ $message }}</p>@enderror
</div>
