@props(['name', 'label', 'type' => 'text', 'value' => null])
<div class="rh-field">
    <label for="{{ $name }}">{{ $label }}</label>
    <input
        {{ $attributes->class('rh-input') }}
        id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    >
    @error($name)
        <p class="rh-error" id="{{ $name }}-error" role="alert">{{ $message }}</p>
    @enderror
</div>
