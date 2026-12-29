@props(['name', 'label', 'options', 'value' => null, 'placeholder' => null, 'help' => null, 'wide' => false, 'hideLabel' => false])
@php
    $id = str_replace(['[', ']'], ['-', ''], $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $selected = (string) old($key, $value);
@endphp
<div @class(['rh-field', 'rh-wide' => $wide])>
    <label for="{{ $id }}" @class(['rh-sr' => $hideLabel])>{{ $label }}</label>
    <select {{ $attributes->class('rh-input') }} id="{{ $id }}" name="{{ $name }}" @error($key) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @enderror>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $text)
            <option value="{{ $optionValue }}" @selected((string) $optionValue === $selected)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($help)<p class="rh-help">{{ $help }}</p>@endif
    @error($key)<p class="rh-error" id="{{ $id }}-erreur">{{ $message }}</p>@enderror
</div>
