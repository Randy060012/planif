@props(['name'])
<svg {{ $attributes->class('rh-ic') }} aria-hidden="true"><use href="{{ asset('icons/rh-icones.svg') }}#{{ $name }}"></use></svg>
